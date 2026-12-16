<?php

namespace frontend\controllers;
use common\models\PendaftaranPpdb;
use common\components\SecurityHelper;
use Yii;
use frontend\models\ResendVerificationEmailForm;
use frontend\models\VerifyEmailForm;

use yii\base\InvalidArgumentException;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Controller;
use yii\helpers\Html;
use yii\helpers\HtmlPurifier;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;
use frontend\models\SignupForm;
use frontend\models\ContactForm;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
            'captcha' => [
                'class' => \yii\captcha\CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Allow ?tenant= / ?code= query override ONLY in development or local host environments.
     */
    private function isTenantQueryOverrideAllowed(): bool
    {
        if (defined('YII_ENV_DEV') && YII_ENV_DEV) {
            return true;
        }
        $host = strtolower(trim((string)Yii::$app->request->serverName));
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || substr($host, -6) === '.local'
            || substr($host, -10) === '.localhost';
    }

    /**
     * Reject suspended/terminated tenants with 403 before activating tenant DB/context.
     *
     * @throws ForbiddenHttpException
     */
    private function assertTenantOperational(?\common\models\saas\SaasTenant $tenant): void
    {
        if (!$tenant) {
            return;
        }
        $blockedStatuses = [
            \common\models\saas\SaasTenant::STATUS_SUSPENDED,
            \common\models\saas\SaasTenant::STATUS_TERMINATED,
        ];
        if (in_array($tenant->status, $blockedStatuses, true)) {
            throw new ForbiddenHttpException('Akses ke portal lembaga ini sedang ditangguhkan atau tidak aktif.');
        }
    }

    /**
     * Displays homepage.
     *
     * @return mixed
     */
    public function actionIndex()
    {
        // Deteksi tenant aktif dari resolver (query ?tenant= / ?code= HANYA diizinkan pada dev/localhost)
        $tenantParam = $this->isTenantQueryOverrideAllowed()
            ? (Yii::$app->request->get('tenant') ?? Yii::$app->request->get('code'))
            : null;
        $tenant = null;
        if (!empty($tenantParam)) {
            $tenant = \common\models\saas\SaasTenant::find()->where(['code' => strtolower(trim((string)$tenantParam))])->one();
            $this->assertTenantOperational($tenant);
            if ($tenant && Yii::$app->has('tenantManager')) {
                Yii::$app->tenantManager->setActiveTenant($tenant);
            }
        } elseif (Yii::$app->has('tenantManager')) {
            $tenant = Yii::$app->tenantManager->getActiveTenant();
            $this->assertTenantOperational($tenant);
        }

        if (!$tenant) {
            $tenant = \common\models\saas\SaasTenant::find()->where(['code' => 'darulhikmah'])->one();
            $this->assertTenantOperational($tenant);
        }

        // Jika dipanggil dengan opsi view=classic, tampilkan layout sederhana alternatif
        if (Yii::$app->request->get('view') === 'classic') {
            return $this->actionTenantLanding($tenant ? $tenant->code : null);
        }

        // Ambil unit pendidikan aktif untuk tenant ini
        $units = [];
        try {
            $units = \common\models\UnitPendidikan::find()->all();
        } catch (\Throwable $e) {
            $units = [];
        }

        $config = $tenant ? $tenant->getLandingConfigData() : [];
        $allowedTemplates = ['default', 'modern', 'classic', 'minimal', 'pesantren'];
        $reqTemplate = Yii::$app->request->get('template');
        $defaultTemplate = $tenant ? ($tenant->landing_template ?: 'pesantren') : 'pesantren';
        $template = ($reqTemplate && in_array($reqTemplate, $allowedTemplates, true)) ? $reqTemplate : (in_array($defaultTemplate, $allowedTemplates, true) ? $defaultTemplate : 'pesantren');

        // Berita terbaru
        $beritaTerbaru = [];
        $acfData = [];
        if ($tenant && $tenant->code === 'darulhikmah') {
            $beritaTerbaru = $this->getWordPressPostsFallback(3);
            if (empty($beritaTerbaru)) {
                $beritaTerbaru = $this->fetchWordPressData('/posts?_embed&per_page=3');
            }
            if (empty($beritaTerbaru)) {
                $beritaTerbaru = array_slice(array_values($this->getDefaultArticles()), 0, 3);
            }
            $acfData = $this->getWordPressPageAcf('pengaturan-landing-page');
        } else {
            $beritaTerbaru = $this->getTenantNewsFallback($tenant);
        }

        $this->view->params['tenant'] = $tenant;
        $this->view->params['template'] = $template;
        $this->view->params['config'] = $config;
        $this->view->params['units'] = $units;

        return $this->render('index', [
            'tenant' => $tenant,
            'config' => $config,
            'units' => $units,
            'beritaTerbaru' => $beritaTerbaru ?: [],
            'acfData' => $acfData ?: [],
            'template' => $template,
        ]);
    }

    /**
     * Halaman Landing Page Khusus / Mandiri per Sekolah, Madrasah & Pesantren Tenant
     *
     * @param string|null $code Kode unik tenant (opsional, jika kosong mengambil tenant aktif)
     * @return mixed
     */
    public function actionTenantLanding($code = null)
    {
        $tenant = null;
        $activeTenant = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null;
        $requestedCode = !empty($code) ? strtolower(trim((string)$code)) : null;

        if ($requestedCode !== null && ($this->isTenantQueryOverrideAllowed() || ($activeTenant && strtolower((string)$activeTenant->code) === $requestedCode))) {
            $tenant = \common\models\saas\SaasTenant::find()->where(['code' => $requestedCode])->one();
            $this->assertTenantOperational($tenant);
            if ($tenant && Yii::$app->has('tenantManager')) {
                Yii::$app->tenantManager->setActiveTenant($tenant);
            }
        } elseif ($activeTenant) {
            $tenant = $activeTenant;
            $this->assertTenantOperational($tenant);
        }

        if (!$tenant) {
            $tenant = \common\models\saas\SaasTenant::find()->where(['code' => 'darulhikmah'])->one();
            $this->assertTenantOperational($tenant);
        }

        if (!$tenant) {
            throw new \yii\web\NotFoundHttpException('Lembaga pendidikan atau tenant tidak ditemukan.');
        }

        // Ambil unit pendidikan dari database tenant yang sedang aktif
        $units = [];
        try {
            $units = \common\models\UnitPendidikan::find()->all();
        } catch (\Throwable $e) {
            $units = [];
        }

        $config = $tenant->getLandingConfigData();
        $allowedTemplates = ['default', 'modern', 'classic', 'minimal', 'pesantren'];
        $reqTemplate = Yii::$app->request->get('template');
        $defaultTemplate = $tenant->landing_template ?: 'pesantren';
        $template = ($reqTemplate && in_array($reqTemplate, $allowedTemplates, true)) ? $reqTemplate : (in_array($defaultTemplate, $allowedTemplates, true) ? $defaultTemplate : 'pesantren');

        // Jika parameter ?view=classic diberikan, render tenant-landing sederhana
        if (Yii::$app->request->get('view') === 'classic') {
            $this->layout = 'tenant-main';
            $this->view->params['tenant'] = $tenant;
            $this->view->params['template'] = $template;
            return $this->render('tenant-landing', [
                'tenant' => $tenant,
                'config' => $config,
                'units' => $units,
                'template' => $template,
            ]);
        }

        // Default: Render halaman landing page utama (template master terpadu)
        $beritaTerbaru = ($tenant->code === 'darulhikmah')
            ? array_slice(array_values($this->getDefaultArticles()), 0, 3)
            : $this->getTenantNewsFallback($tenant);

        $acfData = ($tenant->code === 'darulhikmah') ? ($this->getWordPressPageAcf('pengaturan-landing-page') ?: []) : [];

        $this->view->params['tenant'] = $tenant;
        $this->view->params['template'] = $template;
        $this->view->params['config'] = $config;
        $this->view->params['units'] = $units;

        return $this->render('index', [
            'tenant' => $tenant,
            'config' => $config,
            'units' => $units,
            'beritaTerbaru' => $beritaTerbaru ?: [],
            'acfData' => $acfData ?: [],
            'template' => $template,
        ]);
    }

    /**
     * Fallback berita terpersonalisasi untuk masing-masing tenant
     */
    protected function getTenantNewsFallback($tenant)
    {
        $tName = $tenant ? $tenant->name : 'Lembaga Pendidikan';
        return [
            [
                'title' => ['rendered' => 'Penerimaan Peserta Didik Baru (PPDB) TP 2026/2027 Resmi Dibuka di ' . $tName],
                'slug' => 'ppdb-resmi-dibuka',
                'date' => date('Y-m-d', strtotime('-3 days')),
                'category' => 'Pengumuman',
                'img' => 'https://images.unsplash.com/photo-1576267423445-b2e0074d68a4?auto=format&fit=crop&q=80&w=600',
                'excerpt' => ['rendered' => 'Pendaftaran santri dan peserta didik baru di ' . $tName . ' telah resmi dibuka secara online. Dapatkan konsultasi gratis dan beasiswa prestasi...']
            ],
            [
                'title' => ['rendered' => 'Prestasi Membanggakan Santri ' . $tName . ' dalam Ajang Musabaqah dan Olimpiade'],
                'slug' => 'prestasi-santri-berbakat',
                'date' => date('Y-m-d', strtotime('-10 days')),
                'category' => 'Prestasi',
                'img' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600',
                'excerpt' => ['rendered' => 'Santri ' . $tName . ' kembali menorehkan prestasi membanggakan pada kompetisi tingkat daerah dengan meraih predikat terbaik di berbagai cabang...']
            ],
            [
                'title' => ['rendered' => 'Penguatan Karakter, Adab & Literasi Digital Menyongsong Masa Depan'],
                'slug' => 'penguatan-adab-literasi-digital',
                'date' => date('Y-m-d', strtotime('-18 days')),
                'category' => 'Kegiatan',
                'img' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&q=80&w=600',
                'excerpt' => ['rendered' => 'Program pembiasaan adab luhur dipadukan dengan pengenalan literasi teknologi dan pemanfaatan sistem informasi akademik di lingkungan ' . $tName . '...']
            ]
        ];
    }

    /**
     * Logs in a user.
     *
     * @return mixed
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $user = Yii::$app->user->identity;
            Yii::$app->session->set('_post_login_splash', [
                'username' => $user ? $user->username : 'Pengguna',
                'role_label' => 'Anggota Portal Pesantren',
            ]);
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logs out the current user.
     *
     * @return mixed
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return mixed
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post())) {
            $ip = Yii::$app->request->userIP ?: 'guest';
            if (!SecurityHelper::checkRateLimit("contact:{$ip}", 10, 3600)) {
                Yii::$app->session->setFlash('error', 'Terlalu banyak pesan dikirim dari alamat IP Anda. Silakan coba lagi setelah 1 jam.');
                return $this->refresh();
            }

            if ($model->validate()) {
                $saved = $model->saveMessage();
                if ($saved) {
                    try {
                        $model->sendEmail(Yii::$app->params['adminEmail']);
                    } catch (\Throwable $t) {
                        // Abaikan jika mail server belum disetup
                    }

                    Yii::$app->session->setFlash('success', 'Alhamdulillah, terima kasih! Pesan dan pengaduan Anda telah kami terima dan tersimpan di sistem sekretariat kami. Petugas administrasi pondok akan segera menghubungi Anda kembali melalui WhatsApp atau email.');
                } else {
                    Yii::$app->session->setFlash('error', 'Mohon maaf, terjadi kendala saat mengirimkan pesan Anda. Silakan hubungi kami langsung via WhatsApp.');
                }

                return $this->refresh();
            }
        }

        $acfData = $this->getWordPressPageAcf('pengaturan-kontak');

        return $this->render('contact', [
            'model' => $model,
            'acfData' => $acfData ?: []
        ]);
    }

    /**
     * Public self-registration is disabled to prevent account takeover (CRIT-02).
     *
     * @throws ForbiddenHttpException
     */
    public function actionSignup()
    {
        throw new ForbiddenHttpException('Pendaftaran akun dilakukan melalui Admin Unit / PPDB.');
    }

    /**
     * Requests password reset (with rate limiting & anti-enumeration - LOW-03).
     *
     * @return mixed
     */
    public function actionRequestPasswordReset()
    {
        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post())) {
            $ip = Yii::$app->request->userIP ?: 'guest';
            if (!SecurityHelper::checkRateLimit("pwd_reset:{$ip}", 5, 900)) {
                Yii::$app->session->setFlash('error', 'Terlalu banyak permintaan reset password. Silakan coba lagi dalam 15 menit.');
                return $this->refresh();
            }

            if ($model->validate()) {
                $model->sendEmail();
                Yii::$app->session->setFlash('success', 'Jika alamat email tersebut terdaftar, instruksi reset password telah dikirim ke kotak masuk Anda.');
                return $this->goHome();
            }
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return mixed
     * @throws BadRequestHttpException
     */
    public function actionResetPassword($token)
    {
        try {
            $model = new ResetPasswordForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'New password saved.');

            return $this->goHome();
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    /**
     * Verify email address
     *
     * @param string $token
     * @throws BadRequestHttpException
     * @return yii\web\Response
     */
    public function actionVerifyEmail($token)
    {
        try {
            $model = new VerifyEmailForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }
        if ($model->verifyEmail()) {
            Yii::$app->session->setFlash('success', 'Your email has been confirmed!');
            return $this->goHome();
        }

        Yii::$app->session->setFlash('error', 'Sorry, we are unable to verify your account with provided token.');
        return $this->goHome();
    }

    /**
     * Resend verification email (rate-limited & anti-enumeration)
     *
     * @return mixed
     */
    public function actionResendVerificationEmail()
    {
        $model = new ResendVerificationEmailForm();
        if ($model->load(Yii::$app->request->post())) {
            $ip = Yii::$app->request->userIP ?: 'guest';
            if (!SecurityHelper::checkRateLimit("resend_verify:{$ip}", 5, 900)) {
                Yii::$app->session->setFlash('error', 'Terlalu banyak permintaan pengiriman ulang email verifikasi. Silakan coba lagi dalam 15 menit.');
                return $this->refresh();
            }

            if ($model->validate()) {
                try {
                    $model->sendEmail();
                } catch (\Throwable $e) {
                    Yii::warning('Resend verification email failed: ' . $e->getMessage(), __METHOD__);
                }
                Yii::$app->session->setFlash('success', 'Jika alamat email tersebut terdaftar dan belum terverifikasi, tautan verifikasi telah dikirim ke kotak masuk Anda.');
                return $this->goHome();
            }
        }

        return $this->render('resendVerificationEmail', [
            'model' => $model
        ]);
    }
    public function actionProfil()
    {
        $acfData = $this->getWordPressPageAcf('pengaturan-profil');
        return $this->render('profil', [
            'acfData' => $acfData ?: []
        ]);
    }
    public function actionPendidikan()
    {
        $acfData = $this->getWordPressPageAcf('pengaturan-pendidikan');
        return $this->render('pendidikan', [
            'acfData' => $acfData ?: []
        ]);
    }
    public function actionPesantren()
    {
        $acfData = $this->getWordPressPageAcf('pengaturan-pesantren');
        return $this->render('pesantren', [
            'acfData' => $acfData ?: []
        ]);
    }
    public function actionGaleri()
    {
        $acfData = $this->getWordPressPageAcf('pengaturan-galeri');
        return $this->render('galeri', [
            'acfData' => $acfData ?: []
        ]);
    }

    public function actionBiaya()
    {
        $acfData = $this->getWordPressPageAcf('pengaturan-biaya');
        return $this->render('biaya', [
            'acfData' => $acfData ?: []
        ]);
    }
    
    public function actionPpdb()
    {
        $model = new PendaftaranPpdb();
        $scenarios = $model->scenarios();
        if (isset($scenarios['public_register'])) {
            $model->scenario = 'public_register';
        }

        // JIKA FORM DISUBMIT
        if ($model->load(Yii::$app->request->post())) {
            $ip = Yii::$app->request->userIP ?: 'guest';
            if (!SecurityHelper::checkRateLimit("ppdb:{$ip}", 10, 3600)) {
                Yii::$app->session->setFlash('error', 'Batas pengiriman formulir PPDB dari koneksi Anda telah tercapai (maksimal 10 pendaftaran per jam).');
                return $this->refresh();
            }

            // Set Default Value dari Sistem Publik & Bersihkan Field Sensitif (SEC-07)
            $model->tanggal_daftar = date('Y-m-d');
            $model->status_pendaftaran = 'Baru';
            $model->status_daftar_ulang = 'Belum Daftar Ulang';
            $model->santri_id = null;
            $model->token_daftar_ulang = null;
            $model->created_by = 'Pendaftar Online';

            // Auto Generate Nomor Pendaftaran dengan retry jika terjadi tabrakan (race condition)
            $prefix = "PPDB-" . date('Y') . "-";
            $saved = false;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $lastData = PendaftaranPpdb::find()
                    ->where(['like', 'no_pendaftaran', $prefix . '%', false])
                    ->orderBy(['id' => SORT_DESC])
                    ->one();
                $urut = $lastData ? ((int)substr((string)$lastData->no_pendaftaran, -4)) + 1 + $attempt : (1 + $attempt);
                $model->no_pendaftaran = $prefix . str_pad((string)$urut, 4, "0", STR_PAD_LEFT);
                $model->clearErrors('no_pendaftaran');

                try {
                    if ($model->save()) {
                        $saved = true;
                        break;
                    }
                    // Jika gagal bukan karena kolisi no_pendaftaran, hentikan retry dan tampilkan error validasi
                    if (!$model->hasErrors('no_pendaftaran') || count($model->getErrors()) > 1) {
                        break;
                    }
                } catch (\yii\db\IntegrityException $ie) {
                    if ($attempt === 4) {
                        Yii::error('PPDB no_pendaftaran collision exhausted retries: ' . $ie->getMessage(), __METHOD__);
                        $model->addError('no_pendaftaran', 'Terjadi antrean nomor pendaftaran. Silakan kirim ulang formulir.');
                    }
                }
            }

            if ($saved) {
                $safeNo = Html::encode($model->no_pendaftaran);
                Yii::$app->session->setFlash('success', "Pendaftaran Berhasil! Nomor Pendaftaran Anda: <b>{$safeNo}</b>. Silakan simpan nomor ini dan tunggu panitia menghubungi nomor WhatsApp Anda.");
                return $this->refresh();
            } else {
                $errList = [];
                foreach ($model->getFirstErrors() as $errMsg) {
                    $errList[] = '• ' . Html::encode($errMsg);
                }
                $detailMsg = !empty($errList)
                    ? 'Mohon perbaiki isian berikut:<br>' . implode('<br>', $errList)
                    : 'Mohon maaf, terjadi kesalahan. Periksa kembali kelengkapan data Anda.';
                Yii::$app->session->setFlash('error', $detailMsg);
            }
        }

        $acfData = $this->getWordPressPageAcf('pengaturan-ppdb');

        return $this->render('ppdb', [
            'model' => $model,
            'acfData' => $acfData ?: []
        ]);
    }

    /**
     * 🌟 FORMULIR DAFTAR ULANG & UPLOAD BERKAS CALON SANTRI BARU (DITERIMA - SEC-07)
     */
    public function actionDaftarUlang($token = null)
    {
        $ip = Yii::$app->request->userIP ?: 'guest';
        $cleanToken = is_string($token) ? trim($token) : '';
        if ($cleanToken !== '' || Yii::$app->request->isPost) {
            if (!SecurityHelper::checkRateLimit("daftar_ulang:{$ip}", 30, 900)) {
                Yii::$app->session->setFlash('error', 'Terlalu banyak percobaan akses daftar ulang dari koneksi Anda. Silakan coba lagi dalam 15 menit.');
                return $this->render('daftar-ulang-search');
            }
        }

        $model = null;

        // Wajib menggunakan token kriptografis yang dikirim ke WhatsApp (minimal 20 karakter)
        // Pencarian berbasis no_pendaftaran dinonaktifkan untuk mencegah pengambilalihan akun / IDOR (SEC-07)
        if (strlen($cleanToken) >= 20 && preg_match('/^[A-Za-z0-9_-]+$/', $cleanToken)) {
            $model = PendaftaranPpdb::findOne(['token_daftar_ulang' => $cleanToken]);
        }

        if (Yii::$app->request->isPost && Yii::$app->request->post('cari_no_pendaftaran')) {
            Yii::$app->session->setFlash('error', 'Demi keamanan data pribadi santri, halaman daftar ulang hanya dapat diakses melalui tautan resmi (token rahasia) yang dikirimkan Panitia PPDB ke WhatsApp Orang Tua/Wali saat dinyatakan Diterima.');
            return $this->render('daftar-ulang-search');
        }

        if ($model && $model->hasAttribute('token_expires_at') && !empty($model->token_expires_at)) {
            $expiresTs = strtotime((string)$model->token_expires_at);
            if ($expiresTs !== false && $expiresTs < time()) {
                Yii::$app->session->setFlash('error', 'Tautan daftar ulang telah kedaluwarsa. Silakan hubungi Panitia PPDB untuk mendapatkan tautan daftar ulang baru.');
                return $this->render('daftar-ulang-search');
            }
        }

        if (!$model) {
            if ($cleanToken !== '') {
                Yii::$app->session->setFlash('error', 'Tautan daftar ulang tidak valid atau sudah kedaluwarsa. Silakan periksa kembali pesan WhatsApp resmi dari Panitia PPDB.');
            }
            return $this->render('daftar-ulang-search');
        }

        // PROSES UNGGAH BERKAS SAAT SUBMIT
        if (Yii::$app->request->isPost && !Yii::$app->request->post('cari_no_pendaftaran')) {
            // Blokir upload jika status belum Diterima atau sudah Terverifikasi
            if ($model->status_pendaftaran !== 'Diterima') {
                Yii::$app->session->setFlash('error', 'Unggah berkas daftar ulang hanya dapat dilakukan setelah pendaftaran Anda dinyatakan Diterima.');
                return $this->refresh();
            }
            if ($model->status_daftar_ulang === 'Terverifikasi') {
                Yii::$app->session->setFlash('warning', 'Berkas daftar ulang Anda telah terverifikasi dan dikunci. Hubungi panitia PPDB jika memerlukan perubahan.');
                return $this->refresh();
            }

            $privateDirPpdb = SecurityHelper::getPrivateStorageDir('berkas_ppdb');
            $privateDirSantri = SecurityHelper::getPrivateStorageDir('berkas_santri');
            $legacyDirs = [
                $privateDirPpdb,
                Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
                Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
            ];

            $berkasFields = [
                'file_kk' => 'berkas_kk',
                'file_akta' => 'berkas_akta',
                'file_rapor' => 'berkas_rapor',
                'file_foto' => 'berkas_foto',
                'file_ijazah' => 'berkas_ijazah',
                'file_prestasi' => 'berkas_prestasi',
            ];

            $uploadedCount = 0;
            $allowedBerkasExts = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedBerkasMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            $allowedFotoExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedFotoMimes = ['image/jpeg', 'image/png', 'image/webp'];

            foreach ($berkasFields as $fileAttr => $colName) {
                $file = \yii\web\UploadedFile::getInstance($model, $fileAttr);
                if ($file) {
                    $exts = ($fileAttr === 'file_foto') ? $allowedFotoExts : $allowedBerkasExts;
                    $mimes = ($fileAttr === 'file_foto') ? $allowedFotoMimes : $allowedBerkasMimes;

                    $res = SecurityHelper::validateUpload($file, $exts, $mimes, 5 * 1024 * 1024);
                    if (empty($res['valid'])) {
                        Yii::$app->session->setFlash('error', "Berkas {$fileAttr}: " . Html::encode($res['error'] ?? 'Format berkas tidak valid.'));
                        continue;
                    }

                    $ext = $res['ext'];
                    $prefix = 'ppdb_' . $model->id . '_' . str_replace('berkas_', '', $colName);
                    $newFilename = SecurityHelper::generateSafeFileName($prefix, $ext);
                    $oldFile = $model->$colName;

                    if ($file->saveAs($privateDirPpdb . DIRECTORY_SEPARATOR . $newFilename)) {
                        if (!empty($oldFile)) {
                            SecurityHelper::safeUnlink($legacyDirs, $oldFile);
                        }
                        $model->$colName = $newFilename;
                        $uploadedCount++;
                    }
                }
            }

            if ($uploadedCount > 0) {
                $model->tanggal_daftar_ulang = date('Y-m-d H:i:s');
                if ($model->status_daftar_ulang !== 'Terverifikasi') {
                    $model->status_daftar_ulang = 'Menunggu Verifikasi';
                }

                // 🌟 JIKA SANTRI SUDAH MASUK DB SANTRI, SINKRONKAN SEMUA BERKAS KE PRIVATE STORAGE SANTRI!
                if ($model->santri_id) {
                    $santri = \common\models\Santri::findOne($model->santri_id);
                    if ($santri) {
                        if (!empty($model->berkas_foto)) {
                            $srcFoto = SecurityHelper::resolveSafeExistingFile($privateDirPpdb, $model->berkas_foto);
                            $fotoExt = $srcFoto ? strtolower(pathinfo($srcFoto, PATHINFO_EXTENSION)) : '';
                            if ($srcFoto !== null && in_array($fotoExt, $allowedFotoExts, true) && @getimagesize($srcFoto) !== false) {
                                $dstFotoDir = Yii::getAlias('@backend/web/uploads/santri');
                                if (!is_dir($dstFotoDir)) {
                                    @mkdir($dstFotoDir, 0755, true);
                                }
                                $safeFotoBase = basename($srcFoto);
                                if (@copy($srcFoto, $dstFotoDir . DIRECTORY_SEPARATOR . $safeFotoBase)) {
                                    $santri->foto = $safeFotoBase;
                                }
                            }
                        }
                        $syncMap = [
                            'berkas_kk' => 'berkas_kk',
                            'berkas_akta' => 'berkas_akta',
                            'berkas_rapor' => 'berkas_rapor',
                            'berkas_ijazah' => 'berkas_skl',
                            'berkas_prestasi' => 'berkas_prestasi',
                        ];
                        foreach ($syncMap as $ppdbCol => $santriCol) {
                            if (!empty($model->$ppdbCol)) {
                                $santri->$santriCol = $model->$ppdbCol;
                                $srcFile = $privateDirPpdb . DIRECTORY_SEPARATOR . $model->$ppdbCol;
                                if (is_file($srcFile)) {
                                    @copy($srcFile, $privateDirSantri . DIRECTORY_SEPARATOR . $model->$ppdbCol);
                                }
                                $model->salinBerkasKeSantri($model->$ppdbCol);
                            }
                        }
                        $santri->save(false);
                    }
                }

                if ($model->save(false)) {
                    Yii::$app->session->setFlash('success', '🎉 <b>Alhamdulillah!</b> Berkas pendaftaran ulang berhasil diunggah. Panitia PPDB akan segera memverifikasi berkas Anda.');
                    return $this->refresh();
                }
            } else {
                Yii::$app->session->setFlash('info', 'Silakan pilih berkas yang ingin diunggah terlebih dahulu.');
            }
        }

        $kelengkapan = $model->hitungKelengkapanBerkas();

        return $this->render('daftar-ulang', [
            'model' => $model,
            'kelengkapan' => $kelengkapan,
        ]);
    }

    /**
     * 🌟 UNDUH / PREVIEW BERKAS PPDB OLEH PENDAFTAR DENGAN TOKEN VALID
     */
    public function actionDownloadBerkasPpdb($token, $jenis)
    {
        $ip = Yii::$app->request->userIP ?: 'guest';
        if (!SecurityHelper::checkRateLimit("download_ppdb:{$ip}", 60, 900)) {
            throw new \yii\web\TooManyRequestsHttpException('Terlalu banyak permintaan unduh berkas. Silakan coba lagi nanti.');
        }

        $cleanToken = is_string($token) ? trim($token) : '';
        if (strlen($cleanToken) < 20 || !preg_match('/^[A-Za-z0-9_-]+$/', $cleanToken)) {
            throw new ForbiddenHttpException('Token akses berkas tidak valid.');
        }

        $allowedJenis = ['kk', 'akta', 'rapor', 'foto', 'ijazah', 'prestasi'];
        if (!in_array($jenis, $allowedJenis, true)) {
            throw new NotFoundHttpException('Jenis berkas tidak valid.');
        }

        $model = PendaftaranPpdb::findOne(['token_daftar_ulang' => $cleanToken]);
        if (!$model) {
            throw new NotFoundHttpException('Data pendaftaran tidak ditemukan.');
        }

        if ($model->hasAttribute('token_expires_at') && !empty($model->token_expires_at)) {
            $expiresTs = strtotime((string)$model->token_expires_at);
            if ($expiresTs !== false && $expiresTs < time()) {
                throw new ForbiddenHttpException('Tautan akses berkas telah kedaluwarsa.');
            }
        }

        $col = 'berkas_' . $jenis;
        if (empty($model->$col)) {
            throw new NotFoundHttpException('Berkas belum diunggah.');
        }

        $filePath = SecurityHelper::resolveDocumentFile('berkas_ppdb', $model->$col, [
            Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
            Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
        ]);

        if (!$filePath) {
            throw new NotFoundHttpException('File fisik berkas tidak ditemukan.');
        }

        $safeDownloadName = SecurityHelper::sanitizeDownloadFilename($model->$col, 'berkas_ppdb.pdf');
        return SecurityHelper::sendSafeFile($filePath, $safeDownloadName, true);
    }

  // 🌟 HALAMAN DETAIL UNIT PENDIDIKAN (DYNAMIC & SUPER LENGKAP)
    public function actionUnit($slug)
    {
        $units = [
            'paud' => [
                'nama' => 'PAUD Qu ABC Elrahma',
                'jenjang' => 'Pendidikan Anak Usia Dini',
                'tagline' => 'Membangun Generasi Qur\'ani Sejak Usia Dini',
                'desc' => 'Masa keemasan (golden age) adalah waktu terbaik untuk menanamkan nilai-nilai tauhid dan akhlak. PAUD Qu ABC Elrahma hadir untuk membangun fondasi karakter, kreativitas, dan perkembangan motorik anak dalam lingkungan pendidikan yang ceria, positif, dan Islami.',
                'kepala_sekolah' => 'Bunda Siti Aminah, S.Pd.I',
                'img' => 'https://images.unsplash.com/photo-1587691592099-24045742c181?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Terwujudnya anak usia dini yang sehat, cerdas, ceria, mandiri, dan berakhlak mulia berlandaskan nilai-nilai Al-Qur\'an.',
                'misi' => [
                    'Menyelenggarakan pendidikan yang menyenangkan berbasis bermain dan belajar.',
                    'Menanamkan aqidah dan akhlak Islami sejak usia dini.',
                    'Mengembangkan potensi kecerdasan majemuk (multiple intelligences) anak.'
                ],
                'program_unggulan' => [
                    ['icon' => 'fa-star', 'title' => 'Tahfidz Kids', 'desc' => 'Metode menghafal surah pendek, hadits pilihan, dan doa harian dengan gerakan dan nada ceria.'],
                    ['icon' => 'fa-palette', 'title' => 'Creative & Sensory Play', 'desc' => 'Stimulasi motorik halus dan kasar melalui permainan edukatif dan seni.'],
                    ['icon' => 'fa-seedling', 'title' => 'Character Building', 'desc' => 'Pembiasaan adab harian islami seperti adab makan, masuk toilet, dan menghormati orang tua.']
                ],
                'fasilitas' => ['Taman Bermain Indoor & Outdoor', 'Ruang Kelas Full AC & Multimedia', 'Perpustakaan Mini & Pojok Baca', 'CCTV Keamanan 24 Jam'],
                'ekstra' => ['Mewarnai & Menggambar', 'Outbound Kids (Field Trip)', 'Pengenalan Bahasa (Arab & Inggris Dasar)'],
                'foto_kegiatan' => [
                    'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?auto=format&fit=crop&q=80&w=600'
                ],
                'biaya' => [
                    'uang_masuk' => 'Rp 2.200.000',
                    'spp' => 'Rp 250.000',
                    'periode_spp' => 'bulan',
                    'tipe' => 'Full Day School (Sudah termasuk makan siang & snack)',
                    'cicilan' => 'Dapat diangsur 2x pembayaran dalam 6 bulan pertama',
                    'komponen' => [
                        'Infaq Pembangunan Sarana & Prasarana',
                        'Paket Seragam 3 Stel (Batik, Olahraga, Muslim)',
                        'Buku Panduan Belajar & Modul Bermain Ceria',
                        'Makan Siang & Snack Bergizi Harian',
                        'Pemeriksaan Tumbuh Kembang Santri Cilik Berkala'
                    ],
                    'beasiswa' => 'Tersedia Subsidi SPP dari LAZIS Darul Hikmah untuk Keluarga Kurang Mampu'
                ]
            ],
            'mi' => [
                'nama' => 'MI Al-Qur\'an',
                'jenjang' => 'Madrasah Ibtidaiyah',
                'tagline' => 'Generasi Cerdas, Beradab, dan Cinta Al-Qur\'an',
                'desc' => 'Pendidikan dasar yang menitikberatkan pada penguasaan baca tulis Al-Qur\'an dengan tartil, pembentukan karakter dasar santri, serta keunggulan akademik yang disesuaikan dengan kurikulum Kementerian Agama dan muatan lokal pesantren.',
                'kepala_sekolah' => 'Ust. Ahmad Fauzi, M.Pd',
                'img' => 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Menjadi Madrasah Ibtidaiyah unggulan yang mencetak generasi penghafal Al-Qur\'an, unggul dalam prestasi, dan berakhlaqul karimah.',
                'misi' => [
                    'Menerapkan pembelajaran Al-Qur\'an metode Yanbu\'a secara intensif.',
                    'Menyelenggarakan pembelajaran aktif, inovatif, kreatif, efektif, dan menyenangkan (PAIKEM).',
                    'Membiasakan amaliyah ubudiyah Ahlussunnah wal Jama\'ah.'
                ],
                'program_unggulan' => [
                    ['icon' => 'fa-book-reader', 'title' => 'Tahsin & Tahfidz Terpadu', 'desc' => 'Target hafalan minimal Juz 30 dan surat-surat pilihan saat lulus.'],
                    ['icon' => 'fa-microscope', 'title' => 'Bina Prestasi Akademik', 'desc' => 'Bimbingan khusus untuk olimpiade Sains, Matematika, dan PAI.'],
                    ['icon' => 'fa-praying-hands', 'title' => 'Bina Karakter Islami', 'desc' => 'Pembiasaan Shalat Dhuha, Dhuhur berjamaah, dan kultum santri.']
                ],
                'fasilitas' => ['Gedung Kelas Representatif', 'Laboratorium Komputer Dasar', 'UKS', 'Masjid Utama Pondok'],
                'ekstra' => ['Pramuka Siaga', 'Seni Hadrah & Rebana', 'Khitabah (Pidato)', 'Pencak Silat'],
                'foto_kegiatan' => [
                    'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1510531704581-5b28709e5a9f?auto=format&fit=crop&q=80&w=600'
                ],
                'biaya' => [
                    'uang_masuk' => 'Rp 4.500.000',
                    'spp' => 'Rp 350.000',
                    'periode_spp' => 'bulan',
                    'tipe' => 'Full Day School Terpadu',
                    'cicilan' => 'Dapat diangsur 3x tahapan pembayaran selama 1 tahun',
                    'komponen' => [
                        'Infaq Pengembangan Gedung & Kelas Digital',
                        'Seragam Madrasah Lengkap 4 Stel',
                        'Buku Paket Kurikulum Kemenag & Kitab 1 Tahun',
                        'Bimbingan Intensif Tahsin & Tahfidz Juz 30',
                        'Bebas Biaya Ujian Semester (PAS & PAT)'
                    ],
                    'beasiswa' => 'Beasiswa Bebas Uang Masuk bagi Santri Berprestasi & Yatim Piatu'
                ]
            ],
            'mts' => [
                'nama' => 'MTs YASPI Pakis',
                'jenjang' => 'Madrasah Tsanawiyah',
                'tagline' => 'Unggul dalam Prestasi, Santun dalam Budi Pekerti',
                'desc' => 'Fase krusial pencarian jati diri remaja dibimbing penuh melalui sistem pendidikan yang memadukan ilmu pengetahuan umum (sains & teknologi) dengan pendalaman ilmu agama (Madrasah Diniyah). Disertai program ekstrakurikuler komprehensif.',
                'kepala_sekolah' => 'Bpk. Drs. H. Ridwan, M.Ag',
                'img' => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Terwujudnya madrasah yang populis, kompetitif dalam IPTEK, dan kokoh dalam IMTAQ berbasis nilai pesantren.',
                'misi' => [
                    'Mengoptimalkan proses pembelajaran melalui pendekatan saintifik dan literasi.',
                    'Meningkatkan kemampuan berbahasa Arab dan Inggris.',
                    'Menumbuhkembangkan bakat dan minat santri melalui kegiatan ekstrakurikuler yang intensif.'
                ],
                'program_unggulan' => [
                    ['icon' => 'fa-language', 'title' => 'Bilingual Environment', 'desc' => 'Pembiasaan kosa kata bahasa Arab dan Inggris dalam area madrasah.'],
                    ['icon' => 'fa-laptop-code', 'title' => 'Digital Class & Coding', 'desc' => 'Pengenalan dasar-dasar teknologi informasi dan komputer untuk bekal era digital.'],
                    ['icon' => 'fa-quran', 'title' => 'Kajian Kitab Dasar', 'desc' => 'Pembekalan ilmu Nahwu, Shorof, dan pengenalan kitab kuning ala pesantren salaf.']
                ],
                'fasilitas' => ['Laboratorium IPA', 'Laboratorium Komputer & Bahasa', 'Asrama Santri Terpadu', 'Lapangan Olahraga'],
                'ekstra' => ['Pramuka Penggalang', 'Pencak Silat Pagar Nusa', 'Marching Band', 'English & Arabic Club'],
                'foto_kegiatan' => [
                    'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1510531704581-5b28709e5a9f?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1542814881-2292f7eaafc8?auto=format&fit=crop&q=80&w=600'
                ],
                'biaya' => [
                    'uang_masuk' => 'Rp 6.800.000',
                    'spp' => 'Rp 850.000',
                    'periode_spp' => 'bulan',
                    'tipe' => 'Boarding School (All-In: Sekolah + Asrama + Makan 3x Sehari)',
                    'cicilan' => 'Dapat diangsur 3x tahapan pembayaran resmi yayasan',
                    'komponen' => [
                        'Infaq Sarana Madrasah & Fasilitas Kamar Asrama',
                        'Ranjang Pribadi, Kasur & Lemari Pakaian Santri',
                        'Makan 3 Kali Sehari Menu Sehat Higienis',
                        'Seragam Madrasah, Batik, Olahraga & Jubah Santri (4 Stel)',
                        'Paket Kitab Kuning Diniyah & Bimbingan Ustadz 24 Jam',
                        'Layanan Pos Kesehatan Santri (Poskestren)'
                    ],
                    'beasiswa' => 'Beasiswa Tahfidz Al-Qur\'an (Hafal 10-30 Juz) & Juara KSM/OSN'
                ]
            ],
            'ma' => [
                'nama' => 'MA Progresif',
                'jenjang' => 'Madrasah Aliyah',
                'tagline' => 'Mencetak Intelektual Muslim yang Progresif & Global',
                'desc' => 'Mempersiapkan santri menjadi intelektual muslim yang progresif. Kurikulum di MA dirancang khusus untuk memastikan santri memiliki penguasaan akademik yang kuat guna menembus Perguruan Tinggi Negeri (PTN) maupun luar negeri.',
                'kepala_sekolah' => 'K.H. Muhammad Abdullah, Lc., M.A',
                'img' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Menjadi pusat keunggulan (center of excellence) dalam melahirkan generasi cendekiawan muslim berakhlak mulia, berwawasan global, dan berjiwa kepemimpinan.',
                'misi' => [
                    'Menyelenggarakan kurikulum integratif antara sains modern dan ilmu agama (Tafaqquh Fiddin).',
                    'Membekali santri dengan kemampuan riset, literasi digital, dan kewirausahaan.',
                    'Memfasilitasi bimbingan intensif sukses UTBK dan beasiswa ke luar negeri.'
                ],
                'program_unggulan' => [
                    ['icon' => 'fa-graduation-cap', 'title' => 'Intensif Sukses PTN', 'desc' => 'Program *try out* rutin dan bimbingan belajar khusus menembus kampus negeri favorit.'],
                    ['icon' => 'fa-book-reader', 'title' => 'Program Takhasus Kitab', 'desc' => 'Pendalaman literatur pesantren klasik (kitab kuning) untuk kader ulama masa depan.'],
                    ['icon' => 'fa-globe', 'title' => 'Global Leadership', 'desc' => 'Pelatihan kepemimpinan, public speaking, dan organisasi santri terpadu (OSIS/IPNU).']
                ],
                'fasilitas' => ['Laboratorium Riset & Sains', 'Perpustakaan Digital', 'Asrama Eksklusif', 'Studio Multimedia'],
                'ekstra' => ['KIR (Karya Ilmiah Remaja)', 'Tahfidz Al-Qur\'an', 'Jurnalistik', 'Desain Grafis & IT'],
                'foto_kegiatan' => [
                    'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1544207959-c1d46b7a2d8b?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1601287957788-b4b0ed183d37?auto=format&fit=crop&q=80&w=600'
                ],
                'biaya' => [
                    'uang_masuk' => 'Rp 7.500.000',
                    'spp' => 'Rp 950.000',
                    'periode_spp' => 'bulan',
                    'tipe' => 'Boarding School (All-In: Madrasah + Asrama + Makan 3x Sehari)',
                    'cicilan' => 'Dapat diangsur 3x tahapan pembayaran resmi yayasan',
                    'komponen' => [
                        'Infaq Pengembangan Madrasah, Lab Sains & Riset',
                        'Kamar Asrama Eksklusif + Loker & Ranjang Nyaman',
                        'Konsumsi Makan 3 Kali Sehari Menu Sehat Bergizi',
                        'Seragam Madrasah & Jas Almamater Eksklusif (4 Stel)',
                        'Bimbingan Intensif Sukses UTBK & Masuk PTN Favorit',
                        'Kitab Kuning Takhasus Tafsir, Hadits & Ushul Fiqih'
                    ],
                    'beasiswa' => 'Beasiswa Bebas Biaya Penuh bagi Hafidz 30 Juz & Jalur Prestasi Nasional'
                ]
            ],
            'smk' => [
                'nama' => 'SMK Vokasi & TI Darul Hikmah',
                'jenjang' => 'Sekolah Menengah Kejuruan (SMK)',
                'tagline' => 'Terampil, Mandiri, Berakhlak Qur\'ani, dan Siap Kerja',
                'desc' => 'Menghadirkan kejuruan vokasi bidang Teknologi Informasi dan Rekayasa Komputer yang terintegrasi dengan nilai-nilai kepesantrenan. Santri dibekali keterampilan praktis bersertifikasi industri, siap kerja, dan berakhlak mulia.',
                'kepala_sekolah' => 'Ust. Irfan Maulana, S.Kom., M.T',
                'img' => 'https://images.unsplash.com/photo-1581092921461-eab62e97a780?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Menjadi SMK berbasis pesantren unggulan yang menghasilkan lulusan berkompetensi global, berdaya saing industri, dan berkarakter islami.',
                'misi' => [
                    'Menyelenggarakan pendidikan vokasi berbasis kompetensi dan sertifikasi industri.',
                    'Membangun karakter etos kerja profesional dan berakhlakul karimah.',
                    'Menjalin kemitraan strategis dengan dunia usaha dan dunia industri (DUDI).'
                ],
                'program_unggulan' => [
                    ['icon' => 'fa-laptop-code', 'title' => 'Software & Web Development', 'desc' => 'Pelatihan coding, web design, dan rekayasa perangkat lunak terapan.'],
                    ['icon' => 'fa-network-wired', 'title' => 'Networking & Cyber Security', 'desc' => 'Instalasi jaringan komputer, server linux, dan manajemen keamanan sistem.'],
                    ['icon' => 'fa-certificate', 'title' => 'Sertifikasi BNSP & Industri', 'desc' => 'Uji kompetensi resmi untuk meningkatkan daya saing kerja lulusan.']
                ],
                'fasilitas' => ['Lab Komputer Spek Tinggi', 'Workshop Jaringan & Fiber Optic', 'Asrama Pesantren', 'Studio Multimedia'],
                'ekstra' => ['Cyber Security Club', 'Robotika & IoT', 'Desain Grafis & Animasi', 'Hadrah Santri'],
                'foto_kegiatan' => [
                    'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&q=80&w=600',
                    'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&q=80&w=600'
                ],
                'biaya' => [
                    'uang_masuk' => 'Rp 7.200.000',
                    'spp' => 'Rp 900.000',
                    'periode_spp' => 'bulan',
                    'tipe' => 'Boarding School (All-In: Sekolah + Asrama + Makan 3x Sehari)',
                    'cicilan' => 'Dapat diangsur 3x tahapan pembayaran selama 1 tahun',
                    'komponen' => [
                        'Infaq Pemakaian Laboratorium Komputer & Server',
                        'Kamar Asrama Santri + Ranjang & Lemari Pribadi',
                        'Konsumsi Makan 3 Kali Sehari Higienis & Bergizi',
                        'Seragam Praktik Lab, Wearpack & Seragam Madrasah (4 Stel)',
                        'Uji Sertifikasi Kompetensi Kejuruan & Magang Industri',
                        'Pembinaan Kepesantrenan Malam & Poskestren'
                    ],
                    'beasiswa' => 'Beasiswa Minat Bakat IT & Keringanan bagi Keluarga Prasejahtera'
                ]
            ],
            's1' => [
                'nama' => 'S1 FAI UNDARIS',
                'jenjang' => 'Perguruan Tinggi - Strata 1',
                'tagline' => 'Mencetak Sarjana Cendekia Muslim',
                'desc' => 'Program Strata 1 Fakultas Agama Islam dirancang untuk mencetak sarjana yang profesional, berwawasan luas, tangguh, dan siap menjadi agen perubahan di tengah masyarakat modern.',
                'kepala_sekolah' => 'Dr. H. Ahmad Musthofa, M.Ag (Dekan)',
                'img' => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Menjadi fakultas pelopor dalam pengembangan ilmu keislaman yang integratif dan aplikatif di tingkat nasional.',
                'misi' => ['Menyelenggarakan tridharma perguruan tinggi yang bermutu.', 'Mengembangkan riset di bidang pendidikan dan syariah.', 'Menjalin kemitraan dengan lembaga dalam dan luar negeri.'],
                'program_unggulan' => [
                    ['icon' => 'fa-chalkboard-teacher', 'title' => 'Praktek Pengalaman Lapangan (PPL)', 'desc' => 'Terjun langsung ke sekolah-sekolah untuk melatih kompetensi mengajar nyata.'],
                    ['icon' => 'fa-book', 'title' => 'Publikasi Jurnal Ilmiah', 'desc' => 'Bimbingan intensif penulisan artikel ilmiah bagi mahasiswa tingkat akhir.']
                ],
                'fasilitas' => ['Ruang Kuliah Ber-AC', 'Perpustakaan Universitas', 'Auditorium', 'Lab Komputer'],
                'ekstra' => ['BEM Fakultas', 'UKM Seni & Olahraga', 'Lembaga Dakwah Kampus'],
                'foto_kegiatan' => ['https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=600'],
                'biaya' => [
                    'uang_masuk' => 'Rp 3.500.000',
                    'spp' => 'Rp 2.400.000',
                    'periode_spp' => 'semester',
                    'tipe' => 'Per Semester (Setara ~Rp 400.000 / bulan)',
                    'cicilan' => 'Dapat diangsur 2x pembayaran per semester aktif',
                    'komponen' => [
                        'Biaya Registrasi Awal & Matrikulasi Kemahasiswaan',
                        'Jas Almamater Resmi UNDARIS & KTM Digital',
                        'Akses Perpustakaan Kampus & Jurnal Ilmiah Bereputasi',
                        'Praktik Pengalaman Lapangan (PPL) & Kuliah Kerja Nyata (KKN)',
                        'Opsi Asrama Mahasiswa / Santri Mukim di Pesantren'
                    ],
                    'beasiswa' => 'Tersedia Beasiswa KIP Kuliah & Beasiswa Prestasi IPK Cumlaude'
                ]
            ],
            's2' => [
                'nama' => 'S2 FAI UNDARIS',
                'jenjang' => 'Perguruan Tinggi - Magister',
                'tagline' => 'Pengembangan Riset Akademik Tingkat Lanjut',
                'desc' => 'Program Magister Fakultas Agama Islam diperuntukkan bagi para praktisi, guru, dan akademisi yang ingin mendalami ilmu pendidikan Islam dan riset tingkat lanjut.',
                'kepala_sekolah' => 'Prof. Dr. H. Syamsuddin, M.A (Direktur Pascasarjana)',
                'img' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&q=80&w=1200',
                'visi' => 'Menjadi program pascasarjana terkemuka dalam mencetak magister yang ahli riset dan inovasi pendidikan Islam.',
                'misi' => ['Meningkatkan kualitas penelitian tesis.', 'Mendorong publikasi internasional.', 'Membangun iklim akademik yang kritis dan solutif.'],
                'program_unggulan' => [
                    ['icon' => 'fa-award', 'title' => 'Riset Kolaboratif', 'desc' => 'Dosen dan mahasiswa bekerjasama dalam penelitian hibah nasional.'],
                ],
                'fasilitas' => ['Ruang Kuliah Pascasarjana Eksklusif', 'Akses Jurnal Internasional', 'Ruang Seminar'],
                'ekstra' => ['Forum Diskusi Mahasiswa Pascasarjana'],
                'foto_kegiatan' => ['https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&q=80&w=600'],
                'biaya' => [
                    'uang_masuk' => 'Rp 4.000.000',
                    'spp' => 'Rp 4.500.000',
                    'periode_spp' => 'semester',
                    'tipe' => 'Per Semester (Jadwal Perkuliahan Fleksibel / Hybrid)',
                    'cicilan' => 'Dapat diangsur bertahap sesuai kalender akademik pascasarjana',
                    'komponen' => [
                        'Pendaftaran, Matrikulasi & Kuliah Perdana',
                        'Dosen Guru Besar (Profesor) & Doktor Pakar Pendidikan Islam',
                        'Bimbingan Penulisan Tesis Terstruktur hingga Sidang Terbuka',
                        'Akses Jurnal Internasional Terindeks Scopus & Sinta',
                        'Ruang Kuliah Pascasarjana Eksklusif & Jaringan Riset Nasional'
                    ],
                    'beasiswa' => 'Keringanan Biaya Pendidikan bagi Guru / Tenaga Pendidik Madrasah'
                ]
            ]
        ];

        $slug = strtolower(trim((string)$slug));

        if (!isset($units[$slug])) {
            // Alias matching untuk slug panjang dari nama_unit di database
            if (strpos($slug, 'paud') !== false || strpos($slug, 'tk') !== false) {
                $slug = 'paud';
            } elseif (preg_match('/(^|-)mi($|-)|ibtidaiyah/', $slug)) {
                $slug = 'mi';
            } elseif (strpos($slug, 'mts') !== false || strpos($slug, 'tsanawiyah') !== false) {
                $slug = 'mts';
            } elseif (preg_match('/(^|-)ma($|-)|aliyah/', $slug)) {
                $slug = 'ma';
            } elseif (strpos($slug, 'diniyah') !== false || strpos($slug, 'madin') !== false || strpos($slug, 'pesantren') !== false || strpos($slug, 'pondok') !== false) {
                return $this->redirect(['/site/pesantren']);
            } elseif (strpos($slug, 's2') !== false || strpos($slug, 'magister') !== false || strpos($slug, 'pasca') !== false) {
                $slug = 's2';
            } elseif (strpos($slug, 'kuliah') !== false || strpos($slug, 's1') !== false || strpos($slug, 'sarjana') !== false || strpos($slug, 'undaris') !== false) {
                $slug = 's1';
            }
        }

        if (!isset($units[$slug])) {
            throw new \yii\web\NotFoundHttpException("Halaman Unit Pendidikan tidak ditemukan.");
        }

        return $this->render('unit', [
            'data' => $units[$slug]
        ]);
    }
// =====================================================================
    // 🌟 1. MESIN PENYEDOT API WORDPRESS (HEADLESS CMS)
    // =====================================================================
    private function getWpApiUrl(): string
    {
        $envUrl = getenv('WP_API_URL');
        if (is_string($envUrl) && trim($envUrl) !== '') {
            return rtrim(trim($envUrl), '/');
        }
        $paramUrl = Yii::$app->params['wp_api_url'] ?? '';
        return is_string($paramUrl) ? rtrim(trim($paramUrl), '/') : '';
    }

    private function getWpUploadsBaseUrl(): string
    {
        $envUploads = getenv('WP_UPLOADS_URL');
        if (is_string($envUploads) && trim($envUploads) !== '') {
            return rtrim(trim($envUploads), '/') . '/';
        }
        $apiUrl = $this->getWpApiUrl();
        if ($apiUrl !== '') {
            $base = preg_replace('#/wp-json/wp/v2$#i', '', $apiUrl);
            return rtrim((string)$base, '/') . '/wp-content/uploads/';
        }
        return '/wp-content/uploads/';
    }

    private function fetchWordPressData($endpoint)
    {
        $wpApiUrl = $this->getWpApiUrl();
        if ($wpApiUrl === '') {
            return null; // Skip cURL completely if WP_API_URL is not configured
        }

        static $wpAvailable = null;
        if ($wpAvailable === false) {
            return null; // Skip cURL jika WordPress terdeteksi offline di request ini
        }

        $cache = Yii::$app->has('cache') ? Yii::$app->cache : null;
        $unreachableKey = 'wp_api_unreachable_' . md5($wpApiUrl);
        if ($cache && $cache->get($unreachableKey)) {
            $wpAvailable = false;
            return null; // Cached as unreachable for 5 minutes
        }

        $url = $wpApiUrl . $endpoint;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 300); // 300ms cepat cek koneksi
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 600); // Maksimal 600ms tunggu response
        SecurityHelper::applySecureCurlTls($ch);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Kalau sukses (Kode 200), ubah JSON jadi Array PHP
        if ($httpCode == 200 && $response) {
            $wpAvailable = true;
            return json_decode($response, true);
        }

        $wpAvailable = false;
        if ($cache) {
            $cache->set($unreachableKey, true, 300);
        }
        return null; // Kalau WP mati atau error, kembalikan null
    }

    /**
     * Mengambil data ACF untuk halaman tertentu dari direct DB (kecepatan 0.1ms) atau WP REST API
     */
    public function getWordPressPageAcf($slug = 'pengaturan-landing-page')
    {
        // 1. Prioritaskan Direct DB query dari database WordPress lokal (kecepatan 0.1ms & bebas hambatan timezone / status)
        try {
            $db = Yii::$app->db;
            $post = $db->createCommand("
                SELECT id, post_content, post_title 
                FROM wp_posts 
                WHERE post_name = :slug AND post_type = 'page'
                ORDER BY (post_status = 'publish') DESC, (post_status = 'future') DESC, id DESC 
                LIMIT 1", [':slug' => $slug])->queryOne();

            $pId = !empty($post['id']) ? $post['id'] : (!empty($post['ID']) ? $post['ID'] : null);
            if ($post && $pId) {
                $postId = (int)$pId;
                $metaRows = $db->createCommand("
                    SELECT meta_key, meta_value 
                    FROM wp_postmeta 
                    WHERE post_id = :id AND meta_key NOT LIKE '\_%'", [':id' => $postId])->queryAll();

                $acf = [];
                if (!empty($post['post_content'])) {
                    $acf['post_content'] = $post['post_content'];
                }
                if (!empty($post['post_title'])) {
                    $acf['post_title'] = $post['post_title'];
                }

                // Hanya resolve wp_posts.guid untuk meta_key bertipe media/gambar (hindari tabrakan angka statistik/tahun)
                $mediaKeyPattern = '/(logo|foto|gambar|image|banner|icon|bg|background|thumbnail|hero|slide|galeri)/i';
                $mediaAttachmentIds = [];
                foreach ($metaRows as $row) {
                    $mKey = (string)$row['meta_key'];
                    $val = $row['meta_value'];
                    if (preg_match($mediaKeyPattern, $mKey) && is_numeric($val) && (int)$val > 0) {
                        $mediaAttachmentIds[] = (int)$val;
                    }
                }

                $attachmentMap = [];
                $mediaAttachmentIds = array_values(array_unique($mediaAttachmentIds));
                if (!empty($mediaAttachmentIds)) {
                    $attRows = (new \yii\db\Query())
                        ->select(['id', 'guid'])
                        ->from('wp_posts')
                        ->where(['id' => $mediaAttachmentIds, 'post_type' => 'attachment'])
                        ->all($db);
                    foreach ($attRows as $attRow) {
                        if (!empty($attRow['guid'])) {
                            $attachmentMap[(int)$attRow['id']] = $attRow['guid'];
                        }
                    }
                }

                foreach ($metaRows as $row) {
                    $mKey = (string)$row['meta_key'];
                    $val = $row['meta_value'];
                    if (preg_match($mediaKeyPattern, $mKey) && is_numeric($val) && isset($attachmentMap[(int)$val])) {
                        $acf[$mKey] = ['url' => $attachmentMap[(int)$val]];
                        continue;
                    }
                    $acf[$mKey] = $val;
                }

                if (!empty($acf)) {
                    return $acf;
                }
            }
        } catch (\Exception $e) {
            Yii::warning("Direct WP DB query error: " . $e->getMessage(), __METHOD__);
        }

        // 2. Fallback sedot via WP REST API standard jika direct DB tidak menemukan
        $halamanPengaturan = $this->fetchWordPressData('/pages?slug=' . urlencode($slug) . '&acf_format=standard');
        if (!empty($halamanPengaturan) && isset($halamanPengaturan[0]['acf']) && is_array($halamanPengaturan[0]['acf'])) {
            return $halamanPengaturan[0]['acf'];
        }

        return [];
    }

    /**
     * Fallback ambil daftar postingan berita dari database WordPress (batch query tanpa N+1)
     */
    public function getWordPressPostsFallback($limit = 50)
    {
        try {
            $db = Yii::$app->db;
            $posts = $db->createCommand("
                SELECT p.id, p.post_title, p.post_name, p.post_date, p.post_excerpt, p.post_content, u.display_name AS author_name 
                FROM wp_posts p
                LEFT JOIN wp_users u ON p.post_author = u.id
                WHERE p.post_type = 'post' AND p.post_status IN ('publish', 'future')
                ORDER BY p.post_date DESC 
                LIMIT " . (int)$limit)->queryAll();

            if (empty($posts)) {
                return [];
            }

            $postIds = [];
            foreach ($posts as $p) {
                $id = (int)($p['id'] ?? ($p['ID'] ?? 0));
                if ($id > 0) {
                    $postIds[] = $id;
                }
            }
            $postIds = array_values(array_unique($postIds));
            if (empty($postIds)) {
                return [];
            }

            // 1. Batch-fetch kategori untuk seluruh postIds
            $catMap = [];
            $catRows = (new \yii\db\Query())
                ->select(['tr.object_id', 't.name'])
                ->from(['tr' => 'wp_term_relationships'])
                ->innerJoin(['tt' => 'wp_term_taxonomy'], 'tt.term_taxonomy_id = tr.term_taxonomy_id')
                ->innerJoin(['t' => 'wp_terms'], 't.term_id = tt.term_id')
                ->where(['tr.object_id' => $postIds, 'tt.taxonomy' => 'category'])
                ->all($db);
            foreach ($catRows as $cr) {
                $oid = (int)$cr['object_id'];
                if (!isset($catMap[$oid])) {
                    $catMap[$oid] = $cr['name'];
                }
            }

            // 2. Batch-fetch wp_postmeta (_thumbnail_id, custom_image_url, penulis_nama)
            $metaRows = (new \yii\db\Query())
                ->select(['post_id', 'meta_key', 'meta_value'])
                ->from('wp_postmeta')
                ->where([
                    'post_id' => $postIds,
                    'meta_key' => ['_thumbnail_id', 'custom_image_url', 'penulis_nama'],
                ])
                ->all($db);

            $metaMap = [];
            $thumbIds = [];
            foreach ($metaRows as $mr) {
                $pid = (int)$mr['post_id'];
                $mk = (string)$mr['meta_key'];
                if (!isset($metaMap[$pid][$mk])) {
                    $metaMap[$pid][$mk] = $mr['meta_value'];
                }
                if ($mk === '_thumbnail_id' && is_numeric($mr['meta_value']) && (int)$mr['meta_value'] > 0) {
                    $thumbIds[] = (int)$mr['meta_value'];
                }
            }

            // 3. Batch-fetch wp_posts attachments (guid) & fallback _wp_attached_file
            $thumbGuidMap = [];
            $thumbFileMap = [];
            $thumbIds = array_values(array_unique($thumbIds));
            if (!empty($thumbIds)) {
                $attRows = (new \yii\db\Query())
                    ->select(['id', 'guid'])
                    ->from('wp_posts')
                    ->where(['id' => $thumbIds])
                    ->all($db);
                foreach ($attRows as $ar) {
                    if (!empty($ar['guid'])) {
                        $thumbGuidMap[(int)$ar['id']] = $ar['guid'];
                    }
                }

                $missingThumbIds = array_values(array_diff($thumbIds, array_keys($thumbGuidMap)));
                if (!empty($missingThumbIds)) {
                    $fileRows = (new \yii\db\Query())
                        ->select(['post_id', 'meta_value'])
                        ->from('wp_postmeta')
                        ->where(['post_id' => $missingThumbIds, 'meta_key' => '_wp_attached_file'])
                        ->all($db);
                    foreach ($fileRows as $fr) {
                        if (!empty($fr['meta_value'])) {
                            $thumbFileMap[(int)$fr['post_id']] = $fr['meta_value'];
                        }
                    }
                }
            }

            $uploadsBase = $this->getWpUploadsBaseUrl();
            $result = [];
            foreach ($posts as $p) {
                $pId = (int)($p['id'] ?? ($p['ID'] ?? 0));
                if ($pId <= 0) {
                    continue;
                }

                $cat = $catMap[$pId] ?? null;
                $thumbId = isset($metaMap[$pId]['_thumbnail_id']) ? (int)$metaMap[$pId]['_thumbnail_id'] : 0;
                $imgUrl = '';
                if ($thumbId > 0) {
                    if (!empty($thumbGuidMap[$thumbId])) {
                        $imgUrl = $thumbGuidMap[$thumbId];
                    } elseif (!empty($thumbFileMap[$thumbId])) {
                        $imgUrl = $uploadsBase . ltrim((string)$thumbFileMap[$thumbId], '/');
                    }
                }
                if (!$imgUrl && !empty($metaMap[$pId]['custom_image_url'])) {
                    $imgUrl = $metaMap[$pId]['custom_image_url'];
                }

                $author = !empty($metaMap[$pId]['penulis_nama'])
                    ? $metaMap[$pId]['penulis_nama']
                    : ($p['author_name'] ?: 'Humas Pesantren');

                $kategoriName = $cat ?: 'Warta Pesantren';

                $result[] = [
                    'id' => $pId,
                    'slug' => $p['post_name'],
                    'title' => ['rendered' => $p['post_title']],
                    'date' => $p['post_date'],
                    'excerpt' => ['rendered' => $p['post_excerpt'] ?: mb_strimwidth(strip_tags((string)$p['post_content']), 0, 160, '...')],
                    'content' => ['rendered' => $p['post_content']],
                    'category' => $kategoriName,
                    'kategori_custom' => $kategoriName,
                    'author' => $author,
                    'penulis_custom' => $author,
                    'img' => $imgUrl ?: 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=1000',
                    'gambar_custom' => $imgUrl ?: 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=1000',
                    '_embedded' => [
                        'wp:featuredmedia' => [
                            ['source_url' => $imgUrl]
                        ],
                        'wp:term' => [
                            [['name' => $kategoriName]]
                        ],
                        'author' => [
                            ['name' => $author]
                        ]
                    ]
                ];
            }
            return $result;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Mengambil 1 detail artikel berita dari direct DB wp_posts
     */
    public function getWordPressSinglePostFallback($slug)
    {
        try {
            $db = Yii::$app->db;
            $p = $db->createCommand("
                SELECT p.id, p.post_title, p.post_name, p.post_date, p.post_excerpt, p.post_content, u.display_name AS author_name 
                FROM wp_posts p
                LEFT JOIN wp_users u ON p.post_author = u.id
                WHERE p.post_name = :slug AND p.post_type = 'post' AND p.post_status IN ('publish', 'future')
                LIMIT 1", [':slug' => $slug])->queryOne();

            if ($p) {
                $pId = (int)($p['id'] ?? ($p['ID'] ?? 0));

                // Kategori
                $cat = $db->createCommand("
                    SELECT t.name 
                    FROM wp_terms t
                    JOIN wp_term_taxonomy tt ON t.term_id = tt.term_id
                    JOIN wp_term_relationships tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
                    WHERE tr.object_id = :id AND tt.taxonomy = 'category'
                    LIMIT 1", [':id' => $pId])->queryScalar();

                // Batch-fetch postmeta untuk post ini
                $metaRows = (new \yii\db\Query())
                    ->select(['meta_key', 'meta_value'])
                    ->from('wp_postmeta')
                    ->where([
                        'post_id' => $pId,
                        'meta_key' => ['_thumbnail_id', 'custom_image_url', 'penulis_nama'],
                    ])
                    ->all($db);
                $postMeta = [];
                foreach ($metaRows as $mr) {
                    if (!isset($postMeta[$mr['meta_key']])) {
                        $postMeta[$mr['meta_key']] = $mr['meta_value'];
                    }
                }

                // Gambar
                $thumbId = isset($postMeta['_thumbnail_id']) ? (int)$postMeta['_thumbnail_id'] : 0;
                $imgUrl = '';
                if ($thumbId > 0) {
                    $imgUrl = $db->createCommand("SELECT guid FROM wp_posts WHERE id = :thumbId", [':thumbId' => $thumbId])->queryScalar();
                    if (!$imgUrl) {
                        $attFile = $db->createCommand("SELECT meta_value FROM wp_postmeta WHERE post_id = :thumbId AND meta_key = '_wp_attached_file'", [':thumbId' => $thumbId])->queryScalar();
                        if ($attFile) {
                            $imgUrl = $this->getWpUploadsBaseUrl() . ltrim((string)$attFile, '/');
                        }
                    }
                }
                if (!$imgUrl && !empty($postMeta['custom_image_url'])) {
                    $imgUrl = $postMeta['custom_image_url'];
                }

                // Penulis
                $author = !empty($postMeta['penulis_nama'])
                    ? $postMeta['penulis_nama']
                    : ($p['author_name'] ?: 'Humas Pesantren');

                $kategoriName = $cat ?: 'Warta Pesantren';

                return [
                    'id' => $pId,
                    'slug' => $p['post_name'],
                    'title' => ['rendered' => $p['post_title']],
                    'date' => $p['post_date'],
                    'excerpt' => ['rendered' => $p['post_excerpt'] ?: mb_strimwidth(strip_tags((string)$p['post_content']), 0, 160, '...')],
                    'content' => ['rendered' => $p['post_content']],
                    'category' => $kategoriName,
                    'kategori_custom' => $kategoriName,
                    'author' => $author,
                    'penulis_custom' => $author,
                    'img' => $imgUrl ?: 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=1200',
                    'gambar_custom' => $imgUrl ?: 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=1200',
                    '_embedded' => [
                        'wp:featuredmedia' => [
                            ['source_url' => $imgUrl]
                        ],
                        'wp:term' => [
                            [['name' => $kategoriName]]
                        ],
                        'author' => [
                            ['name' => $author]
                        ]
                    ]
                ];
            }
        } catch (\Exception $e) {
            return null;
        }
        return null;
    }

    // =====================================================================
    // 🌟 2. HALAMAN "DAFTAR SEMUA BERITA" (SEDOT DARI WP / LOKAL)
    // =====================================================================
    public function actionSemuaBerita()
    {
        $allDefaults = array_values($this->getDefaultArticles());

        // 1. Tarik berita langsung dari direct DB WordPress (kecepatan 0.1ms, real-time saat diedit di WP)
        $daftarBerita = $this->getWordPressPostsFallback(50);

        // 2. Jika DB kosong, coba dari REST API
        if (empty($daftarBerita)) {
            $daftarBerita = $this->fetchWordPressData('/posts?_embed&per_page=50');
        }

        // 3. Fallback default jika WP belum ada data
        if (empty($daftarBerita)) {
            $daftarBerita = $allDefaults;
        }

        $acfData = $this->getWordPressPageAcf('pengaturan-berita');

        return $this->render('semua-berita', [
            'daftarBerita' => $daftarBerita,
            'acfData' => $acfData ?: []
        ]);
    }

    // =====================================================================
    // 🌟 3. HALAMAN "BACA SELENGKAPNYA" (DETAIL BERITA / ARTIKEL)
    // =====================================================================
    public function actionBerita($slug)
    {
        $allDefaults = $this->getDefaultArticles();
        
        // Pemetaan alias slug jika ada perbedaan penamaan
        $aliasMap = [
            'ppdb-pesantren-2026-2027' => 'penerimaan-santri-baru-2026',
            'santri-juara-mqk-2026' => 'santri-darul-hikmah-juara-mqk-provinsi',
        ];
        if (isset($aliasMap[$slug])) {
            $slug = $aliasMap[$slug];
        }

        $beritaData = null;

        // 1. Coba sedot langsung dari database wp_posts (kecepatan 0.1ms & langsung terbaca saat diedit)
        $beritaData = $this->getWordPressSinglePostFallback($slug);

        // 2. Coba sedot dari WordPress API jika belum ketemu
        if (!$beritaData) {
            $beritaWP = $this->fetchWordPressData('/posts?_embed&slug=' . urlencode($slug));
            if (!empty($beritaWP) && isset($beritaWP[0])) {
                $beritaData = $beritaWP[0];
            }
        }

        // 3. Jika WP offline atau berita tidak ada di WP, ambil dari data lokal
        if (!$beritaData && isset($allDefaults[$slug])) {
            $beritaData = $allDefaults[$slug];
        }

        // 4. Fallback ramah jika slug tidak ditemukan sama sekali
        if (!$beritaData) {
            $firstArticle = reset($allDefaults);
            $beritaData = $firstArticle;
        }

        // Sanitasi HTML konten berita untuk mencegah Stored XSS (SEC-29)
        if (isset($beritaData['content']['rendered'])) {
            $beritaData['content']['rendered'] = HtmlPurifier::process((string)$beritaData['content']['rendered']);
        }
        if (isset($beritaData['excerpt']['rendered'])) {
            $beritaData['excerpt']['rendered'] = HtmlPurifier::process((string)$beritaData['excerpt']['rendered']);
        }

        // Ambil daftar artikel lengkap untuk navigasi prev/next & related
        $allPosts = $this->getWordPressPostsFallback(50);
        $allValues = !empty($allPosts) ? $allPosts : array_values($allDefaults);

        $currentIndex = 0;
        foreach ($allValues as $idx => $item) {
            if (($item['slug'] ?? '') === ($beritaData['slug'] ?? $slug)) {
                $currentIndex = $idx;
                break;
            }
        }
        $prevArticle = ($currentIndex > 0) ? $allValues[$currentIndex - 1] : null;
        $nextArticle = ($currentIndex < count($allValues) - 1) ? $allValues[$currentIndex + 1] : null;

        // Berita terkait (3 artikel lainnya)
        $beritaTerkait = [];
        foreach ($allValues as $item) {
            if (($item['slug'] ?? '') !== ($beritaData['slug'] ?? $slug) && count($beritaTerkait) < 3) {
                $beritaTerkait[] = $item;
            }
        }

        // Berita populer untuk sidebar (4 artikel)
        $beritaPopuler = array_slice($allValues, 0, 4);

        // Daftar kategori dan jumlah artikel per kategori
        $kategoriList = [];
        foreach ($allValues as $item) {
            $catName = $item['category'] ?? ($item['kategori_custom'] ?? ($item['_embedded']['wp:term'][0][0]['name'] ?? 'Warta'));
            $kategoriList[$catName] = ($kategoriList[$catName] ?? 0) + 1;
        }

        return $this->render('berita', [
            'data' => $beritaData,
            'slug' => $slug,
            'prevArticle' => $prevArticle,
            'nextArticle' => $nextArticle,
            'beritaTerkait' => $beritaTerkait,
            'beritaPopuler' => $beritaPopuler,
            'kategoriList' => $kategoriList,
        ]);
    }

    /**
     * Database artikel berita default & lengkap pesantren (Fallback bila WP offline)
     * Format diselaraskan 100% dengan struktur REST API WordPress (_embedded dsb)
     */
    public function getDefaultArticles()
    {
        return [
            'pengajian-akbar-haul-kyai-abdan' => [
                'slug' => 'pengajian-akbar-haul-kyai-abdan',
                'title' => [
                    'rendered' => 'Semarak Haul Akbar KH. Abdan Syakur & Silaturahmi Nasional Alumni Lintas Angkatan'
                ],
                'date' => '2026-09-18 09:30:00',
                'category' => 'Kegiatan Pesantren',
                'author' => 'Panitia Haul Akbar',
                'read_time' => '4 Menit Baca',
                'views' => '1.420x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1601287957788-b4b0ed183d37?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['Haul Akbar', 'Kyai Abdan', 'Alumni', 'Pesantren', 'Silaturahmi'],
                'excerpt' => [
                    'rendered' => 'Ribuan jamaah, santri, dan alumni dari berbagai penjuru nusantara memadati kompleks Pondok Pesantren Darul Hikmah dalam rangka peringatan Haul Akbar KH. Abdan Syakur yang dirangkai dengan temu akbar alumni lintas angkatan.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Suasana khidmat dan penuh berkah menyelimuti kompleks Pondok Pesantren Darul Hikmah Kyai Abdan, Magelang. Ribuan jamaah, santri, wali santri, serta para alumni dari lintas angkatan memadati pelataran pesantren untuk menghadiri puncak peringatan Haul Akbar KH. Abdan Syakur sekaligus Silaturahmi Nasional Alumni.
                    </p>

                    <p>
                        Rangkaian peringatan haul tahun ini diawali sejak pagi hari dengan pelaksanaan <strong>Khotmil Qur\'an bil Ghoib 30 Juz</strong> oleh para asatidz dan santri tahfidz, dilanjutkan dengan pembacaan Maulid Simthudduror yang diiringi oleh grup hadroh santri pusat. Suasana semakin haru saat pembacaan manaqib dan kilas balik perjuangan KH. Abdan Syakur dalam merintis dakwah Islam dan pendidikan pesantren di wilayah Magelang dan sekitarnya.
                    </p>

                    <h2>Refleksi Perjuangan & Keteladanan Muassis</h2>
                    <p>
                        Dalam mau\'izhah hasanah yang disampaikan oleh Pengasuh Pesantren, ditekankan pentingnya menjaga sanad keilmuan dan keteladanan akhlak yang telah diwariskan oleh almarhum muassis.
                    </p>

                    <blockquote class="blockquote my-4">
                        <p class="mb-2">"Haul bukan sekadar seremonial tahunan untuk mengenang yang telah tiada, melainkan sebuah ikhtiar suci untuk merevitalisasi ruh perjuangan, mengokohkan keikhlasan berkhidmah, dan menyambungkan kembali tali sanad thalabul \'ilmi dengan muassis tercinta."</p>
                        <footer class="blockquote-footer">Mau\'izhah Hasanah Pengasuh Pondok Pesantren Darul Hikmah</footer>
                    </blockquote>

                    <p>
                        Beliau juga mengingatkan bahwa tantangan santri di era modern semakin kompleks. Santri tidak boleh hanya berdiam diri di menara gading, namun harus memiliki ketangguhan aqidah Ahlussunnah wal Jama\'ah an-Nahdliyyah serta kecakapan untuk berkontribusi positif bagi kemaslahatan masyarakat luas.
                    </p>

                    <h2>Temu Akbar & Penguatan Sinergi Alumni Lintas Angkatan</h2>
                    <p>
                        Acara dilanjutkan dengan Musyawarah Nasional Ikatan Alumni Santri Darul Hikmah (IKASDA). Agenda utama musyawarah ini menitikberatkan pada tiga pilar strategis:
                    </p>

                    <ul class="styled-article-list mb-4">
                        <li><strong>Penguatan Beasiswa Santri Dhuafa:</strong> Pembentukan dana abadi pesantren yang diinisiasi oleh alumni sukses untuk membiayai santri berprestasi dari kalangan kurang mampu.</li>
                        <li><strong>Sinergi Inkubasi Bisnis Santri:</strong> Membuka jaringan kemitraan kewirausahaan antara alumni dengan unit usaha koperasi pesantren.</li>
                        <li><strong>Program Mentoring Karier & Beasiswa Luar Negeri:</strong> Bimbingan berkala bagi santri kelas akhir MA yang ingin melanjutkan studi ke Timur Tengah maupun PTN favorit.</li>
                    </ul>

                    <div class="article-info-box mb-4">
                        <h5 class="fw-bold mb-2 text-forest"><i class="fas fa-info-circle me-2"></i> Rangkuman Peringatan Haul Akbar 2026</h5>
                        <ul class="list-unstyled mb-0 small text-muted">
                            <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i> <strong>Estimasi Kehadiran:</strong> Lebih dari 3.500 jamaah dan alumni dari 14 provinsi.</li>
                            <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i> <strong>Peluncuran Buku:</strong> Rilis perdana buku <em>"Mutiara Sanad & Jejak Langkah KH. Abdan Syakur"</em>.</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i> <strong>Penyaluran Santunan:</strong> Santunan kepada 150 anak yatim dan dhuafa di wilayah Magelang.</li>
                        </ul>
                    </div>

                    <p>
                        Peringatan Haul Akbar ditutup dengan doa bersama yang dipimpin oleh para kiai sepuh, memohon keberkahan, kedamaian bangsa, serta kelangsungan dakwah pendidikan Islam di Pondok Pesantren Darul Hikmah Kyai Abdan agar terus istiqomah melahirkan generasi yang sholeh dan bermanfaat bagi peradaban dunia.
                    </p>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1601287957788-b4b0ed183d37?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'Kegiatan Pesantren']],
                        [['name' => 'Haul Akbar'], ['name' => 'Kyai Abdan'], ['name' => 'Alumni'], ['name' => 'Pesantren']]
                    ],
                    'author' => [
                        ['name' => 'Panitia Haul Akbar']
                    ]
                ]
            ],

            'penerimaan-santri-baru-2026' => [
                'slug' => 'penerimaan-santri-baru-2026',
                'title' => [
                    'rendered' => 'Penerimaan Santri Baru (PPDB) TP 2026/2027 Resmi Dibuka: Kuota Terbatas untuk Seluruh Jenjang'
                ],
                'date' => '2026-09-26 10:00:00',
                'category' => 'PPDB & Akademik',
                'author' => 'Biro Humas & Admisi',
                'read_time' => '5 Menit Baca',
                'views' => '2.890x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['PPDB 2026', 'Pendaftaran Santri', 'Brosur', 'Beasiswa', 'PAUD-MI-MTs-MA'],
                'excerpt' => [
                    'rendered' => 'Pondok Pesantren Darul Hikmah Kyai Abdan resmi membuka pendaftaran santri baru untuk tahun ajaran 2026/2027. Program mencakup PAUD, MI, MTs, MA Progresif, dan Pesantren Salaf.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Pondok Pesantren Darul Hikmah Kyai Abdan secara resmi mengumumkan pembukaan Penerimaan Peserta Didik Baru (PPDB) dan Penerimaan Santri Baru untuk Tahun Pelajaran 2026/2027. Pendaftaran gelombang pertama dibuka untuk semua jenjang pendidikan terpadu dari usia dini hingga perguruan tinggi.
                    </p>

                    <p>
                        Dengan konsep pendidikan holistik yang memadukan keunggulan madrasah formal berstandar nasional dan kedalaman kajian kitab kuning kepesantrenan salaf, Darul Hikmah siap membimbing generasi muda muslim menjadi insan kamil yang beriman kokoh, bertutur kata santun, dan berprestasi unggul di bidang akademik maupun keagamaan.
                    </p>

                    <h2>Jenjang Pendidikan yang Dibuka</h2>
                    <p>
                        Pendaftaran tahun ajaran 2026/2027 mencakup 6 unit pendidikan resmi yang berada di bawah naungan yayasan:
                    </p>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-shapes me-2"></i> PAUD Qu ABC Elrahma</h6>
                                <p class="small text-muted mb-0">Pendidikan Anak Usia Dini (3-6 Tahun) dengan stimulasi motorik Islami dan tahfidz Juz 30.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-book-open me-2"></i> MI Al-Qur\'an (Madrasah Ibtidaiyah)</h6>
                                <p class="small text-muted mb-0">Akreditasi A, Kurikulum Merdeka Kemenag, Fullday School, target tahfidz juz 30 mutqin.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-microscope me-2"></i> MTs YASPI Pakis</h6>
                                <p class="small text-muted mb-0">Tingkat Menengah Pertama (SMP/MTs) dengan pilihan program Asrama (Boarding) atau Reguler.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-graduation-cap me-2"></i> MA Progresif Darul Hikmah</h6>
                                <p class="small text-muted mb-0">Tingkat Aliyah (SMA/MA) jurusan IPA, IPS, & Keagamaan dengan pembinaan olimpiade dan riset KIR.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-university me-2"></i> S1 FAI UNDARIS</h6>
                                <p class="small text-muted mb-0">Program Sarjana Pendidikan Agama Islam (S.Pd) dan Hukum Ekonomi Syariah (S.H).</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-user-graduate me-2"></i> S2 FAI UNDARIS</h6>
                                <p class="small text-muted mb-0">Program Magister Pascasarjana Magister Pendidikan Islam (M.Pd) kelas eksekutif & riset.</p>
                            </div>
                        </div>
                    </div>

                    <h2>Jalur Pendaftaran & Fasilitas Beasiswa</h2>
                    <p>
                        Panitia PPDB 2026 menyediakan beberapa skema jalur masuk yang fleksibel untuk calon santri:
                    </p>
                    <ul class="styled-article-list mb-4">
                        <li><strong>Jalur Reguler:</strong> Dibuka untuk umum dengan mengikuti tes seleksi baca Al-Qur\'an, tes potensi akademik, dan wawancara komitmen wali santri.</li>
                        <li><strong>Jalur Beasiswa Tahfidz:</strong> Bebas biaya uang gedung bagi calon santri yang memiliki hafalan minimal 3 Juz Al-Qur\'an mutqin (disertai sertifikat atau syahadah).</li>
                        <li><strong>Jalur Prestasi Akademik & Sains:</strong> Keringanan biaya SPP bagi peraih juara 1-3 OSN/KSM tingkat kabupaten atau provinsi.</li>
                        <li><strong>Jalur Peduli Umat (Yatim & Dhuafa):</strong> Alokasi kuota khusus beasiswa penuh hingga lulus bagi santri yatim berprestasi melalui seleksi verifikasi berkas faktual.</li>
                    </ul>

                    <div class="p-4 rounded-4 text-white mb-4 shadow-sm" style="background: linear-gradient(135deg, #087443 0%, #043820 100%);">
                        <h5 class="fw-bold mb-2 text-gold"><i class="fas fa-calendar-check me-2"></i> Jadwal Gelombang Pendaftaran PPDB 2026</h5>
                        <div class="row g-2 small mt-2">
                            <div class="col-sm-4">
                                <div class="p-2 bg-white bg-opacity-10 rounded-3">
                                    <strong>Gelombang 1:</strong><br>01 Okt 2025 - 31 Des 2025<br><em>(Diskon Uang Gedung 20%)</em>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-2 bg-white bg-opacity-10 rounded-3">
                                    <strong>Gelombang 2:</strong><br>01 Jan 2026 - 31 Mar 2026<br><em>(Jika kuota masih tersedia)</em>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-2 bg-white bg-opacity-10 rounded-3">
                                    <strong>Gelombang 3:</strong><br>01 Apr 2026 - 30 Jun 2026<br><em>(Seleksi Kuota Tambahan)</em>
                                </div>
                            </div>
                        </div>
                    </div>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'PPDB & Akademik']],
                        [['name' => 'PPDB 2026'], ['name' => 'Pendaftaran Santri'], ['name' => 'Beasiswa'], ['name' => 'Pesantren']]
                    ],
                    'author' => [
                        ['name' => 'Biro Humas & Admisi']
                    ]
                ]
            ],

            'santri-darul-hikmah-juara-mqk-provinsi' => [
                'slug' => 'santri-darul-hikmah-juara-mqk-provinsi',
                'title' => [
                    'rendered' => 'Santri Darul Hikmah Raih Juara 1 Musabaqah Qira\'atil Kutub (MQK) Tingkat Jawa Tengah'
                ],
                'date' => '2026-09-23 14:15:00',
                'category' => 'Prestasi Santri',
                'author' => 'Litbang & Redaksi Santri',
                'read_time' => '3 Menit Baca',
                'views' => '1.950x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1542814881-2292f7eaafc8?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['MQK 2026', 'Kitab Kuning', 'Juara 1', 'Fathul Qorib', 'Alfiyah'],
                'excerpt' => [
                    'rendered' => 'Prestasi membanggakan kembali diukir santri dalam ajang baca kitab kuning turats cabang Fathul Qorib dan Alfiyah Ibnu Malik, membuktikan keunggulan sanad keilmuan pesantren.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Kabar gembira dan membanggakan datang dari kafilah santri Pondok Pesantren Darul Hikmah Kyai Abdan. Dalam ajang bergengsi Musabaqah Qira\'atil Kutub (MQK) Tingkat Provinsi Jawa Tengah, delegasi santri berhasil menorehkan prestasi gemilang dengan menyabet Juara 1 untuk cabang Fiqih Wustha dan Juara 2 untuk cabang Nahwu Ulya.
                    </p>

                    <p>
                        Ajang tahunan ini diikuti oleh ratusan santri perwakilan dari pondok pesantren kenamaan se-Jawa Tengah. Peserta diuji tidak hanya dalam ketepatan membaca harakat (i\'rob) teks arab gundul, namun juga kedalaman memahami maksud ibarat kitab (murad), gramatika nahwu-shorof, serta kemampuan menjawab argumentasi fiqhiyyah kontekstual di hadapan para dewan hakim pakar turats.
                    </p>

                    <h2>Ketekunan Sorogan & Sanad Keilmuan Pesantren</h2>
                    <p>
                        Santri peraih medali emas, <strong>Muhammad Fatih Ar-Rabbani</strong>, santri kelas XI MA Progresif asal Magelang, berhasil memukau dewan juri saat mengkaji bab <em>Mu\'amalah wal Buyu\'</em> dalam Kitab Fathul Qorib Al-Mujib karangan Ibnu Qasim Al-Ghazi.
                    </p>

                    <blockquote class="blockquote my-4">
                        <p class="mb-2">"Alhamdulillah, kemenangan ini kami persembahkan untuk para kiai, masyaikh, dan orang tua kami. Kunci keberhasilan ini adalah ketekunan mengaji sorogan setiap bakda Maghrib dan bimbingan musyawarah lajnah bahtsul masa\'il di pondok."</p>
                        <footer class="blockquote-footer">Muhammad Fatih Ar-Rabbani, Juara 1 MQK Tingkat Jawa Tengah</footer>
                    </blockquote>

                    <h2>Apresiasi dari Pengasuh Pesantren</h2>
                    <p>
                        Pengasuh Pondok Pesantren Darul Hikmah menyampaikan rasa syukur dan apresiasi yang mendalam atas pencapaian ini. Keberhasilan ini membuktikan bahwa metode pembelajaran salaf dengan sistem sorogan dan bandongan tetap relevan dan memiliki standar mutu ilmiah yang tinggi.
                    </p>

                    <ul class="styled-article-list mb-4">
                        <li><strong>Juara 1 Cabang Fiqih Marhalah Wustha:</strong> Muhammad Fatih Ar-Rabbani (Kitab Fathul Qorib).</li>
                        <li><strong>Juara 2 Cabang Nahwu Marhalah Ulya:</strong> Ahmad Syauqi Rahmatullah (Kitab Alfiyah Ibnu Malik).</li>
                        <li><strong>Juara Harapan 1 Cabang Hadits Wustha:</strong> Siti Sarah Nurul Izzah (Kitab Riyadhus Shalihin).</li>
                    </ul>

                    <p>
                        Sebagai bentuk apresiasi, yayasan memberikan piagam penghargaan, dana pembinaan pendidikan, serta beasiswa penuh hingga lulus bagi para santri yang berprestasi mengharumkan nama pesantren di tingkat provinsi dan nasional.
                    </p>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1542814881-2292f7eaafc8?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'Prestasi Santri']],
                        [['name' => 'MQK 2026'], ['name' => 'Kitab Kuning'], ['name' => 'Juara 1'], ['name' => 'Pesantren']]
                    ],
                    'author' => [
                        ['name' => 'Litbang & Redaksi Santri']
                    ]
                ]
            ],

            'program-tahfidz-intensif-ramadhan' => [
                'slug' => 'program-tahfidz-intensif-ramadhan',
                'title' => [
                    'rendered' => 'Pesantren Kilat & Daurah Tahfidz Al-Qur\'an 30 Juz Bersanad Menyambut Bulan Suci'
                ],
                'date' => '2026-09-14 11:20:00',
                'category' => 'Diniyah & Tahfidz',
                'author' => 'Pengasuh Tahfidz',
                'read_time' => '4 Menit Baca',
                'views' => '1.120x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1510531704581-5b28709e5a9f?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['Daurah Tahfidz', 'Sanad Qur\'an', 'Mutqin', 'Ramadhan', 'Pesantren Kilat'],
                'excerpt' => [
                    'rendered' => 'Program akselerasi hafalan Qur\'an dengan metode mutqin dan bimbingan langsung para huffadz alumni Timur Tengah serta pengasuh pesantren.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Menyambut kemuliaan bulan suci Ramadhan, Lembaga Tahfidzul Qur\'an Pondok Pesantren Darul Hikmah Kyai Abdan kembali menyelenggarakan program unggulan tahunan: <em>Daurah Tahfidz Intensif 30 Juz Bersanad & Pesantren Kilat Ramadhan</em>.
                    </p>

                    <p>
                        Program ini dirancang khusus bagi para santri maupun pelajar umum yang bertekad menambah hafalan secara signifikan (ziyadah) atau memantapkan hafalan yang telah dimiliki (takrir/mutqin) dengan bimbingan langsung para masyaikh penghafal Al-Qur\'an 30 juz bersanad muttasil hingga Rasulullah SAW.
                    </p>

                    <h2>Tiga Pilihan Klaster Program</h2>
                    <p>
                        Untuk mengakomodasi tingkat kemampuan peserta yang beragam, panitia membuka 3 tingkatan daurah:
                    </p>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-seedling me-2"></i> Tingkat Pemula</h6>
                                <p class="small text-muted mb-0">Fokus pada tahsin makharijul huruf, tajwid dasar Jazariyah, dan target tuntas Juz 30 secara mutqin.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-book-reader me-2"></i> Tingkat Menengah</h6>
                                <p class="small text-muted mb-0">Target ziyadah 3 hingga 5 juz baru dengan metode talaqqi dan muraja\'ah terstruktur setiap waktu shalat.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <h6 class="fw-bold text-forest mb-1"><i class="fas fa-crown me-2"></i> Tingkat Lanjutan (Sanad)</h6>
                                <p class="small text-muted mb-0">Ujian tasmi\' akbar sekali duduk 5-10 juz untuk pengambilan sanad qira\'ah Imam Ashim riwayat Hafs.</p>
                            </div>
                        </div>
                    </div>

                    <h2>Fasilitas Karantina Santri</h2>
                    <ul class="styled-article-list mb-4">
                        <li><strong>Rasio Pembimbing Terjaga:</strong> Satu musyrif / musyrifah bersanad mendampingi maksimal 8 peserta.</li>
                        <li><strong>Asrama Karantina Nyaman:</strong> Dilengkapi penyejuk udara (AC), kasur berkualitas, dan ruang musyafahah yang kondusif.</li>
                        <li><strong>Menu Nutrisi Seimbang:</strong> Konsumsi sahur dan buka puasa dengan gizi seimbang untuk menjaga kebugaran fisik santri selama berpuasa.</li>
                        <li><strong>Sertifikat & Syahadah Resmi:</strong> Diberikan kepada seluruh peserta yang lulus ujian tahsin dan evaluasi hafalan akhir program.</li>
                    </ul>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1510531704581-5b28709e5a9f?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'Diniyah & Tahfidz']],
                        [['name' => 'Tahfidz'], ['name' => 'Ramadhan'], ['name' => 'Sanad'], ['name' => 'Al-Qur\'an']]
                    ],
                    'author' => [
                        ['name' => 'Pengasuh Tahfidz']
                    ]
                ]
            ],

            'laboratorium-sains-digital-ma' => [
                'slug' => 'laboratorium-sains-digital-ma',
                'title' => [
                    'rendered' => 'Peresmian Fasilitas Laboratorium Komputer AI & Sains Terpadu MA Progresif Darul Hikmah'
                ],
                'date' => '2026-09-08 13:00:00',
                'category' => 'Pendidikan Formal',
                'author' => 'Biro Sarpras & IT',
                'read_time' => '4 Menit Baca',
                'views' => '980x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['Laboratorium Komputer', 'AI & Robotika', 'MA Progresif', 'Sains Digital', 'Teknologi'],
                'excerpt' => [
                    'rendered' => 'Menjawab tantangan revolusi teknologi, madrasah mengintegrasikan penguasaan sains digital modern tanpa meninggalkan akar tradisi kitab kuning.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Pondok Pesantren Darul Hikmah Kyai Abdan meresmikan gedung Laboratorium Komputer Artificial Intelligence (AI) & Sains Terpadu di unit Madrasah Aliyah (MA) Progresif. Langkah ini menjadi bukti nyata komitmen pesantren dalam mengawinkan keluhuran tradisi turats Islam klasik dengan penguasaan kecakapan teknologi abad 21.
                    </p>

                    <p>
                        Laboratorium baru ini dilengkapi dengan 40 unit PC workstation berkecepatan tinggi, perangkat mikrokontroler robotika IoT (Internet of Things), 3D printer untuk rekayasa rancang bangun santri, serta papan interaktif pintar (interactive smartboard) yang terhubung ke jaringan internet fiber optik pesantren.
                    </p>

                    <h2>Integrasi Coding & Dakwah Digital</h2>
                    <p>
                        Melalui fasilitas modern ini, santri MA Progresif mendapatkan kurikulum ekstrakurikuler unggulan berupa:
                    </p>

                    <ul class="styled-article-list mb-4">
                        <li><strong>Dasar Pemrograman Python & Logika Algoritma:</strong> Membekali santri dengan cara berpikir komputasional (computational thinking) dan analisis data.</li>
                        <li><strong>Desain Grafis & Multimedia Dakwah:</strong> Pelatihan produksi video, animasi dakwah Islami, dan infografis keagamaan yang santun dan edukatif.</li>
                        <li><strong>Karya Ilmiah Remaja (KIR) Berbasis Sains:</strong> Pembinaan riset biologi, kimia terapan, dan otomasi robotika untuk persiapan Olimpiade Sains Nasional (OSN).</li>
                    </ul>

                    <blockquote class="blockquote my-4">
                        <p class="mb-2">"Santri masa depan harus mampu menjadi subjek peradaban. Di satu sisi tangannya kokoh memegang kitab kuning Fathul Mu\'in dan Alfiyah, namun di sisi lain jari-jemarinya piawai menulis baris kode pemrograman untuk kemaslahatan dakwah Islam rahmatan lil \'alamin."</p>
                        <footer class="blockquote-footer">Kepala MA Progresif Darul Hikmah</footer>
                    </blockquote>

                    <p>
                        Diharapkan dengan adanya laboratorium ini, lulusan MA Progresif Darul Hikmah semakin percaya diri bersaing menembus program studi sains dan teknologi di perguruan tinggi negeri favorit maupun universitas kelas dunia.
                    </p>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'Pendidikan Formal']],
                        [['name' => 'Laboratorium'], ['name' => 'MA Progresif'], ['name' => 'AI'], ['name' => 'Teknologi']]
                    ],
                    'author' => [
                        ['name' => 'Biro Sarpras & IT']
                    ]
                ]
            ],

            'wisuda-santri-paud-qu-abc-elrahma' => [
                'slug' => 'wisuda-santri-paud-qu-abc-elrahma',
                'title' => [
                    'rendered' => 'Wisuda Hafidz Cilik & Imtihan Terbuka PAUD Qur\'an ABC Elrahma Angkatan Ke-VIII'
                ],
                'date' => '2026-09-03 08:30:00',
                'category' => 'Pendidikan Formal',
                'author' => 'Kepala PAUD ABC Elrahma',
                'read_time' => '3 Menit Baca',
                'views' => '1.340x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['Wisuda Cilik', 'Hafidz Cilik', 'PAUD Qur\'an', 'Metode Ummi', 'Adab Anak'],
                'excerpt' => [
                    'rendered' => 'Momen mengharukan puluhan santri usia dini mendemonstrasikan hafalan juz 30 di hadapan para wali murid dengan tartil dan tajwid yang fasih.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Suasana haru dan rasa bangga meliputi Aula Utama Yayasan Pondok Pesantren Darul Hikmah Kyai Abdan saat prosesi Wisuda Santri Cilik dan Imtihan Terbuka PAUD Qur\'an ABC Elrahma Angkatan Ke-VIII berlangsung secara meriah.
                    </p>

                    <p>
                        Sebanyak 42 santri cilik berusia 4 hingga 6 tahun dinyatakan lulus setelah berhasil menyelesaikan seluruh target pembelajaran membaca Al-Qur\'an dengan metode Ummi, menghafal surat-surat dalam Juz 30, hafalan hadits pilihan adab harian, serta doa-doa ma\'tsur sehari-hari.
                    </p>

                    <h2>Uji Publik Sambung Ayat Secara Spontan</h2>
                    <p>
                        Acara wisuda diawali dengan sesi <em>Imtihan Terbuka</em> (uji publik), di mana para orang tua santri dan tamu undangan dipersilakan menguji hafalan para wisudawan secara acak dengan membacakan satu potong ayat, lalu santri melanjutkan ayat berikutnya secara tartil dan serempak.
                    </p>

                    <p>
                        Ketepatan makharijul huruf, kelancaran nada ghorib, serta kepatuhan tajwid yang ditunjukkan anak-anak usia dini tersebut mendapat apresiasi riuh tepuk tangan dan decak kagum dari segenap hadirin.
                    </p>

                    <h2>Prosesi Mahkota Kemuliaan</h2>
                    <p>
                        Momen paling menyentuh hati terjadi saat prosesi penyematan mahkota simbolis. Para santri cilik berjalan menghampiri ayah dan ibu mereka masing-masing, menyematkan replika mahkota sambil melantunkan nasyid syahdu ungkapan terima kasih.
                    </p>

                    <blockquote class="blockquote my-4">
                        <p class="mb-2">"Pendidikan Al-Qur\'an sejak usia dini bukan semata melatih hafalan kata, melainkan menanamkan benih cinta kepada firman Allah di dalam kalbu mereka sejak langkah pertama kehidupannya."</p>
                        <footer class="blockquote-footer">Kepala PAUD Qur\'an ABC Elrahma</footer>
                    </blockquote>

                    <p>
                        Pihak yayasan menegaskan bahwa seluruh wisudawan PAUD diberikan prioritas kemudahan masuk untuk melanjutkan ke jenjang Madrasah Ibtidaiyah (MI Al-Qur\'an Darul Hikmah) tanpa dipungut biaya pendaftaran ulang.
                    </p>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'Pendidikan Formal']],
                        [['name' => 'Wisuda Cilik'], ['name' => 'PAUD'], ['name' => 'Hafidz'], ['name' => 'Metode Ummi']]
                    ],
                    'author' => [
                        ['name' => 'Kepala PAUD ABC Elrahma']
                    ]
                ]
            ],

            'santri-mengabdi-merbabu-2026' => [
                'slug' => 'santri-mengabdi-merbabu-2026',
                'title' => [
                    'rendered' => 'Pelepasan Kafilah Da\'i Santri Mengabdi ke Pelosok Lereng Gunung Merbabu'
                ],
                'date' => '2026-08-25 09:00:00',
                'category' => 'Khidmah Santri',
                'author' => 'Biro Pengabdian Masyarakat',
                'read_time' => '4 Menit Baca',
                'views' => '870x Dibaca',
                'img' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&q=80&w=1200',
                'tags' => ['Santri Mengabdi', 'Dakwah Pelosok', 'Merbabu', 'Bakti Sosial', 'TPA'],
                'excerpt' => [
                    'rendered' => 'Sebanyak 45 santri senior diberangkatkan untuk melaksanakan program pengabdian masyarakat, mengajar ngaji dan pembinaan keagamaan masyarakat pedesaan.'
                ],
                'content' => [
                    'rendered' => '<p class="lead fw-semibold text-dark mb-4">
                        Pondok Pesantren Darul Hikmah Kyai Abdan kembali memberangkatkan kafilah program "Santri Mengabdi 2026". Sebanyak 45 santri senior dan mahasiswa tingkat akhir Fakultas Agama Islam diterjunkan ke 9 dusun terpencil di kawasan lereng Gunung Merbabu untuk berkhidmah kepada masyarakat selama tiga pekan.
                    </p>

                    <p>
                        Program ini merupakan ikhtiar nyata pesantren dalam menempa mentalitas kepemimpinan santri sekaligus mengamalkan ilmu pengetahuan agama yang telah dipelajari di bangku madrasah secara aplikatif di tengah masyarakat pedesaan.
                    </p>

                    <h2>Fokus Khidmah di Wilayah Binaan</h2>
                    <ul class="styled-article-list mb-4">
                        <li><strong>Revitalisasi Pengajian TPA / TPQ:</strong> Mengajar membaca Al-Qur\'an anak-anak dusun dengan metode yang menyenangkan dan pemberian buku iqro gratis.</li>
                        <li><strong>Pelatihan Fardhu Kifayah Jenazah:</strong> Memberikan bimbingan tata cara memandikan, mengafani, dan menshalatkan jenazah secara praktis bagi remaja masjid dan warga.</li>
                        <li><strong>Penyuluhan Kebersihan & Lingkungan Hidup:</strong> Gotong royong membersihkan saluran air dan pelataran musholla dusun bersama perangkat desa.</li>
                        <li><strong>Kajian Majelis Ta\'lim Ibu-Ibu:</strong> Membuka ruang tanya jawab seputar fiqih bersuci (thaharah), shalat, dan adab keluarga sakinah.</li>
                    </ul>

                    <blockquote class="blockquote my-4">
                        <p class="mb-2">"Santri sejati adalah santri yang ilmunya menghidupkan hati masyarakat. Jadilah lentera penyejuk di tengah umat, bertuturlah dengan lembut, dan muliakan masyarakat di manapun kalian menginjakkan kaki."</p>
                        <footer class="blockquote-footer">Amanat Pengasuh saat Upacara Pelepasan Santri Mengabdi</footer>
                    </blockquote>

                    <p>
                        Masyarakat setempat menyambut kehadiran para santri dengan hangat dan antusias, penuh harapan bahwa program tahunan ini dapat terus berkesinambungan mengokohkan ukhuwah islamiyah dan semangat thalabul \'ilmi di pelosok pedesaan.
                    </p>'
                ],
                '_embedded' => [
                    'wp:featuredmedia' => [
                        ['source_url' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&q=80&w=1200']
                    ],
                    'wp:term' => [
                        [['name' => 'Khidmah Santri']],
                        [['name' => 'Pengabdian'], ['name' => 'Merbabu'], ['name' => 'Bakti Sosial'], ['name' => 'Dakwah']]
                    ],
                    'author' => [
                        ['name' => 'Biro Pengabdian Masyarakat']
                    ]
                ]
            ],
        ];
    }
}


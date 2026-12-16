<?php

namespace backend\components;

use Yii;
use yii\base\ActionFilter;
use common\models\saas\SaasTenant;
use common\models\saas\SaasPlan;

/**
 * TenantAccessGuard - Perlindungan Total Multi-Tenant SaaS & Penyesuaian Fitur Berdasarkan Paket
 *
 * Bertanggung jawab atas:
 * 1. Pencegahan Kebocoran Role & Sesi Antar Pelanggan:
 *    Memastikan identitas login di sesi HTTP terikat mati ke kode tenant aktif.
 *    Jika pengguna berpindah tenant (misal via param ?tenant=, subdomain, atau cookie lintas tenant),
 *    sesi asing langsung dicabut (logout paksa) agar role & data pelanggan lain tidak bocor.
 * 2. Penegakan Entitlement Paket Langganan:
 *    Memeriksa setiap controller & action terhadap hak akses paket tenant aktif
 *    (seperti kuota, kategori 'sekolah' vs 'pesantren' vs 'yayasan', dan daftar fitur).
 * 3. Pemblokiran Tenant Suspended / Terminated.
 */
class TenantAccessGuard extends ActionFilter
{
    /**
     * Pemetaan Controller ke Hak Akses Modul Paket SaaS
     * Format: controller_id => ['feature' => key_fitur, 'name' => nama_tampil, 'category' => sekolah|pesantren|null]
     */
    protected static $featureMap = [
        // Modul Pesantren & Asrama
        'kamar' => [
            'feature' => 'asrama',
            'name' => 'Manajemen Kamar & Komplek Asrama',
            'category' => 'pesantren',
        ],
        'santri-pulang' => [
            'feature' => 'santri_pulang',
            'name' => 'Perizinan Santri Pulang & Pos Kamtib',
            'category' => 'pesantren',
        ],
        'penjengukan-santri' => [
            'feature' => 'penjengukan_santri',
            'name' => 'Buku Tamu Sambangan & Scanner Wali',
            'category' => 'pesantren',
        ],
        'pelanggaran-santri' => [
            'feature' => 'kamtib_takzir',
            'name' => 'Pelanggaran Santri & Takzir Kedisiplinan',
            'category' => 'pesantren',
        ],
        'santri-haid' => [
            'feature' => 'santri_udzur',
            'name' => 'Pencatatan Udzur Syar\'i / Haid Putri',
            'category' => 'pesantren',
        ],
        'santri-sakit' => [
            'feature' => 'santri_udzur',
            'name' => 'Pencatatan Santri Sakit Asrama',
            'category' => 'pesantren',
        ],
        'periode-libur' => [
            'feature' => 'absensi_pondok',
            'name' => 'Presensi Liburan Santri',
            'category' => 'pesantren',
        ],
        'dapur' => [
            'feature' => 'dapur',
            'name' => 'Manajemen Dapur & Jatah Makan Santri',
            'category' => 'pesantren',
        ],
        'tingkatan-quran' => [
            'feature' => 'absensi_pondok',
            'name' => 'Master Tingkatan Al-Qur\'an',
            'category' => 'pesantren',
        ],

        // Modul E-Money & Kantin
        'kantin' => [
            'feature' => 'kantin',
            'name' => 'Manajemen Kantin Cashless',
            'category' => 'pesantren',
        ],
        'riwayat-uang-saku' => [
            'feature' => 'kantin',
            'name' => 'E-Money Kantin & Mesin Kasir',
            'category' => 'pesantren',
        ],
        'bank-mini' => [
            'feature' => 'bank_mini',
            'name' => 'Bank Mini Santri (Tarik Tunai)',
            'category' => 'pesantren',
        ],

        // Modul Sekolah & Akademik Formal
        'modul-ajar' => [
            'feature' => 'akademik',
            'name' => 'Modul Ajar Guru & Perangkat KBM',
            'category' => 'sekolah',
        ],
        'soal-ujian' => [
            'feature' => 'ujian_cbt',
            'name' => 'Bank Soal & Monitoring Ujian CBT',
            'category' => 'sekolah',
        ],
        'rapor' => [
            'feature' => 'rapor',
            'name' => 'Manajemen Rapor Formal',
            'category' => 'sekolah',
        ],

        // Modul Keuangan & Infrastruktur
        'penggajian' => [
            'feature' => 'penggajian',
            'name' => 'Slip Gaji & Payroll Staf',
            'category' => null,
        ],
        'pendaftaran-ppdb' => [
            'feature' => 'ppdb',
            'name' => 'PPDB Online Siswa & Santri Baru',
            'category' => null,
        ],
        'lokasi-absen' => [
            'feature' => 'absensi_gps',
            'name' => 'Titik Lokasi Presensi GPS Guru',
            'category' => null,
        ],
        'ai-assistant' => [
            'feature' => 'ai_assistant',
            'name' => 'Asisten Cerdas AI Gemini Flash',
            'category' => null,
        ],
    ];

    public function beforeAction($action)
    {
        $controllerId = $action->controller->id;
        $actionId = $action->id;

        // 1. Lewatkan Controller Khusus Platform SaaS (saas, saas-auth, dll)
        if (in_array($controllerId, ['saas', 'saas-auth'])) {
            return parent::beforeAction($action);
        }

        // 2. Dapatkan Tenant Aktif
        $activeTenant = null;
        if (Yii::$app->has('tenantManager')) {
            $activeTenant = Yii::$app->tenantManager->getActiveTenant();
        }

        if (!$activeTenant) {
            if ($controllerId === 'site' && $actionId === 'error') {
                return parent::beforeAction($action);
            }
            throw new \yii\web\NotFoundHttpException('Instansi / tenant tidak ditemukan atau host tidak valid.');
        }

        // 3. PERIKSA STATUS TENANT (SUSPENDED / TERMINATED)
        if ($activeTenant->status === SaasTenant::STATUS_SUSPENDED) {
            if (!Yii::$app->user->isGuest) {
                Yii::$app->user->logout(false);
            }
            if ($controllerId !== 'site' || $actionId !== 'login') {
                Yii::$app->session->setFlash('danger', "Akses Ditangguhkan: Akun instansi '{$activeTenant->name}' sedang disuspensi sementara. Silakan hubungi admin SaaS untuk aktivasi kembali.");
                Yii::$app->response->redirect(['/site/login']);
                if (!headers_sent()) {
                    Yii::$app->response->send();
                }
                return false;
            }
        } elseif ($activeTenant->status === SaasTenant::STATUS_TERMINATED) {
            if (!Yii::$app->user->isGuest) {
                Yii::$app->user->logout(false);
            }
            throw new \yii\web\ForbiddenHttpException("Instansi ini telah dinonaktifkan permanen.");
        }

        // 4. KUNCI KEAMANAN MUTLAK: ISOLASI ROLE & SESI ANTAR PELANGGAN
        // Mencegah kebocoran akun/role jika user berganti tenant atau cookie tertinggal
        if (!Yii::$app->user->isGuest) {
            $hasAuthTenant = Yii::$app->session->has('__auth_tenant_code');
            $authTenantCode = $hasAuthTenant ? Yii::$app->session->get('__auth_tenant_code') : null;
            $isAuthRoute = ($controllerId === 'site' && in_array($actionId, ['login', 'logout', 'error'], true));

            // Jika sesi login berasal dari tenant yang BERBEDA
            if (!empty($authTenantCode) && $authTenantCode !== $activeTenant->code) {
                Yii::warning("Mencegah kebocoran role: Sesi login tenant [{$authTenantCode}] mencoba mengakses tenant [{$activeTenant->code}]. Logout paksa.", __METHOD__);

                Yii::$app->user->logout(false);
                Yii::$app->session->remove('__auth_tenant_code');
                Yii::$app->session->remove('__auth_tenant_id');

                Yii::$app->session->setFlash('warning', "Keamanan Multi-Tenant: Sesi login Anda sebelumnya terdaftar di instansi lain ('{$authTenantCode}'). Demi menjaga kerahasiaan data dan hak akses, Anda telah dikeluarkan otomatis. Silakan masuk dengan akun instansi {$activeTenant->name}.");
                Yii::$app->response->redirect(['/site/login']);
                if (!headers_sent()) {
                    Yii::$app->response->send();
                }
                return false;
            }

            // Restorasi aman untuk "Remember Me" (enableAutoLogin) saat sesi PHP baru / rotasi:
            // Verifikasi bahwa identitas berasal dari cookie auto-login yang valid & auth_key cocok di DB tenant aktif.
            if ((!$hasAuthTenant || empty($authTenantCode)) && !$isAuthRoute) {
                $restoredViaCookie = false;
                $identity = Yii::$app->user->identity;
                if ($identity && Yii::$app->user->enableAutoLogin && Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request) {
                    $cookieName = Yii::$app->user->identityCookie['name'] ?? '_identity';
                    $cookieValue = Yii::$app->request->cookies->getValue($cookieName);
                    if (is_string($cookieValue) && $cookieValue !== '') {
                        $cookieData = json_decode($cookieValue, true);
                        if (is_array($cookieData) && count($cookieData) === 3) {
                            [$cookieId, $cookieAuthKey] = $cookieData;
                            $dbUser = \common\models\User::findOne([
                                'id' => $identity->getId(),
                                'status' => \common\models\User::STATUS_ACTIVE,
                            ]);
                            if (
                                $dbUser !== null
                                && (string)$dbUser->getId() === (string)$cookieId
                                && is_string($cookieAuthKey)
                                && $dbUser->validateAuthKey($cookieAuthKey)
                            ) {
                                Yii::$app->session->set('__auth_tenant_code', $activeTenant->code);
                                Yii::$app->session->set('__auth_tenant_id', $activeTenant->id);
                                $restoredViaCookie = true;
                            }
                        }
                    }
                }

                // Fail-closed: Jika bukan restorasi cookie yang terverifikasi di DB tenant aktif, paksa logout
                if (!$restoredViaCookie) {
                    Yii::warning("Sesi login tanpa binding tenant terdeteksi pada tenant [{$activeTenant->code}]. Logout paksa.", __METHOD__);

                    Yii::$app->user->logout(false);
                    Yii::$app->session->remove('__auth_tenant_code');
                    Yii::$app->session->remove('__auth_tenant_id');

                    Yii::$app->session->setFlash('warning', "Sesi login Anda perlu diverifikasi ulang untuk instansi {$activeTenant->name}. Silakan masuk kembali.");
                    Yii::$app->response->redirect(['/site/login']);
                    if (!headers_sent()) {
                        Yii::$app->response->send();
                    }
                    return false;
                }
            }
        }

        // 5. PENEGAKAN ENTITLEMENT PAKET LANGGANAN (FEATURE GATING)
        // Aksi login, logout, dan error selalu diizinkan
        if ($controllerId === 'site' && in_array($actionId, ['login', 'logout', 'error'])) {
            return parent::beforeAction($action);
        }

        if (isset(self::$featureMap[$controllerId])) {
            $rule = self::$featureMap[$controllerId];
            $featureKey = $rule['feature'];
            $featureName = $rule['name'];
            $requiredCategory = $rule['category'];

            $plan = $activeTenant->plan;
            $planName = $plan ? $plan->name : 'Paket Standar';
            $planCategory = $plan ? ($plan->category ?? 'yayasan') : 'yayasan';

            // A. Periksa Kesesuaian Kategori Layanan (Sekolah vs Pesantren)
            if ($requiredCategory === 'pesantren' && $planCategory === SaasPlan::CATEGORY_SEKOLAH) {
                Yii::$app->session->setFlash('danger', "Akses Dibatasi Paket: Fitur '{$featureName}' merupakan fitur kepesantrenan/asrama dan tidak tersedia pada paket langganan Anda ({$planName} - Khusus Sekolah). Silakan upgrade ke paket Yayasan Terpadu untuk membuka fitur ini.");
                Yii::$app->response->redirect(['/site/index']);
                if (!headers_sent()) {
                    Yii::$app->response->send();
                }
                return false;
            }

            if ($requiredCategory === 'sekolah' && $planCategory === SaasPlan::CATEGORY_PESANTREN) {
                Yii::$app->session->setFlash('danger', "Akses Dibatasi Paket: Fitur '{$featureName}' merupakan fitur kurikulum/akademik formal dan tidak tersedia pada paket langganan Anda ({$planName} - Khusus Pesantren). Silakan upgrade ke paket Yayasan Terpadu untuk membuka fitur ini.");
                Yii::$app->response->redirect(['/site/index']);
                if (!headers_sent()) {
                    Yii::$app->response->send();
                }
                return false;
            }

            // B. Periksa Apakah Fitur Terdaftar dalam Entitlement Paket
            if (!$activeTenant->hasFeature($featureKey)) {
                Yii::$app->session->setFlash('danger', "Fitur Terkunci: Modul '{$featureName}' belum termasuk dalam paket langganan Anda saat ini ({$planName}). Hubungi pengelola platform untuk meningkatkan paket.");
                Yii::$app->response->redirect(['/site/index']);
                if (!headers_sent()) {
                    Yii::$app->response->send();
                }
                return false;
            }
        }

        return parent::beforeAction($action);
    }
}

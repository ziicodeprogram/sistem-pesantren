<?php

namespace backend\controllers;
use Yii;
use common\components\SecurityHelper;
use common\models\Tagihan;
use common\models\TagihanSearch;
use common\models\Santri;
use common\models\RiwayatUangSaku;
use common\models\User;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * TagihanController implements the CRUD actions for Tagihan model.
 */
class TagihanController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => \yii\filters\AccessControl::class,
                    'rules' => [
                        // 🌟 JALUR VIP: Bisa diakses oleh Wali Santri / Siswa yang Login (validasi kepemilikan ketat per-aksi)
                        [
                            'actions' => ['index', 'portal-wali', 'bayar', 'cek-status', 'checkout', 'cetak-struk', 'verifikasi-struk', 'request-topup', 'topup-langsung', 'set-limit-uang-saku', 'batalkan-topup'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        // 🌟 JALUR KETAT: Khusus Manajemen (Superadmin, Admin Unit, Bendahara)
                        [
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $user = Yii::$app->user->identity;
                                return $this->isManagementUser($user);
                            }
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'delete-massal' => ['POST'],
                        'batalkan-topup' => ['POST'],
                        'request-topup' => ['POST'],
                        'topup-langsung' => ['POST'],
                        'set-limit-uang-saku' => ['POST'],
                        'bayar-kasir' => ['POST'],
                        'bayar' => ['POST'],
                        'checkout' => ['POST'],
                        'cek-status' => ['POST'],
                    ],
                ],
            ]
        );
    }

    private function isManagementUser($user): bool
    {
        return ($user instanceof User) && ($user->isSuperAdmin() || $user->isUnitAdmin() || $user->isBendahara());
    }

    private function isPusatFinanceUser($user): bool
    {
        return ($user instanceof User) && $user->isPusatFinance();
    }

    /**
     * Konfigurasi Midtrans dengan verifikasi TLS aktif (SEC-27).
     */
    private function configureMidtrans(): void
    {
        \Midtrans\Config::$serverKey = (string)(Yii::$app->params['midtrans_server_key'] ?? '');
        \Midtrans\Config::$isProduction = (bool)(Yii::$app->params['midtrans_is_production'] ?? false);
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;
        \Midtrans\Config::$curlOptions = [
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [],
        ];
        $caBundle = SecurityHelper::getCaBundlePath();
        if ($caBundle !== null) {
            \Midtrans\Config::$curlOptions[CURLOPT_CAINFO] = $caBundle;
        }
    }

    /**
     * Memastikan santri masuk dalam scope unit petugas (untuk admin/bendahara unit).
     */
    private function assertSantriUnitScope(Santri $santri, ?string $jenisTagihan = null): void
    {
        $user = Yii::$app->user->identity;
        if ($this->isPusatFinanceUser($user)) {
            return;
        }
        $unitId = ($user instanceof User) ? $user->getMappedUnitId() : -1;
        if ($unitId === null) {
            return;
        }
        if ($unitId <= 0) {
            throw new ForbiddenHttpException('Akses ditolak: Unit Anda tidak memiliki hak akses data ini.');
        }
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        if ((int)$unitId === $pesantrenUnitId) {
            if ($jenisTagihan !== null) {
                $jenis = strtolower($jenisTagihan);
                if (strpos($jenis, 'pondok') !== false || strpos($jenis, 'madin') !== false || strpos($jenis, 'pesantren') !== false || Tagihan::isTopUpJenis($jenisTagihan)) {
                    return;
                }
            }
            if ((int)$santri->unit_id === $unitId || $santri->getIsMukim()) {
                return;
            }
            throw new ForbiddenHttpException('Akses ditolak: Santri ini bukan santri unit Pesantren/Madin.');
        }
        if ((int)$santri->unit_id !== (int)$unitId) {
            throw new ForbiddenHttpException('Akses ditolak: Santri ini bukan milik unit Anda.');
        }
    }

    /**
     * Verifikasi kepemilikan / hak akses tagihan secara ketat (SEC-13 & SEC-21).
     */
    private function assertTagihanAccess(Tagihan $tagihan, bool $allowWaliOwner = false): void
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User)) {
            throw new ForbiddenHttpException('Akses ditolak.');
        }
        if ($this->isPusatFinanceUser($user)) {
            return;
        }
        if ($this->isManagementUser($user)) {
            if ($tagihan->santri) {
                $this->assertSantriUnitScope($tagihan->santri, $tagihan->jenis_tagihan);
                return;
            }
            throw new ForbiddenHttpException('Akses ditolak: Data santri pada tagihan tidak valid.');
        }
        if ($allowWaliOwner) {
            $ownedSantri = Santri::findByUser($user);
            if ($ownedSantri && (int)$tagihan->santri_id === (int)$ownedSantri->id) {
                return;
            }
            if ($tagihan->santri && $this->isSantriOwnedByWali($tagihan->santri, $user)) {
                return;
            }
            throw new ForbiddenHttpException('Akses ditolak: Anda tidak berhak mengakses tagihan santri lain.');
        }
        throw new ForbiddenHttpException('Akses ditolak.');
    }

    /**
     * Cek apakah model Santri benar-benar milik akun wali/santri yang sedang login (BUG-11 & SEC-13).
     * Wajib cocok secara ketat berdasarkan user_id (tanpa fallback nis/no_telepon_wali).
     */
    private function isSantriOwnedByWali(Santri $santri, User $user): bool
    {
        return $santri->hasAttribute('user_id')
            && !empty($santri->user_id)
            && (int)$santri->user_id === (int)$user->id;
    }

    /**
     * Resolusi Santri yang sah diakses oleh aktor saat ini (menghapus fallback IDOR).
     */
    private function resolveAuthorizedSantri($requestedId = null, bool $allowAdminDefaultPreview = false): ?Santri
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User)) {
            return null;
        }

        if ($this->isPusatFinanceUser($user)) {
            $santri = !empty($requestedId) ? Santri::findOne((int)$requestedId) : null;
            if (!$santri && $allowAdminDefaultPreview) {
                $santri = Santri::find()->where(['status_aktif' => 1])->one();
            }
            return $santri;
        }

        if ($this->isManagementUser($user)) {
            $unitId = $user->getMappedUnitId();
            if (!empty($requestedId)) {
                $candidate = Santri::findOne((int)$requestedId);
                if ($candidate) {
                    $this->assertSantriUnitScope($candidate);
                    return $candidate;
                }
                return null;
            }
            if ($allowAdminDefaultPreview && $unitId > 0) {
                return Santri::find()->where(['status_aktif' => 1, 'unit_id' => $unitId])->one();
            }
            return null;
        }

        // Wali / Santri: HANYA boleh mengakses santri miliknya sendiri (SEC-13)
        $waliChild = Santri::findByUser($user);
        if (!empty($requestedId)) {
            $candidate = Santri::findOne((int)$requestedId);
            if ($waliChild && (int)$waliChild->id === (int)$requestedId) {
                return $waliChild;
            }
            if ($candidate && $this->isSantriOwnedByWali($candidate, $user)) {
                return $candidate;
            }
            throw new ForbiddenHttpException('Akses ditolak: Anda tidak berhak mengakses data santri lain.');
        }

        return $waliChild;
    }

    /**
     * Lists all Tagihan models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        if (!$this->isManagementUser($user)) {
            return $this->redirect(['portal-wali']);
        }
        $searchModel = new TagihanSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Tagihan model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Tagihan model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Tagihan();

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Lock initial invoice status so form POST cannot forge 'Lunas'
            $model->status_tagihan = Tagihan::STATUS_TAGIHAN_BELUM_BAYAR;
            $santri = Santri::findOne((int)$model->santri_id);
            if (!$santri) {
                $model->addError('santri_id', 'Santri tidak ditemukan.');
            } else {
                $this->assertSantriUnitScope($santri, $model->jenis_tagihan);
                if ((float)$model->nominal <= 0) {
                    $model->addError('nominal', 'Nominal tagihan harus lebih besar dari Rp 0.');
                } elseif ($model->save()) {
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Tagihan model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $origSantriId = (int)$model->santri_id;
        $origStatus = (string)$model->status_tagihan;
        $oldValues = [
            'santri_id' => $origSantriId,
            'jenis_tagihan' => $model->jenis_tagihan,
            'nominal' => (float)$model->nominal,
            'jatuh_tempo' => $model->jatuh_tempo,
            'status_tagihan' => $origStatus,
            'keterangan' => $model->keterangan,
        ];
        $totalTerbayar = (float)$model->getTotalTerbayar();
        $hasPayments = ($totalTerbayar > 0 || $origStatus === Tagihan::STATUS_TAGIHAN_LUNAS || $origStatus === Tagihan::STATUS_TAGIHAN_CICILAN);

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Lock invoice status so form POST cannot mark unpaid invoices 'Lunas' directly
            $model->status_tagihan = $origStatus;

            if ((int)$model->santri_id !== $origSantriId) {
                if ($hasPayments) {
                    $model->santri_id = $origSantriId;
                    $model->addError('santri_id', 'Santri tidak dapat diubah karena tagihan sudah memiliki pembayaran.');
                    return $this->render('update', ['model' => $model]);
                }
                $targetSantri = Santri::findOne((int)$model->santri_id);
                if (!$targetSantri) {
                    $model->addError('santri_id', 'Santri tidak ditemukan.');
                    return $this->render('update', ['model' => $model]);
                }
                $this->assertSantriUnitScope($targetSantri, $model->jenis_tagihan);
            }

            if ((float)$model->nominal <= 0) {
                $model->addError('nominal', 'Nominal tagihan harus lebih besar dari Rp 0.');
            } elseif ($totalTerbayar > 0 && (float)$model->nominal < $totalTerbayar) {
                $model->addError('nominal', 'Nominal tagihan tidak boleh kurang dari total yang sudah dibayar (Rp ' . number_format($totalTerbayar, 0, ',', '.') . ').');
            } else {
                try {
                    if ($model->save()) {
                        $model->updateStatusBayar(true);
                        \common\models\AuditLog::record(
                            'tagihan_update',
                            Tagihan::class,
                            $model->id,
                            $oldValues,
                            [
                                'santri_id' => (int)$model->santri_id,
                                'jenis_tagihan' => $model->jenis_tagihan,
                                'nominal' => (float)$model->nominal,
                                'jatuh_tempo' => $model->jatuh_tempo,
                                'status_tagihan' => $model->status_tagihan,
                                'keterangan' => $model->keterangan,
                            ]
                        );
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                } catch (\yii\db\StaleObjectException $e) {
                    Yii::$app->session->setFlash('error', 'Data telah diperbarui oleh pengguna lain. Silakan muat ulang halaman sebelum menyimpan perubahan.');
                    return $this->redirect(['update', 'id' => $model->id]);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Tagihan model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $hasSuccessPayment = \common\models\Pembayaran::find()
                ->where([
                    'tagihan_id' => $model->id,
                    'status_transaksi' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS,
                ])
                ->exists();
            if (
                $model->status_tagihan === Tagihan::STATUS_TAGIHAN_LUNAS
                || $model->status_tagihan === Tagihan::STATUS_TAGIHAN_CICILAN
                || $hasSuccessPayment
            ) {
                Yii::$app->session->setFlash('error', '❌ Tagihan yang sudah LUNAS, CICILAN, atau memiliki pembayaran sukses tidak dapat dihapus.');
                return $this->redirect(['index']);
            }
            $oldValues = $model->getAttributes(['santri_id', 'jenis_tagihan', 'nominal', 'jatuh_tempo', 'status_tagihan']);
            $model->delete();
            \common\models\AuditLog::record('tagihan_delete', Tagihan::class, $id, $oldValues, null);
            Yii::$app->session->setFlash('success', '✅ Data tagihan berhasil dihapus.');
        } catch (\yii\db\IntegrityException $e) {
            Yii::$app->session->setFlash('error', '❌ Tagihan tidak dapat dihapus karena sudah memiliki riwayat transaksi/pembayaran.');
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Yii::error('Gagal menghapus tagihan #' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', '❌ Gagal menghapus tagihan. Silakan periksa log sistem.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Tagihan model based on its primary key value & enforces access control.
     * @param int $id ID
     * @param bool $allowWaliOwner Whether the owning wali santri is permitted to access this model
     * @return Tagihan the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException if access is unauthorized
     */
    protected function findModel($id, bool $allowWaliOwner = false)
    {
        if (($model = Tagihan::findOne(['id' => $id])) !== null) {
            $this->assertTagihanAccess($model, $allowWaliOwner);
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
  // =========================================================================
    // MESIN KASIR MIDTRANS (AUTO-CANCEL & RENEW) - MENDUKUNG CICILAN & BAYAR LUNAS!
    // =========================================================================
    public function actionBayar($id = null, $nominal_bayar = null)
    {
        $postId = Yii::$app->request->post('id');
        if (!empty($postId)) {
            $id = $postId;
        }

        // Jika id masih kosong, periksa apakah dari selection multi-tagihan (POST)
        if (empty($id)) {
            $selection = Yii::$app->request->post('selection');
            if (!empty($selection)) {
                return $this->actionCheckout($selection);
            }
            Yii::$app->session->setFlash('error', 'Silakan pilih tagihan yang ingin dibayar.');
            return $this->redirect(['portal-wali']);
        }

        if (is_array($id)) {
            if (count($id) === 1) {
                $id = reset($id);
            } else {
                return $this->actionCheckout($id);
            }
        }

        $tagihan = $this->findModel($id, true);

        $user = Yii::$app->user->identity;
        $isManagement = $this->isManagementUser($user);
        $redirectUrl = $isManagement ? ['view', 'id' => $tagihan->id] : ['portal-wali'];

        $sisaTagihan = (float) $tagihan->getSisaTagihan();

        if ($tagihan->status_tagihan == 'Lunas' || $sisaTagihan <= 0) {
            $tagihan->updateStatusBayar();
            Yii::$app->session->setFlash('warning', 'Tagihan ini sudah lunas!');
            return $this->redirect($redirectUrl);
        }

        // 🌟 TANGKAP INPUT NOMINAL CICILAN JIKA ADA (DARI FORM MODAL CICIL WALI - POST ONLY)
        $postNominal = Yii::$app->request->post('nominal_bayar');
        if ($postNominal !== null && $postNominal !== '') {
            $nominal_bayar = $postNominal;
        }

        if (!empty($nominal_bayar)) {
            $nominalBayar = (float) $nominal_bayar;
            if ($nominalBayar < 10000) {
                Yii::$app->session->setFlash('error', 'Nominal pembayaran cicilan minimal Rp 10.000.');
                return $this->redirect($redirectUrl);
            }
            if ($nominalBayar > $sisaTagihan) {
                Yii::$app->session->setFlash('error', 'Nominal pembayaran cicilan (Rp ' . number_format($nominalBayar, 0, ',', '.') . ') melebihi sisa tagihan (Rp ' . number_format($sisaTagihan, 0, ',', '.') . ').');
                return $this->redirect($redirectUrl);
            }
        } else {
            // Default adalah melunasi seluruh sisa tagihan
            $nominalBayar = $sisaTagihan;
        }

        $this->configureMidtrans();

        // 1. PEMBERSIHAN OTOMATIS: Cari data yang nyangkut (Pending)
        $pendingPayments = \common\models\Pembayaran::find()
            ->where(['tagihan_id' => $tagihan->id, 'status_transaksi' => 'Pending'])
            ->all();

        // 2. BATALKAN SEMUA YANG NYANGKUT!
        foreach ($pendingPayments as $pending) {
            $pending->status_transaksi = 'Canceled';
            $pending->save(false);

            try {
                \Midtrans\Transaction::cancel($pending->order_id);
            } catch (\Throwable $e) {
            }
        }

        // 3. BUAT NOMOR RESI (ORDER ID) BARU YANG FRESH
        $orderId = 'INV-' . $tagihan->id . '-' . time() . '-' . random_int(10, 99);
        
        $pembayaranBaru = new \common\models\Pembayaran();
        $pembayaranBaru->tagihan_id = $tagihan->id;
        $pembayaranBaru->order_id = $orderId;
        $pembayaranBaru->nominal_bayar = $nominalBayar;
        $pembayaranBaru->status_transaksi = 'Pending';
        $pembayaranBaru->save(false);

        // Keterangan cicilan vs lunas
        $isCicilan = ($nominalBayar < $sisaTagihan || $tagihan->getTotalTerbayar() > 0);
        $namaItem = ($isCicilan ? '[Cicilan] ' : '') . substr($tagihan->jenis_tagihan, 0, 40);

        // 4. SIAPKAN TRANSAKSI BARU KE MIDTRANS
        $namaPenyetor = 'Wali Santri';
        $emailPenyetor = 'walisantri@pesantren.com';
        if ($user) {
            if (!empty($user->username)) $namaPenyetor = $user->username;
            if (!empty($user->email)) $emailPenyetor = $user->email;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round($nominalBayar),
            ],
            'customer_details' => [
                'first_name' => $namaPenyetor,
                'email' => $emailPenyetor,
                'phone' => '081234567890',
            ],
            'item_details' => [
                [
                    'id' => 'TAGIHAN-' . $tagihan->id . ($isCicilan ? '-CICIL' : ''),
                    'price' => (int) round($nominalBayar),
                    'quantity' => 1,
                    'name' => $namaItem,
                ]
            ],
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);
            return $this->render('bayar', [
                'tagihan' => $tagihan,
                'snapToken' => $snapToken,
                'nominalBayar' => $nominalBayar,
                'isCicilan' => $isCicilan,
            ]);
        } catch (\Throwable $e) {
            Yii::error('Midtrans Snap error pada actionBayar tagihan #' . $tagihan->id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'Gagal terhubung ke layanan pembayaran online. Silakan coba beberapa saat lagi.');
            return $this->redirect($redirectUrl);
        }
    }

// =========================================================================
    // 🛒 FITUR KERANJANG CHECKOUT MASSAL MIDTRANS (BANYAK TAGIHAN JADI 1 RESI)
    // =========================================================================
    public function actionCheckout($selection = null)
    {
        $user = Yii::$app->user->identity;
        $isManagement = $this->isManagementUser($user);
        $redirectUrl = $isManagement ? ['index'] : ['portal-wali'];

        // Tangkap kumpulan ID tagihan yang dicentang wali santri atau dikirim via POST
        if (empty($selection)) {
            $selection = Yii::$app->request->post('selection');
        }
        
        if (empty($selection)) {
            Yii::$app->session->setFlash('error', 'Silakan pilih minimal satu tagihan menggunakan centang!');
            return $this->redirect($redirectUrl);
        }

        if (!is_array($selection)) {
            $selection = [$selection];
        }
        $selectionIds = array_values(array_unique(array_filter(array_map('intval', $selection), static function ($v) {
            return $v > 0;
        })));
        if (empty($selectionIds)) {
            Yii::$app->session->setFlash('error', 'Pilihan tagihan tidak valid.');
            return $this->redirect($redirectUrl);
        }

        // Cari seluruh data tagihan yang dicentang dan statusnya belum lunas
        $tagihans = Tagihan::find()->where(['id' => $selectionIds])->andWhere(['!=', 'status_tagihan', 'Lunas'])->all();

        if (empty($tagihans)) {
            Yii::$app->session->setFlash('error', 'Tagihan tidak valid atau sudah lunas.');
            return $this->redirect($redirectUrl);
        }

        // SEC-13: Verifikasi kepemilikan / scope unit untuk SETIAP tagihan sebelum membatalkan pending atau membuat Snap
        foreach ($tagihans as $tagihanCheck) {
            $this->assertTagihanAccess($tagihanCheck, true);
        }

        $this->configureMidtrans();

        // 1. PEMBERSIHAN DATA NYANGKUT: Batalkan resi lama dari tagihan-tagihan ini yang statusnya masih pending
        foreach ($tagihans as $tagihan) {
            $pendingPayments = \common\models\Pembayaran::find()->where(['tagihan_id' => $tagihan->id, 'status_transaksi' => 'Pending'])->all();
            foreach ($pendingPayments as $pending) {
                $pending->status_transaksi = 'Canceled';
                $pending->save(false);
                try { \Midtrans\Transaction::cancel($pending->order_id); } catch (\Throwable $e) {}
            }
        }

        // 2. GENERATE SATU ORDER ID UNTUK KELOMPOK INI
        $orderIdGroup = 'INV-MULT-' . time() . '-' . random_int(10, 99);
        $totalHargaGroup = 0;
        $itemDetails = [];

        // 3. DAFTARKAN SEMUA TAGIHAN KE DALAM STRUK MIDTRANS (SISTEM KERANJANG)
        foreach ($tagihans as $tagihan) {
            $sisaItem = (float) $tagihan->getSisaTagihan();
            if ($sisaItem <= 0) {
                $tagihan->updateStatusBayar();
                continue;
            }

            $totalHargaGroup += (int) round($sisaItem);
            
            $itemDetails[] = [
                'id' => 'TAGIHAN-' . $tagihan->id,
                'price' => (int) round($sisaItem),
                'quantity' => 1,
                'name' => substr(($tagihan->getTotalTerbayar() > 0 ? '[Pelunasan] ' : '') . $tagihan->jenis_tagihan, 0, 50),
            ];

            // Masukkan ke tabel pembayaran lokal (Semuanya memegang ORDER ID YANG SAMA)
            $pembayaran = new \common\models\Pembayaran();
            $pembayaran->tagihan_id = $tagihan->id;
            $pembayaran->order_id = $orderIdGroup;
            $pembayaran->nominal_bayar = $sisaItem;
            $pembayaran->status_transaksi = 'Pending';
            $pembayaran->save(false);
        }

        if ($totalHargaGroup <= 0) {
            Yii::$app->session->setFlash('warning', 'Semua tagihan yang dipilih ternyata sudah lunas.');
            return $this->redirect($redirectUrl);
        }

        $namaPenyetor = 'Wali Santri Multi';
        $emailPenyetor = 'walisantri@pesantren.com';
        if ($user) {
            if (!empty($user->username)) $namaPenyetor = $user->username;
            if (!empty($user->email)) $emailPenyetor = $user->email;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderIdGroup,
                'gross_amount' => $totalHargaGroup,
            ],
            'customer_details' => [
                'first_name' => $namaPenyetor,
                'email' => $emailPenyetor,
                'phone' => '081234567890',
            ],
            'item_details' => $itemDetails,
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);
            return $this->render('checkout', [
                'tagihans' => $tagihans,
                'snapToken' => $snapToken,
                'total' => $totalHargaGroup
            ]);
        } catch (\Throwable $e) {
            Yii::error('Midtrans Snap Checkout error: ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'Gagal memproses Checkout pembayaran online. Silakan coba lagi.');
            return $this->redirect($redirectUrl);
        }
    }


    // =========================================================================
    // UPGRADE CEK STATUS (SINKRONISASI COCOK UNTUK ROMBONGAN MULTI-INVOICE)
    // =========================================================================
    public function actionCekStatus($id = null, $from = null)
    {
        $id = Yii::$app->request->post('id', $id);
        $from = Yii::$app->request->post('from', $from);
        $user = Yii::$app->user->identity;
        $isManagement = $this->isManagementUser($user);
        $backRoute = ($from == 'wali' || !$isManagement) ? ['portal-wali'] : ['index'];

        // Rate-limit cek-status agar tidak disalahgunakan untuk spam API Midtrans
        if (!SecurityHelper::checkRateLimit('cek-status:' . (int)Yii::$app->user->id . ':' . (int)$id, 10, 60)) {
            Yii::$app->session->setFlash('warning', '⏳ Terlalu sering memeriksa status pembayaran. Mohon tunggu beberapa detik sebelum mencoba lagi.');
            return $this->redirect($backRoute);
        }

        $tagihan = $this->findModel($id, true);
        $semuaPembayaran = \common\models\Pembayaran::find()
            ->where(['tagihan_id' => $tagihan->id])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        if (empty($semuaPembayaran)) {
            Yii::$app->session->setFlash('error', 'Belum ada percobaan pembayaran pada tagihan ini.');
            return $this->redirect($backRoute);
        }

        $this->configureMidtrans();

        $checkedOrders = [];
        $syncedNewSuccess = 0;

        foreach ($semuaPembayaran as $pembayaran) {
            // Jangan break pada pembayaran Success lama — periksa SEMUA pembayaran Pending untuk cicilan/multi-attempt
            if ($pembayaran->status_transaksi !== 'Pending') {
                continue;
            }
            $orderId = (string)$pembayaran->order_id;
            if ($orderId === '' || isset($checkedOrders[$orderId])) {
                continue;
            }
            $checkedOrders[$orderId] = true;

            try {
                $statusMidtrans = \Midtrans\Transaction::status($orderId);

                // Verifikasi gross_amount Midtrans cocok dengan total nominal_bayar untuk order_id ini
                $expectedOrderTotal = (float)\common\models\Pembayaran::find()
                    ->where(['order_id' => $orderId])
                    ->sum('nominal_bayar');
                if (isset($statusMidtrans->gross_amount) && abs((float)$statusMidtrans->gross_amount - $expectedOrderTotal) > 0.01) {
                    Yii::warning("Midtrans cek-status gross_amount mismatch untuk {$orderId}: remote={$statusMidtrans->gross_amount}, expected={$expectedOrderTotal}", __METHOD__);
                    continue;
                }

                $type = strtolower((string)($statusMidtrans->payment_type ?? ''));
                $metodeTerbaca = 'Lainnya';

                if ($type === 'bank_transfer' || isset($statusMidtrans->va_numbers)) {
                    $metodeTerbaca = 'Transfer Bank / VA';
                } elseif ($type === 'qris') {
                    $metodeTerbaca = 'QRIS';
                } elseif ($type === 'echannel') {
                    $metodeTerbaca = 'Mandiri Bill';
                } elseif ($type === 'gopay' || $type === 'shopeepay') {
                    $metodeTerbaca = 'E-Wallet (' . ucfirst($type) . ')';
                } elseif ($type === 'cstore') {
                    $metodeTerbaca = 'Minimarket';
                } elseif ($type !== '') {
                    $metodeTerbaca = strtoupper(str_replace('_', ' ', $type));
                }

                $trxStatus = strtolower((string)($statusMidtrans->transaction_status ?? ''));
                $fraudStatus = strtolower((string)($statusMidtrans->fraud_status ?? 'accept'));
                $isSettled = ($trxStatus === 'settlement') || ($trxStatus === 'capture' && $fraudStatus === 'accept');

                if ($isSettled) {
                    $settlementTime = $statusMidtrans->settlement_time ?? date('Y-m-d H:i:s');
                    $db = Yii::$app->db;

                    // SEC-15: Transaksi atomik + FOR UPDATE row lock (pembayaran + parent tagihan) agar paralel cek-status & webhook tidak double-credit
                    $syncedInTx = $db->transaction(function () use ($db, $orderId, $metodeTerbaca, $settlementTime) {
                        $lockedRows = $db->createCommand(
                            'SELECT id, tagihan_id, status_transaksi, nominal_bayar, order_id FROM pembayaran WHERE order_id = :oid ORDER BY id ASC FOR UPDATE',
                            [':oid' => $orderId]
                        )->queryAll();

                        $newlyCredited = 0;

                        foreach ($lockedRows as $row) {
                            $pembayaranId = (int)$row['id'];
                            $tagihanId = (int)$row['tagihan_id'];
                            $wasAlreadySuccess = ($row['status_transaksi'] === 'Success');
                            $nominalBayar = (float)$row['nominal_bayar'];

                            // Lock parent tagihan row BEFORE marking pembayaran Success
                            $lockedTagihan = $db->createCommand(
                                'SELECT id, santri_id, nominal, jenis_tagihan, status_tagihan FROM tagihan WHERE id = :tid FOR UPDATE',
                                [':tid' => $tagihanId]
                            )->queryOne();

                            if (!$lockedTagihan) {
                                continue;
                            }

                            if (!$wasAlreadySuccess) {
                                $totalSuccessBefore = (float)$db->createCommand(
                                    'SELECT COALESCE(SUM(nominal_bayar), 0) FROM pembayaran WHERE tagihan_id = :tid AND status_transaksi = :st',
                                    [':tid' => $tagihanId, ':st' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS]
                                )->queryScalar();

                                $alreadyLunas = ($lockedTagihan['status_tagihan'] === Tagihan::STATUS_TAGIHAN_LUNAS)
                                    || ($totalSuccessBefore >= ((float)$lockedTagihan['nominal'] - 0.01));
                                $wouldOverpay = (($totalSuccessBefore + $nominalBayar) > ((float)$lockedTagihan['nominal'] + 0.01));

                                if ($alreadyLunas || $wouldOverpay) {
                                    $dupStatus = $alreadyLunas ? 'Duplicate' : 'Overpaid';
                                    $db->createCommand()->update('pembayaran', [
                                        'status_transaksi' => $dupStatus,
                                        'metode_pembayaran' => $metodeTerbaca,
                                    ], ['id' => $pembayaranId])->execute();
                                    Yii::warning("Cek-status mendeteksi pembayaran {$dupStatus} untuk tagihan #{$tagihanId}, order {$orderId}.", __METHOD__);
                                    continue;
                                }

                                $db->createCommand()->update('pembayaran', [
                                    'status_transaksi' => 'Success',
                                    'waktu_bayar' => $settlementTime,
                                    'metode_pembayaran' => $metodeTerbaca,
                                ], ['id' => $pembayaranId])->execute();
                                $newlyCredited++;
                            }

                            $tagihanGroup = Tagihan::findOne($tagihanId);
                            if ($tagihanGroup) {
                                $tagihanGroup->updateStatusBayar();

                                if (!$wasAlreadySuccess && $nominalBayar > 0 && Tagihan::isTopUpJenis($tagihanGroup->jenis_tagihan)) {
                                    $santriRow = $db->createCommand(
                                        'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                                        [':sid' => (int)$tagihanGroup->santri_id]
                                    )->queryOne();

                                    if ($santriRow) {
                                        $newSaldo = (int)$santriRow['saldo_uang_saku'] + (int)round($nominalBayar);
                                        $db->createCommand()->update('santri', ['saldo_uang_saku' => $newSaldo], ['id' => (int)$santriRow['id']])->execute();

                                        $mutasi = new RiwayatUangSaku();
                                        $mutasi->santri_id = (int)$santriRow['id'];
                                        $mutasi->jenis_transaksi = 'Masuk';
                                        $mutasi->nominal = (int)round($nominalBayar);
                                        $mutasi->keterangan = 'Top-Up Midtrans (ID: ' . $tagihanGroup->id . ', Resi: ' . $orderId . ')';
                                        $mutasi->created_at = date('Y-m-d H:i:s');
                                        $mutasi->save(false);
                                    }
                                }
                            }
                        }

                        return $newlyCredited;
                    });

                    $syncedNewSuccess += (int)$syncedInTx;
                } elseif ($trxStatus === 'pending') {
                    Yii::$app->db->createCommand()->update(
                        'pembayaran',
                        ['metode_pembayaran' => $metodeTerbaca],
                        ['order_id' => $orderId, 'status_transaksi' => 'Pending']
                    )->execute();
                } elseif (in_array($trxStatus, ['deny', 'expire', 'cancel'], true)) {
                    $newSt = ($trxStatus === 'cancel') ? 'Canceled' : (($trxStatus === 'expire') ? 'Expired' : 'Failed');
                    Yii::$app->db->createCommand()->update(
                        'pembayaran',
                        ['status_transaksi' => $newSt, 'metode_pembayaran' => $metodeTerbaca],
                        ['order_id' => $orderId, 'status_transaksi' => 'Pending']
                    )->execute();
                }
            } catch (\Throwable $e) {
                Yii::warning('Midtrans cek-status gagal untuk order ' . $orderId . ': ' . $e->getMessage(), __METHOD__);
                continue;
            }
        }

        // Recalculate authoritative status from DB before messaging
        $tagihan->refresh();
        $tagihan->updateStatusBayar(true);
        $sisaSekarang = (float)$tagihan->getSisaTagihan();
        $totalTerbayar = (float)$tagihan->getTotalTerbayar();

        if ($sisaSekarang <= 0) {
            Yii::$app->session->setFlash('success', '🎉 Sinkronisasi Berhasil! Tagihan ini sudah LUNAS.');
        } elseif ($syncedNewSuccess > 0 || $totalTerbayar > 0) {
            Yii::$app->session->setFlash('success', '✅ Sinkronisasi Berhasil! Pembayaran angsuran/cicilan tercatat. Sisa tagihan: Rp ' . number_format($sisaSekarang, 0, ',', '.') . '.');
        } else {
            Yii::$app->session->setFlash('warning', 'Menunggu Pembayaran. Status di Midtrans masih PENDING.');
        }

        return $this->redirect($backRoute);
    }
// =========================================================================
    // 🚀 FITUR SMART AUTOPILOT (ROLE-BASED SECURITY ANTI BOCOR & FILTER MUKIM)
    // =========================================================================
    public function actionGenerateMassal()
    {
        $user = Yii::$app->user->identity;
        $role = ($user instanceof User) ? $user->getRoleLower() : '';

        $isSuperAdmin     = ($user instanceof User) && $user->isSuperAdmin();
        $isBendaharaPusat = ($user instanceof User) && $user->isBendaharaPusat();
        $isPusat          = ($isSuperAdmin || $isBendaharaPusat);

        $isUnitAdmin      = ($user instanceof User) && $user->isUnitAdmin();
        $isBendaharaUnit  = ($user instanceof User) && $user->isBendaharaUnit();
        $isUnit           = ($isUnitAdmin || $isBendaharaUnit);

        $idUnitUser = null;
        $isUserMadin = false;
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if ($isUnit) {
            $idUnitUser = $user->getMappedUnitId();
            if ($idUnitUser === $pesantrenUnitId || strpos($role, 'madin') !== false || strpos($role, 'pondok') !== false) {
                $isUserMadin = true;
                if (!$idUnitUser || $idUnitUser < 0) {
                    $idUnitUser = $pesantrenUnitId;
                }
            } elseif ($idUnitUser > 0) {
                $unitCek = \common\models\UnitPendidikan::findOne($idUnitUser);
                if ($unitCek) {
                    $nama = strtoupper((string)$unitCek->nama_unit);
                    if (strpos($nama, 'MADIN') !== false || strpos($nama, 'DINIYAH') !== false || strpos($nama, 'PONDOK') !== false || strpos($nama, 'PESANTREN') !== false || strpos($nama, 'ASRAMA') !== false) {
                        $isUserMadin = true;
                    }
                }
            }
        }

        if (Yii::$app->request->isPost) {
            $jenisLayanan = trim((string)Yii::$app->request->post('jenis_layanan', ''));
            $namaTagihan  = trim((string)Yii::$app->request->post('nama_tagihan', ''));
            $nominal      = (float)Yii::$app->request->post('nominal', 0);
            $jatuhTempo   = trim((string)Yii::$app->request->post('jatuh_tempo', ''));

            $periodeBulan = trim((string)Yii::$app->request->post('periode_bulan', ''));
            $periodeTahun = trim((string)Yii::$app->request->post('periode_tahun', ''));

            $filterUnit     = Yii::$app->request->post('unit_id');
            $filterKelas    = Yii::$app->request->post('kelas_id');
            $filterAngkatan = Yii::$app->request->post('angkatan');

            // Validasi input wajib sebelum proses
            if ($namaTagihan === '') {
                Yii::$app->session->setFlash('error', 'Nama tagihan tidak boleh kosong.');
                return $this->redirect(['generate-massal']);
            }
            if ($nominal <= 0) {
                Yii::$app->session->setFlash('error', 'Nominal tagihan massal harus lebih besar dari Rp 0.');
                return $this->redirect(['generate-massal']);
            }
            $dtJatuhTempo = \DateTime::createFromFormat('Y-m-d', $jatuhTempo);
            if (!$dtJatuhTempo || $dtJatuhTempo->format('Y-m-d') !== $jatuhTempo) {
                Yii::$app->session->setFlash('error', 'Format tanggal jatuh tempo tidak valid (wajib YYYY-MM-DD).');
                return $this->redirect(['generate-massal']);
            }

            // --- 2. FIREWALL KEAMANAN PINTAR ---
            if (!$isPusat && $isUnit) {
                $filterUnit = $idUnitUser;
                // Jika dia Admin/Bendahara Madin, paksa layanan jadi Pesantren
                $jenisLayanan = $isUserMadin ? 'Pesantren' : 'Sekolah';
            }

            // Default filter mukim untuk Pesantren/Madin agar santri Laju tidak ditagih biaya pondok
            $defaultStatusSantri = ($jenisLayanan === 'Pesantren' || $isUserMadin) ? 'mukim' : 'all';
            $filterStatusSantri = Yii::$app->request->post('filter_status_santri');
            if ($filterStatusSantri === null || $filterStatusSantri === '') {
                $filterStatusSantri = $defaultStatusSantri;
            }

            // 3. BUKA DATABASE SANTRI AKTIF
            $query = \common\models\Santri::find()->where(['status_aktif' => 1]);

            $namaUnitJudul = '';

            // 🌟 4. JIKA GENERATE UNTUK PONDOK/MADIN
            if ($jenisLayanan == 'Pesantren' || $isUserMadin) {
                $namaUnitJudul = 'PONDOK/MADIN'; 
                // Biarkan filter santri (MTs/MA) lepas, karena santri formal juga pasti bayar uang pondok jika mukim
            } else {
                // JIKA GENERATE UNTUK SEKOLAH FORMAL
                if (!empty($filterUnit)) {
                    $query->andWhere(['unit_id' => (int)$filterUnit]);
                    $unitModel = \common\models\UnitPendidikan::findOne((int)$filterUnit);
                    $namaUnitJudul = $unitModel ? strtoupper($unitModel->nama_unit) : 'SEKOLAH';
                } else {
                    $namaUnitJudul = 'SEKOLAH UMUM';
                }
            }

            // Filter Spesifik Kelas & Angkatan
            if (!empty($filterKelas)) {
                $query->andWhere(['kelas_id' => (int)$filterKelas]);
            }
            if (!empty($filterAngkatan) && ctype_digit((string)$filterAngkatan)) {
                $query->andWhere(['between', 'tanggal_masuk', $filterAngkatan . '-01-01', $filterAngkatan . '-12-31']);
            }

            // 🌟 5. FILTER MUKIM/LAJU ANTI KEPILIH SEMUA (PostgreSQL case-insensitive ILIKE) 🌟
            if ($filterStatusSantri === 'mukim') {
                $query->andWhere([
                    'or', 
                    ['ilike', 'status_mukim', 'Mukim'],
                    ['status_mukim' => 'Y'],
                    ['ilike', 'status_santri', 'mukim'],
                    ['ilike', 'status_santri', 'mondok'],
                    ['and', ['not', ['komplek' => null]], ['!=', 'komplek', ''], ['!=', 'komplek', '-']],
                ]);
            } elseif ($filterStatusSantri === 'laju') {
                $query->andWhere([
                    'or',
                    ['ilike', 'status_mukim', 'Non-Mukim'],
                    ['ilike', 'status_santri', 'laju'],
                    ['and',
                        ['or', ['status_mukim' => null], ['not ilike', 'status_mukim', 'Mukim']],
                        ['or', ['komplek' => null], ['komplek' => ''], ['komplek' => '-']]
                    ]
                ]);
            }

            $daftarSantri = $query->all();

            if (empty($daftarSantri)) {
                Yii::$app->session->setFlash('error', 'Gagal! Tidak ada santri yang cocok dengan kriteria filter tersebut. (Cek lagi pilihan kelas atau status Mukim/Laju-nya).');
                return $this->redirect(['index']);
            }

            // Judul otomatis tersusun rapi: [PONDOK/MADIN] SPP Bulanan (Januari 2026)
            $judulFix = '[' . $namaUnitJudul . '] ' . $namaTagihan;
            if ($periodeBulan !== '' && $periodeTahun !== '') {
                $judulFix .= ' (' . $periodeBulan . ' ' . $periodeTahun . ')';
            } elseif ($periodeTahun !== '') {
                $judulFix .= ' (' . $periodeTahun . ')';
            }

            // Cegah duplikasi tagihan massal untuk santri yang sudah memiliki jenis_tagihan sama (case-insensitive)
            $santriIds = array_map(static function ($s) {
                return (int)$s->id;
            }, $daftarSantri);
            $existingSantriIds = (new \yii\db\Query())
                ->select('santri_id')
                ->from('tagihan')
                ->where(['santri_id' => $santriIds])
                ->andWhere(['LOWER(TRIM(jenis_tagihan))' => mb_strtolower(trim($judulFix))])
                ->column();
            $existingSet = array_flip(array_map('intval', $existingSantriIds));

            $bulkData = [];
            $skippedCount = 0;
            foreach ($daftarSantri as $santri) {
                if (isset($existingSet[(int)$santri->id])) {
                    $skippedCount++;
                    continue;
                }
                $bulkData[] = [
                    (int)$santri->id,
                    $judulFix,
                    $nominal,
                    $jatuhTempo,
                    Tagihan::STATUS_TAGIHAN_BELUM_BAYAR,
                ];
            }

            if (empty($bulkData)) {
                Yii::$app->session->setFlash('warning', "⚠️ Tidak ada tagihan baru yang dibuat karena seluruh {$skippedCount} santri sudah memiliki tagihan \"" . Html::encode($judulFix) . "\".");
                return $this->redirect(['index']);
            }

            $kolomTabel = ['santri_id', 'jenis_tagihan', 'nominal', 'jatuh_tempo', 'status_tagihan'];

            try {
                // Eksekusi Tembakan Database Massal (Super Cepat)
                $jumlahTerinput = Yii::$app->db->createCommand()
                    ->batchInsert('tagihan', $kolomTabel, $bulkData)
                    ->execute();

                $skipInfo = $skippedCount > 0 ? " ({$skippedCount} santri dilewati karena sudah memiliki tagihan yang sama)" : '';
                Yii::$app->session->setFlash('success', "🔥 Berhasil menerbitkan {$jumlahTerinput} tagihan secara otomatis untuk pembukuan " . Html::encode($namaUnitJudul) . "!{$skipInfo}");
            } catch (\Throwable $e) {
                Yii::error('Gagal generate tagihan massal: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat menyimpan tagihan massal. Silakan periksa data input.');
            }

            return $this->redirect(['index']);
        }

        // --- 7. SIAPKAN DATA UNTUK FORM (DENGAN FIX ANTI-BOCOR ROLE KELAS & FILTER PAKET) ---
        $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
        $planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
        $isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
        $isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
        $isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

        if ($isPusat) {
            $unitQuery = \common\models\UnitPendidikan::find();
            $kelasQuery = \common\models\Kelas::find();

            if ($isPesantrenOnly) {
                $unitQuery->where(['id' => 3]);
                $kelasQuery->where(['unit_id' => 3]);
            } elseif ($isSekolahOnly) {
                $unitQuery->where(['!=', 'id', 3]);
                $kelasQuery->where(['!=', 'unit_id', 3]);
            }

            $dataUnit = \yii\helpers\ArrayHelper::map($unitQuery->all(), 'id', 'nama_unit');
            $dataKelas = \yii\helpers\ArrayHelper::map($kelasQuery->all(), 'id', 'nama_kelas');
        } else {
            // Admin Unit TERKUNCI hanya di unit dan kelas miliknya saja
            $dataUnit = \yii\helpers\ArrayHelper::map(\common\models\UnitPendidikan::find()->where(['id' => $idUnitUser])->all(), 'id', 'nama_unit');
            
            // 🌟 INI FIX KEBOCORANNYA: Kelas dikunci berdasarkan ID Unit-nya!
            $dataKelas = \yii\helpers\ArrayHelper::map(\common\models\Kelas::find()->where(['unit_id' => $idUnitUser])->all(), 'id', 'nama_kelas');
        }

        // Ambil Data Angkatan Santri
        try {
            $yearSql = (Yii::$app->db->driverName === 'pgsql')
                ? "SELECT DISTINCT EXTRACT(YEAR FROM tanggal_masuk)::integer as tahun FROM santri WHERE tanggal_masuk IS NOT NULL AND status_aktif = 1 ORDER BY tahun DESC"
                : "SELECT DISTINCT YEAR(tanggal_masuk) as tahun FROM santri WHERE tanggal_masuk IS NOT NULL AND status_aktif = 1 ORDER BY tahun DESC";
            $dbYears = Yii::$app->db->createCommand($yearSql)->queryColumn();
        } catch (\Exception $e) {
            $dbYears = [];
        }
        $dataAngkatan = !empty($dbYears) ? array_combine($dbYears, $dbYears) : [];

        return $this->render('generate-massal', [
            'dataUnit' => $dataUnit,
            'dataKelas' => $dataKelas,
            'dataAngkatan' => $dataAngkatan,
            'isSuperAdmin' => $isSuperAdmin, 
            'isPusat' => $isPusat, 
            'isUserMadin' => $isUserMadin, 
            'idUnitUser' => $idUnitUser,     
        ]);
    }
    // =========================================================================
    // 📱 PORTAL PEMBAYARAN KHUSUS WALI SANTRI (DENGAN MODE PREVIEW ADMIN)
    // =========================================================================
    public function actionPortalWali($id = null)
    {
        $user = Yii::$app->user->identity;
        $isManagement = $this->isManagementUser($user);

        // SEC-13: Resolusi santri ketat — non-manajemen HANYA bisa melihat anak sendiri (tidak boleh inject ?id=)
        $santri = $this->resolveAuthorizedSantri($id, $isManagement);

        if (!$santri) {
            if ($isManagement) {
                Yii::$app->session->setFlash('error', 'Data santri tidak ditemukan untuk preview portal wali.');
                return $this->redirect(['index']);
            }
            Yii::$app->session->setFlash('error', 'Data anak tidak ditemukan. Silakan hubungi admin.');
            return $this->redirect(['/walisantri/dashboard']);
        }

        if ($isManagement) {
            Yii::$app->session->setFlash('info', '🛠️ MODE PREVIEW: Anda sedang melihat UI HP sebagai wali dari ' . Html::encode($santri->nama_lengkap));
        }

        // Ambil tagihan yang BELUM LUNAS
        $tagihanBelumBayar = Tagihan::find()
            ->where(['santri_id' => $santri->id])
            ->andWhere(['!=', 'status_tagihan', 'Lunas'])
            ->orderBy(['jatuh_tempo' => SORT_ASC])
            ->all();

        $prioritasData = $santri->getTagihanPrioritas();

        $tagihanLunas = Tagihan::find()
            ->where(['santri_id' => $santri->id, 'status_tagihan' => 'Lunas'])
            ->with(['pembayarans'])
            ->orderBy(['id' => SORT_DESC])
            ->limit(100)
            ->all();

        $riwayatUangSaku = RiwayatUangSaku::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(100)
            ->all();

        return $this->render('portal-wali', [
            'santri' => $santri,
            'tagihanBelumBayar' => $tagihanBelumBayar,
            'tagihanLunas' => $tagihanLunas,
            'riwayatUangSaku' => $riwayatUangSaku,
            'prioritasData' => $prioritasData,
        ]);
    }

    /**
     * 🌟 FITUR PEMBATASAN UANG SAKU OLEH WALI SANTRI (LIMIT HARIAN) 🌟
     */
    public function actionSetLimitUangSaku()
    {
        $currentUser = Yii::$app->user->identity;
        if ($currentUser instanceof User && $currentUser->isSantriOnly()) {
            throw new ForbiddenHttpException('Fitur ini khusus untuk Wali Santri / Orang Tua.');
        }

        $santriId = Yii::$app->request->post('santri_id');
        $santri = $this->resolveAuthorizedSantri($santriId, false);

        if (!$santri) {
            Yii::$app->session->setFlash('error', 'Data santri tidak ditemukan.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['portal-wali']));
        }

        $rawLimit = Yii::$app->request->post('limit_harian', 0);
        $limitInput = (int) str_replace(['Rp', '.', ' ', ','], '', (string)$rawLimit);
        $limitInput = max(0, min(10000000, $limitInput));

        $santri->limit_harian_uang_saku = $limitInput;
        if ($santri->save(false, ['limit_harian_uang_saku'])) {
            if ($limitInput > 0) {
                Yii::$app->session->setFlash('success', '🛡️ <b>Batas Harian Uang Saku Berhasil Ditetapkan!</b> Pengeluaran jajan kantin & penarikan tunai santri dibatasi maksimal <b>Rp ' . number_format($limitInput, 0, ',', '.') . ' / hari</b>.');
            } else {
                Yii::$app->session->setFlash('info', 'ℹ️ <b>Batas Harian Uang Saku Dinonaktifkan:</b> Pengeluaran uang saku santri diatur bebas tanpa limit harian.');
            }
        } else {
            Yii::$app->session->setFlash('error', 'Gagal menyimpan pengaturan batas harian uang saku.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['portal-wali']));
    }
    // =========================================================================
    // 🖨️ FITUR CETAK STRUK GABUNGAN & CICILAN
    // =========================================================================
    public function actionCetakStruk($id, $pembayaran_id = null)
    {
        $tagihanDipilih = $this->findModel($id, true);
        $user = Yii::$app->user->identity;
        $isManagement = $this->isManagementUser($user);
        $redirectUrl = $isManagement ? ['view', 'id' => $tagihanDipilih->id] : ['portal-wali'];

        if ($tagihanDipilih->status_tagihan === 'Belum Bayar' && $tagihanDipilih->getTotalTerbayar() <= 0) {
            Yii::$app->session->setFlash('error', 'Tagihan belum memiliki riwayat pembayaran, tidak dapat mencetak struk.');
            return $this->redirect($redirectUrl);
        }

        // 1. Lacak pembayaran yang diminta atau yang paling baru
        if (!empty($pembayaran_id)) {
            $pembayaran = \common\models\Pembayaran::find()
                ->where(['id' => (int)$pembayaran_id, 'tagihan_id' => $tagihanDipilih->id, 'status_transaksi' => 'Success'])
                ->one();
        } else {
            $pembayaran = \common\models\Pembayaran::find()
                ->where(['tagihan_id' => $tagihanDipilih->id, 'status_transaksi' => 'Success'])
                ->orderBy(['waktu_bayar' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
        }

        $daftarTagihanDalamSatuStruk = [];

        if ($pembayaran) {
            // Cari SEMUA tagihan dalam 1 order_id milik santri yang sama
            $rombonganPembayaran = \common\models\Pembayaran::find()
                ->where(['order_id' => $pembayaran->order_id, 'status_transaksi' => 'Success'])
                ->all();

            foreach ($rombonganPembayaran as $pemb) {
                $modelTgh = Tagihan::findOne($pemb->tagihan_id);
                if ($modelTgh && (int)$modelTgh->santri_id === (int)$tagihanDipilih->santri_id) {
                    $daftarTagihanDalamSatuStruk[] = [
                        'tagihan' => $modelTgh,
                        'nominal_bayar' => $pemb->nominal_bayar,
                    ];
                }
            }

            $orderIdStruk = $pembayaran->order_id;
            $waktuBayar = $pembayaran->waktu_bayar;
            $metodeBayar = $pembayaran->metode_pembayaran ?: 'Kasir / Tunai';
        } else {
            $daftarTagihanDalamSatuStruk[] = [
                'tagihan' => $tagihanDipilih,
                'nominal_bayar' => $tagihanDipilih->getTotalTerbayar(),
            ];
            $orderIdStruk = 'MANUAL-' . str_pad($tagihanDipilih->id, 5, '0', STR_PAD_LEFT);
            $waktuBayar = date('Y-m-d H:i:s');
            $metodeBayar = 'Pembayaran Kasir / Manual';
        }

        return $this->renderPartial('cetak-struk', [
            'tagihan' => $tagihanDipilih,
            'pembayaran' => $pembayaran,
            'daftarTagihan' => $daftarTagihanDalamSatuStruk,
            'santri' => $tagihanDipilih->santri,
            'orderId' => $orderIdStruk,
            'waktuBayar' => $waktuBayar,
            'metodeBayar' => $metodeBayar,
            'totalTagihan' => $tagihanDipilih->nominal,
            'totalTerbayar' => $tagihanDipilih->getTotalTerbayar(),
            'sisaTagihan' => $tagihanDipilih->getSisaTagihan(),
            'riwayatCicilan' => $tagihanDipilih->getRiwayatCicilan(),
            'isCicilan' => ($tagihanDipilih->status_tagihan === 'Cicilan' || $tagihanDipilih->getSisaTagihan() > 0),
        ]);
    }

    /**
     * Menghasilkan tanda tangan HMAC-SHA256 resmi untuk verifikasi struk tanpa hardcoded salt.
     */
    public static function generateStrukSignature(int $tagihanId, string $orderId, string $nis = '', string $waktuBayar = ''): string
    {
        $secret = (string)(Yii::$app->request->cookieValidationKey ?? '');
        if ($secret === '') {
            throw new \RuntimeException('Konfigurasi cookieValidationKey tidak tersedia.');
        }
        $payload = implode('|', [$tagihanId, $orderId, $nis, $waktuBayar]);
        return hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Verifikasi keaslian struk pembayaran (endpoint QR Code - GET untuk pengguna login).
     */
    public function actionVerifikasiStruk($id, $sig = '', $resi = null)
    {
        $tagihan = $this->findModel((int)$id, true);
        $santri = $tagihan->santri;

        $pembayaran = null;
        if (!empty($resi)) {
            $pembayaran = \common\models\Pembayaran::find()
                ->where([
                    'tagihan_id' => $tagihan->id,
                    'order_id' => (string)$resi,
                    'status_transaksi' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS,
                ])
                ->one();
        }
        if (!$pembayaran) {
            $pembayaran = \common\models\Pembayaran::find()
                ->where([
                    'tagihan_id' => $tagihan->id,
                    'status_transaksi' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS,
                ])
                ->orderBy(['waktu_bayar' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
        }

        $orderId = $pembayaran ? (string)$pembayaran->order_id : ('MANUAL-' . str_pad((string)$tagihan->id, 5, '0', STR_PAD_LEFT));
        $waktuBayar = $pembayaran ? (string)$pembayaran->waktu_bayar : '';
        $nis = $santri ? (string)$santri->nis : '0';

        $isValid = false;
        if ($pembayaran && $sig !== '') {
            $expectedSig = self::generateStrukSignature((int)$tagihan->id, $orderId, $nis, $waktuBayar);
            $isValid = hash_equals($expectedSig, (string)$sig);
        }

        $badge = $isValid
            ? '<span class="badge bg-success px-3 py-2 fs-6"><i class="fas fa-check-circle me-1"></i> STRUK VALID &amp; TERVERIFIKASI</span>'
            : '<span class="badge bg-danger px-3 py-2 fs-6"><i class="fas fa-times-circle me-1"></i> TANDA TANGAN STRUK TIDAK VALID</span>';

        $namaSantri = Html::encode($santri ? $santri->nama_lengkap : '-');
        $nisEsc = Html::encode($santri ? $santri->nis : '-');
        $jenisEsc = Html::encode($tagihan->jenis_tagihan);
        $resiEsc = Html::encode($orderId);
        $statusEsc = Html::encode($tagihan->status_tagihan);
        $nominalStr = 'Rp ' . number_format((float)$tagihan->nominal, 0, ',', '.');
        $terbayarStr = 'Rp ' . number_format((float)$tagihan->getTotalTerbayar(), 0, ',', '.');
        $waktuStr = $waktuBayar !== '' ? Html::encode(date('d M Y, H:i', strtotime($waktuBayar)) . ' WIB') : '-';
        $backUrl = \yii\helpers\Url::to($this->isManagementUser(Yii::$app->user->identity) ? ['view', 'id' => $tagihan->id] : ['portal-wali']);

        $html = '<div class="container py-4" style="max-width:600px;">'
            . '<div class="card shadow-sm border-0" style="border-radius:14px;">'
            . '<div class="card-body p-4 text-center">'
            . '<div class="mb-3">' . $badge . '</div>'
            . '<h4 class="fw-bold mb-1">Verifikasi Keaslian Kwitansi Elektronik</h4>'
            . '<p class="text-muted small mb-4">Hasil validasi HMAC-SHA256 terhadap data pembayaran resmi server.</p>'
            . '<table class="table table-sm text-start mb-4">'
            . '<tr><th class="text-muted" style="width:42%;">Nama Santri</th><td class="fw-bold">' . $namaSantri . '</td></tr>'
            . '<tr><th class="text-muted">NIS</th><td>' . $nisEsc . '</td></tr>'
            . '<tr><th class="text-muted">Tagihan</th><td>' . $jenisEsc . '</td></tr>'
            . '<tr><th class="text-muted">No. Resi</th><td><code>' . $resiEsc . '</code></td></tr>'
            . '<tr><th class="text-muted">Waktu Bayar</th><td>' . $waktuStr . '</td></tr>'
            . '<tr><th class="text-muted">Nominal Tagihan</th><td>' . $nominalStr . '</td></tr>'
            . '<tr><th class="text-muted">Total Terbayar</th><td class="fw-bold text-success">' . $terbayarStr . '</td></tr>'
            . '<tr><th class="text-muted">Status Tagihan</th><td class="fw-bold">' . $statusEsc . '</td></tr>'
            . '</table>'
            . '<a href="' . Html::encode($backUrl) . '" class="btn btn-outline-success rounded-pill px-4 fw-bold">&larr; Kembali</a>'
            . '</div></div></div>';

        return $this->renderContent($html);
    }

    // =========================================================================
    // 💵 FITUR BENDAHARA: PENCATATAN PEMBAYARAN KASIR & CICILAN (MANUAL / OFFLINE)
    // =========================================================================
    public function actionBayarKasir()
    {
        $user = Yii::$app->user->identity;
        if (!$this->isManagementUser($user)) {
            Yii::$app->session->setFlash('error', 'Akses ditolak. Fitur ini khusus petugas keuangan/bendahara.');
            return $this->redirect(['portal-wali']);
        }

        $tagihanId = (int)Yii::$app->request->post('tagihan_id');
        $nominalBayar = (float)Yii::$app->request->post('nominal_bayar');
        $metodeBayar = trim((string)Yii::$app->request->post('metode_pembayaran', 'Kasir / Tunai')) ?: 'Kasir / Tunai';
        $waktuBayar = Yii::$app->request->post('waktu_bayar') ?: date('Y-m-d H:i:s');
        $keterangan = trim((string)Yii::$app->request->post('keterangan', ''));

        if ($tagihanId <= 0) {
            Yii::$app->session->setFlash('error', 'Tagihan tidak ditemukan.');
            return $this->redirect(['index']);
        }

        if ($nominalBayar <= 0) {
            Yii::$app->session->setFlash('error', 'Nominal pembayaran harus lebih besar dari Rp 0.');
            return $this->redirect(['view', 'id' => $tagihanId]);
        }

        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            // HIGH-01: Kunci baris tagihan (FOR UPDATE) SEBELUM menghitung sisa & menulis pembayaran
            $lockedTagihan = $db->createCommand(
                'SELECT id, santri_id, nominal, jenis_tagihan, status_tagihan FROM tagihan WHERE id = :id FOR UPDATE',
                [':id' => $tagihanId]
            )->queryOne();

            if (!$lockedTagihan) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Tagihan tidak ditemukan.');
                return $this->redirect(['index']);
            }

            $tagihan = Tagihan::findOne((int)$lockedTagihan['id']);
            if (!$tagihan) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Tagihan tidak ditemukan.');
                return $this->redirect(['index']);
            }

            // SEC-21: Pastikan tagihan berada dalam unit petugas
            $this->assertTagihanAccess($tagihan, false);

            if ($lockedTagihan['status_tagihan'] === 'Lunas') {
                $transaction->rollBack();
                Yii::$app->session->setFlash('warning', 'Tagihan ini sudah lunas sebelumnya.');
                return $this->redirect(['view', 'id' => $tagihan->id]);
            }

            $totalTerbayar = (float)$db->createCommand(
                'SELECT COALESCE(SUM(nominal_bayar), 0) FROM pembayaran WHERE tagihan_id = :tid AND status_transaksi = :st',
                [':tid' => (int)$lockedTagihan['id'], ':st' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS]
            )->queryScalar();
            $sisaTagihan = max(0.0, (float)$lockedTagihan['nominal'] - $totalTerbayar);

            if ($sisaTagihan <= 0) {
                $tagihan->updateStatusBayar(true);
                $transaction->commit();
                Yii::$app->session->setFlash('warning', 'Tagihan ini sudah lunas sebelumnya.');
                return $this->redirect(['view', 'id' => $tagihan->id]);
            }

            if ($nominalBayar > $sisaTagihan) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Nominal pembayaran (Rp ' . number_format($nominalBayar, 0, ',', '.') . ') melebihi sisa tagihan (Rp ' . number_format($sisaTagihan, 0, ',', '.') . ').');
                return $this->redirect(['view', 'id' => $tagihan->id]);
            }

            $orderId = 'KASIR-' . date('YmdHis') . '-' . $tagihan->id . '-' . random_int(10, 99);
            $pembayaran = new \common\models\Pembayaran();
            $pembayaran->tagihan_id = $tagihan->id;
            $pembayaran->order_id = $orderId;
            $pembayaran->nominal_bayar = $nominalBayar;
            $pembayaran->metode_pembayaran = $metodeBayar;
            $pembayaran->status_transaksi = 'Success';
            $pembayaran->waktu_bayar = $waktuBayar;
            $pembayaran->save(false);

            if ($keterangan !== '') {
                $catatanBaru = '[' . date('d/m/Y H:i') . ' Kasir: Rp ' . number_format($nominalBayar, 0, ',', '.') . ' - ' . $keterangan . ']';
                $tagihan->keterangan = !empty($tagihan->keterangan) ? ($tagihan->keterangan . "\n" . $catatanBaru) : $catatanBaru;
            }

            $statusBaru = $tagihan->updateStatusBayar(true);

            // Jika Top-Up uang saku, tambahkan saldo santri di bawah row lock FOR UPDATE (SEC-15)
            if (Tagihan::isTopUpJenis($tagihan->jenis_tagihan)) {
                $santriRow = $db->createCommand(
                    'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                    [':sid' => (int)$tagihan->santri_id]
                )->queryOne();

                if ($santriRow) {
                    $newSaldo = (int)$santriRow['saldo_uang_saku'] + (int)round($nominalBayar);
                    $db->createCommand()->update('santri', ['saldo_uang_saku' => $newSaldo], ['id' => (int)$santriRow['id']])->execute();

                    $mutasi = new RiwayatUangSaku();
                    $mutasi->santri_id = (int)$santriRow['id'];
                    $mutasi->jenis_transaksi = 'Masuk';
                    $mutasi->nominal = (int)round($nominalBayar);
                    $mutasi->keterangan = 'Top-Up Kasir/Cicilan (Resi: ' . $orderId . ')';
                    $mutasi->created_at = $waktuBayar;
                    $mutasi->save(false);
                }
            }

            $transaction->commit();

            $sisaSekarang = $tagihan->getSisaTagihan();
            if ($statusBaru === 'Lunas') {
                Yii::$app->session->setFlash('success', "🎉 <b>PEMBAYARAN LUNAS!</b> Pembayaran sebesar <b>Rp " . number_format($nominalBayar, 0, ',', '.') . "</b> berhasil dicatat. Tagihan telah LUNAS.");
            } else {
                Yii::$app->session->setFlash('success', "✅ <b>CICILAN TERCATAT!</b> Pembayaran angsuran sebesar <b>Rp " . number_format($nominalBayar, 0, ',', '.') . "</b> berhasil dicatat. Sisa tagihan saat ini: <b>Rp " . number_format($sisaSekarang, 0, ',', '.') . "</b>.");
            }

            return $this->redirect(['view', 'id' => $tagihan->id]);
        } catch (ForbiddenHttpException $e) {
            $transaction->rollBack();
            throw $e;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error('Gagal mencatat pembayaran kasir tagihan #' . $tagihanId . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'Gagal mencatat pembayaran kasir. Silakan coba lagi.');
            return $this->redirect(['view', 'id' => $tagihanId]);
        }
    }
    // =========================================================================
    // 💳 FITUR WALI SANTRI: REQUEST TAGIHAN TOP-UP UANG SAKU
    // =========================================================================
    public function actionRequestTopup()
    {
        $santri = $this->resolveAuthorizedSantri(Yii::$app->request->post('santri_id'), false);

        if (Yii::$app->request->isPost && $santri) {
            $nominal = (int)Yii::$app->request->post('nominal_topup', 0);

            if ($nominal < 10000 || $nominal > 50000000) {
                Yii::$app->session->setFlash('error', 'Nominal pengisian saldo harus antara Rp 10.000 hingga Rp 50.000.000.');
                return $this->redirect(['portal-wali']);
            }

            $tagihan = new Tagihan();
            $tagihan->santri_id = $santri->id;
            $tagihan->jenis_tagihan = 'Top-Up Uang Saku';
            $tagihan->nominal = $nominal;
            $tagihan->jatuh_tempo = date('Y-m-d');
            $tagihan->status_tagihan = 'Belum Bayar';
            $tagihan->save(false);

            Yii::$app->session->setFlash('success', 'Tagihan Top-Up berhasil dibuat! Silakan centang tagihannya di bawah lalu klik Bayar Sekarang.');
        }

        return $this->redirect(['portal-wali']);
    }
    // =========================================================================
    // 💳 FITUR WALI SANTRI: TOP-UP LANGSUNG KE CHECKOUT MIDTRANS
    // =========================================================================
    public function actionTopupLangsung()
    {
        $santri = $this->resolveAuthorizedSantri(Yii::$app->request->post('santri_id'), false);

        if (Yii::$app->request->isPost && $santri) {
            $nominal = (int)Yii::$app->request->post('nominal_topup', 0);

            if ($nominal < 10000 || $nominal > 50000000) {
                Yii::$app->session->setFlash('error', 'Nominal pengisian saldo harus antara Rp 10.000 hingga Rp 50.000.000.');
                return $this->redirect(['portal-wali']);
            }

            $tagihan = new Tagihan();
            $tagihan->santri_id = $santri->id;
            $tagihan->jenis_tagihan = 'Top-Up Uang Saku';
            $tagihan->nominal = $nominal;
            $tagihan->jatuh_tempo = date('Y-m-d');
            $tagihan->status_tagihan = 'Belum Bayar';
            $tagihan->save(false);

            return $this->actionCheckout([$tagihan->id]);
        }

        return $this->redirect(['portal-wali']);
    }
    // ========================================================
    // 🌟 FUNGSI KHUSUS WALI SANTRI: BATALKAN TOP-UP
    // ========================================================
    public function actionBatalkanTopup($id)
    {
        $model = $this->findModel($id, true);

        $isTopUp = Tagihan::isTopUpJenis($model->jenis_tagihan);

        if ($model->status_tagihan === 'Belum Bayar' && $isTopUp && $model->getTotalTerbayar() <= 0) {
            $model->delete();
            Yii::$app->session->setFlash('success', '✅ Tagihan Top-Up berhasil dibatalkan dan dihapus.');
        } else {
            Yii::$app->session->setFlash('error', '🛑 DITOLAK: Tagihan ini adalah tagihan resmi sekolah atau sudah diproses, tidak bisa dibatalkan sendiri!');
        }

        $fallback = $this->isManagementUser(Yii::$app->user->identity) ? ['index'] : ['portal-wali'];
        return $this->redirect(SecurityHelper::safeRedirectBack($fallback));
    }
    // =========================================================================
    // 🚀 FITUR HAPUS MASSAL (DENGAN PENGAMAN DATA LUNAS/CICILAN & UNIT ISOLATION)
    // =========================================================================
    public function actionDeleteMassal()
    {
        $selection = Yii::$app->request->post('selection');

        if (empty($selection) || !is_array($selection)) {
            Yii::$app->session->setFlash('error', 'Tidak ada tagihan yang dipilih untuk dihapus.');
            return $this->redirect(['index']);
        }

        $selectionIds = array_values(array_unique(array_filter(array_map('intval', $selection), static function ($v) {
            return $v > 0;
        })));

        if (empty($selectionIds)) {
            Yii::$app->session->setFlash('error', 'Pilihan tagihan tidak valid.');
            return $this->redirect(['index']);
        }

        // Ambil daftar tagihan_id yang sudah punya pembayaran Success agar tidak terhapus
        $paidTagihanIds = (new \yii\db\Query())
            ->select('DISTINCT(tagihan_id)')
            ->from('pembayaran')
            ->where([
                'tagihan_id' => $selectionIds,
                'status_transaksi' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS,
            ])
            ->column();
        $paidSet = array_flip(array_map('intval', $paidTagihanIds));

        $tagihanValid = Tagihan::find()
            ->where(['id' => $selectionIds])
            ->andWhere(['not in', 'status_tagihan', [Tagihan::STATUS_TAGIHAN_LUNAS, Tagihan::STATUS_TAGIHAN_CICILAN]])
            ->all();

        $count = 0;
        $skippedProtected = 0;
        foreach ($tagihanValid as $tagihan) {
            if (isset($paidSet[(int)$tagihan->id])) {
                $skippedProtected++;
                continue;
            }
            try {
                // SEC-21: Pastikan tagihan termasuk scope unit petugas
                $this->assertTagihanAccess($tagihan, false);
                if ($tagihan->delete()) {
                    $count++;
                }
            } catch (ForbiddenHttpException $e) {
                $skippedProtected++;
                continue;
            } catch (\yii\db\IntegrityException $e) {
                $skippedProtected++;
                Yii::warning('Tagihan #' . $tagihan->id . ' gagal dihapus massal karena relasi pembayaran: ' . $e->getMessage(), __METHOD__);
                continue;
            } catch (\Throwable $e) {
                $skippedProtected++;
                Yii::error('Error hapus massal tagihan #' . $tagihan->id . ': ' . $e->getMessage(), __METHOD__);
                continue;
            }
        }

        if ($count > 0) {
            $note = $skippedProtected > 0 ? " ({$skippedProtected} tagihan dilewati karena memiliki riwayat pembayaran/terproteksi)" : '';
            Yii::$app->session->setFlash('success', "🔥 Berhasil menghapus {$count} data tagihan secara massal!{$note}");
        } else {
            Yii::$app->session->setFlash('warning', 'Tidak ada data yang dihapus. (Tagihan sudah LUNAS, CICILAN, memiliki pembayaran, atau di luar wewenang unit Anda).');
        }

        return $this->redirect(['index']);
    }
    // =========================================================================
    // 🚀 FITUR EKSPOR REKAP KEKURANGAN/TAGIHAN KE EXCEL
    // =========================================================================
    public function actionExportExcel()
    {
        $searchModel = new TagihanSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $startDate = trim((string)Yii::$app->request->get('start_date', ''));
        $endDate = trim((string)Yii::$app->request->get('end_date', ''));
        $startDt = null;
        $endDt = null;

        if ($startDate !== '') {
            $startDt = \DateTime::createFromFormat('Y-m-d', $startDate);
            if ($startDt === false || $startDt->format('Y-m-d') !== $startDate) {
                Yii::$app->session->setFlash('error', 'Format tanggal mulai tidak valid. Gunakan format YYYY-MM-DD.');
                return $this->redirect(['index']);
            }
        }
        if ($endDate !== '') {
            $endDt = \DateTime::createFromFormat('Y-m-d', $endDate);
            if ($endDt === false || $endDt->format('Y-m-d') !== $endDate) {
                Yii::$app->session->setFlash('error', 'Format tanggal akhir tidak valid. Gunakan format YYYY-MM-DD.');
                return $this->redirect(['index']);
            }
        }
        if ($startDt !== null && $endDt !== null) {
            if ($startDt > $endDt) {
                Yii::$app->session->setFlash('error', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
                return $this->redirect(['index']);
            }
            $dataProvider->query->andWhere(['between', 'tagihan.jatuh_tempo', $startDate, $endDate]);
        } elseif ($startDt !== null) {
            $dataProvider->query->andWhere(['>=', 'tagihan.jatuh_tempo', $startDate]);
        } elseif ($endDt !== null) {
            $dataProvider->query->andWhere(['<=', 'tagihan.jatuh_tempo', $endDate]);
        }

        $query = (clone $dataProvider->query)->with(['santri.kelas', 'santri.unit']);

        $namaFile = SecurityHelper::sanitizeDownloadFilename("Rekap_Keuangan_Santri_" . date('Ymd_His') . ".xls", "Rekap_Keuangan_Santri.xls");

        header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
        header("Content-Disposition: attachment; filename=\"{$namaFile}\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo "<table border='1'>";
        echo "<tr>
                <th style='background-color:#28a745; color:white;'>No</th>
                <th style='background-color:#28a745; color:white;'>NIS</th>
                <th style='background-color:#28a745; color:white;'>Nama Santri</th>
                <th style='background-color:#28a745; color:white;'>Kelas</th>
                <th style='background-color:#28a745; color:white;'>Unit</th>
                <th style='background-color:#28a745; color:white;'>Jenis Tagihan</th>
                <th style='background-color:#28a745; color:white;'>Jatuh Tempo</th>
                <th style='background-color:#28a745; color:white;'>Status</th>
                <th style='background-color:#28a745; color:white;'>Nominal (Rp)</th>
              </tr>";

        $no = 1;
        $totalNominal = 0;

        foreach ($query->batch(200) as $batch) {
            foreach ($batch as $model) {
                $santri = $model->santri;
                $nama = $santri ? $santri->nama_lengkap : 'Terhapus';
                $nis = $santri ? $santri->nis : '-';
                $kelas = ($santri && isset($santri->kelas)) ? $santri->kelas->nama_kelas : '-';
                $unit = ($santri && isset($santri->unit)) ? $santri->unit->nama_unit : '-';

                echo "<tr>";
                echo "<td>" . $no++ . "</td>";
                echo "<td>" . Html::encode(SecurityHelper::sanitizeExcelCell($nis)) . "</td>";
                echo "<td>" . Html::encode(SecurityHelper::sanitizeExcelCell($nama)) . "</td>";
                echo "<td>" . Html::encode(SecurityHelper::sanitizeExcelCell($kelas)) . "</td>";
                echo "<td>" . Html::encode(SecurityHelper::sanitizeExcelCell($unit)) . "</td>";
                echo "<td>" . Html::encode(SecurityHelper::sanitizeExcelCell($model->jenis_tagihan)) . "</td>";
                echo "<td>" . Html::encode(date('d M Y', strtotime((string)$model->jatuh_tempo))) . "</td>";
                echo "<td>" . Html::encode(SecurityHelper::sanitizeExcelCell($model->status_tagihan)) . "</td>";
                echo "<td>" . (float)$model->nominal . "</td>";
                echo "</tr>";

                $totalNominal += (float)$model->nominal;
            }
        }

        echo "<tr>
                <th colspan='8' style='text-align:right; font-weight:bold;'>TOTAL AKUMULASI (Rp)</th>
                <th style='font-weight:bold;'>" . (float)$totalNominal . "</th>
              </tr>";
        echo "</table>";

        exit;
    }
}

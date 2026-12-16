<?php

namespace backend\controllers;

use Yii;
use common\models\Pembayaran;
use common\models\PembayaranSearch;
use common\models\Tagihan;
use common\models\User;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * PembayaranController implements the CRUD actions for Pembayaran model.
 */
class PembayaranController extends Controller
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
                        [
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $user = Yii::$app->user->identity;
                                return ($user instanceof User) && ($user->isSuperAdmin() || $user->isUnitAdmin() || $user->isBendahara());
                            }
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Memastikan petugas hanya dapat mengakses tagihan/pembayaran milik unitnya (SEC-21).
     */
    private function assertTagihanUnitScope(Tagihan $tagihan): void
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User)) {
            throw new ForbiddenHttpException('Akses ditolak.');
        }
        if ($user->isPusatFinance()) {
            return;
        }
        $unitId = $user->getMappedUnitId();
        if ($unitId === null) {
            return;
        }
        if ($unitId <= 0) {
            throw new ForbiddenHttpException('Akses ditolak: Unit Anda tidak terdefinisi.');
        }
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        if ((int)$unitId === $pesantrenUnitId) {
            $jenis = strtolower((string)$tagihan->jenis_tagihan);
            $isPesantrenBill = (strpos($jenis, 'pondok') !== false || strpos($jenis, 'madin') !== false || strpos($jenis, 'pesantren') !== false || Tagihan::isTopUpJenis($tagihan->jenis_tagihan));
            if ($isPesantrenBill || ($tagihan->santri && (int)$tagihan->santri->unit_id === $unitId)) {
                return;
            }
            throw new ForbiddenHttpException('Akses ditolak: Tagihan ini bukan milik unit Pesantren/Madin.');
        }
        if (!$tagihan->santri || (int)$tagihan->santri->unit_id !== (int)$unitId) {
            throw new ForbiddenHttpException('Akses ditolak: Pembayaran ini bukan milik unit Anda.');
        }
    }

    /**
     * Lists all Pembayaran models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PembayaranSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Pembayaran model.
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
     * Creates a new Pembayaran model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
// =========================================================================
    // 🛒 MESIN KASIR MASSAL (MULTIPLE CHECKOUT)
    // =========================================================================
// =========================================================================
    // 🛒 MESIN KASIR MASSAL (MULTIPLE CHECKOUT)
    // =========================================================================
    public function actionCreate()
    {
        // Pakai namespace lengkap biar nggak error "Class not found"
        $model = new \common\models\Pembayaran();

        if ($this->request->isPost) {
            $postData = $this->request->post('Pembayaran');
            
            // 1. Tangkap Array ID Tagihan yang dicentang dari form
            $tagihanIds = $postData['tagihan_id'] ?? [];
            
            // Filter nilai kosong, deduplikasi, dan urutkan ascending agar lock FOR UPDATE bebas deadlock
            if (!is_array($tagihanIds)) {
                $tagihanIds = [$tagihanIds];
            }
            $tagihanIds = array_values(array_unique(array_filter(array_map('intval', $tagihanIds), static function ($v) {
                return $v > 0;
            })));
            sort($tagihanIds, SORT_NUMERIC);

            // 2. Jika ada yang dicentang, proses transaksinya!
            if (!empty($tagihanIds)) {
                
                // Gunakan Transaksi Database (Pakai \Yii agar tidak error namespace)
                $db = \Yii::$app->db;
                $transaction = $db->beginTransaction();
                try {
                    $totalDuitTerinput = 0;
                    $jumlahResi = 0;

                    foreach ($tagihanIds as $idTagihan) {
                        // HIGH-01: Kunci baris tagihan (FOR UPDATE) SEBELUM mengecek status & sisa tagihan
                        $lockedTagihan = $db->createCommand(
                            'SELECT id, santri_id, nominal, jenis_tagihan, status_tagihan FROM tagihan WHERE id = :id FOR UPDATE',
                            [':id' => (int)$idTagihan]
                        )->queryOne();
                        if (!$lockedTagihan) {
                            continue;
                        }

                        $tagihan = Tagihan::findOne((int)$lockedTagihan['id']);
                        if (!$tagihan) {
                            continue;
                        }
                        // SEC-21: Pastikan tagihan termasuk scope unit petugas
                        $this->assertTagihanUnitScope($tagihan);

                        // Pastikan tagihan statusnya BELUM LUNAS (berdasarkan baris yang sudah dikunci)
                        if ($lockedTagihan['status_tagihan'] !== 'Lunas') {
                            $totalTerbayar = (float)$db->createCommand(
                                'SELECT COALESCE(SUM(nominal_bayar), 0) FROM pembayaran WHERE tagihan_id = :tid AND status_transaksi = :st',
                                [':tid' => (int)$lockedTagihan['id'], ':st' => Pembayaran::STATUS_TRANSAKSI_SUCCESS]
                            )->queryScalar();
                            $sisa = max(0.0, (float)$lockedTagihan['nominal'] - $totalTerbayar);
                            if ($sisa <= 0) {
                                $tagihan->updateStatusBayar();
                                continue;
                            }

                            // A. BIKIN RESI PEMBAYARAN SATU-SATU (LOG TRANSAKSI)
                            $newLog = new Pembayaran();
                            $newLog->tagihan_id = $tagihan->id;
                            $newLog->order_id = 'KASIR-' . date('YmdHis') . '-' . $tagihan->id . '-' . random_int(10, 99);
                            $newLog->metode_pembayaran = $postData['metode_pembayaran'] ?? 'Kasir / Tunai';
                            $newLog->status_transaksi  = 'Success';
                            $newLog->waktu_bayar       = !empty($postData['waktu_bayar']) ? $postData['waktu_bayar'] : date('Y-m-d H:i:s');
                            $newLog->nominal_bayar     = $sisa;
                            if (!$newLog->save()) {
                                throw new \RuntimeException('Gagal menyimpan log pembayaran.');
                            }

                            // B. UPDATE STATUS TAGIHAN SECARA OTOMATIS
                            $tagihan->updateStatusBayar();

                            // C. JIKA TOP-UP, TAMBAHKAN KE SALDO UANG SAKU DENGAN ROW LOCK (SEC-15)
                            if (Tagihan::isTopUpJenis($tagihan->jenis_tagihan)) {
                                $santriRow = Yii::$app->db->createCommand(
                                    'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                                    [':sid' => (int)$tagihan->santri_id]
                                )->queryOne();
                                if ($santriRow) {
                                    $newSaldo = (int)$santriRow['saldo_uang_saku'] + (int)round($sisa);
                                    Yii::$app->db->createCommand()->update(
                                        'santri',
                                        ['saldo_uang_saku' => $newSaldo],
                                        ['id' => (int)$santriRow['id']]
                                    )->execute();

                                    $mutasi = new \common\models\RiwayatUangSaku();
                                    $mutasi->santri_id = (int)$santriRow['id'];
                                    $mutasi->jenis_transaksi = 'Masuk';
                                    $mutasi->nominal = (int)round($sisa);
                                    $mutasi->keterangan = 'Top-Up Kasir (Resi: ' . $newLog->order_id . ')';
                                    $mutasi->created_at = date('Y-m-d H:i:s');
                                    $mutasi->save(false);
                                }
                            }

                            $totalDuitTerinput += $sisa;
                            $jumlahResi++;
                        }
                    }

                    $transaction->commit();

                    if ($jumlahResi > 0) {
                        Yii::$app->session->setFlash('success', "🚀 Berhasil melunasi {$jumlahResi} tagihan sekaligus dengan total penerimaan kas Rp " . number_format($totalDuitTerinput, 0, ',', '.'));
                        return $this->redirect(['index']);
                    } else {
                        Yii::$app->session->setFlash('warning', "Semua tagihan yang dipilih ternyata sudah lunas sebelumnya.");
                    }

                } catch (ForbiddenHttpException $e) {
                    $transaction->rollBack();
                    throw $e;
                } catch (\Throwable $e) {
                    $transaction->rollBack();
                    Yii::error('Gagal memproses pembayaran massal: ' . $e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', 'Gagal memproses transaksi pembayaran. Silakan periksa data lalu coba lagi.');
                }
            } else {
                Yii::$app->session->setFlash('error', 'Gagal: Harap centang minimal satu tagihan!');
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Pembayaran model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $origTagihanId = (int)$model->tagihan_id;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // SEC-21: Cegah pemindahan pembayaran ke tagihan lintas unit
            if ((int)$model->tagihan_id !== $origTagihanId) {
                $targetTagihan = Tagihan::findOne((int)$model->tagihan_id);
                if (!$targetTagihan) {
                    $model->addError('tagihan_id', 'Tagihan tujuan tidak ditemukan.');
                    return $this->render('update', ['model' => $model]);
                }
                $this->assertTagihanUnitScope($targetTagihan);
            }

            if ((float)$model->nominal_bayar <= 0) {
                $model->addError('nominal_bayar', 'Nominal pembayaran harus lebih besar dari Rp 0.');
                return $this->render('update', ['model' => $model]);
            }

            if (!$model->validate()) {
                return $this->render('update', ['model' => $model]);
            }

            $db = Yii::$app->db;
            $transaction = $db->beginTransaction();
            try {
                // SEC-15: Lock baris pembayaran untuk membaca status & nominal sebelumnya secara atomik
                $lockedRow = $db->createCommand(
                    'SELECT id, tagihan_id, status_transaksi, nominal_bayar, metode_pembayaran, waktu_bayar FROM pembayaran WHERE id = :id FOR UPDATE',
                    [':id' => (int)$model->id]
                )->queryOne();
                $oldStatus = (string)($lockedRow['status_transaksi'] ?? $model->getOldAttribute('status_transaksi'));
                $oldNominal = (float)($lockedRow['nominal_bayar'] ?? $model->getOldAttribute('nominal_bayar'));
                $oldTagihanId = (int)($lockedRow['tagihan_id'] ?? $origTagihanId);

                $oldTagihan = Tagihan::findOne($oldTagihanId);
                $newTagihan = ((int)$model->tagihan_id === $oldTagihanId) ? $oldTagihan : Tagihan::findOne((int)$model->tagihan_id);

                // Jika tagihan lama adalah Top-Up yang sudah Success dan tagihan_id diubah, tolak agar saldo tidak inkonsisten
                if ($oldTagihan && (int)$model->tagihan_id !== $oldTagihanId && $oldStatus === 'Success' && Tagihan::isTopUpJenis($oldTagihan->jenis_tagihan)) {
                    $transaction->rollBack();
                    $model->addError('tagihan_id', 'Tagihan Top-Up yang sudah berstatus Success tidak dapat dipindahkan ke tagihan lain.');
                    return $this->render('update', ['model' => $model]);
                }

                if (!$model->save(false)) {
                    throw new \RuntimeException('Gagal menyimpan pembaruan pembayaran.');
                }

                // Recalculate status pada tagihan lama jika tagihan_id berubah
                if ($oldTagihan && (int)$model->tagihan_id !== $oldTagihanId) {
                    $oldTagihan->updateStatusBayar(true);
                }

                if ($newTagihan) {
                    $newTagihan->updateStatusBayar(true);

                    if (Tagihan::isTopUpJenis($newTagihan->jenis_tagihan)) {
                        $santriRow = $db->createCommand(
                            'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                            [':sid' => (int)$newTagihan->santri_id]
                        )->queryOne();

                        if ($santriRow) {
                            $currentSaldo = (int)$santriRow['saldo_uang_saku'];
                            $nominalBaru = (int)round((float)$model->nominal_bayar);
                            $nominalLama = (int)round($oldNominal);

                            if ($model->status_transaksi === 'Success' && $oldStatus !== 'Success') {
                                $db->createCommand()->update('santri', ['saldo_uang_saku' => $currentSaldo + $nominalBaru], ['id' => (int)$santriRow['id']])->execute();

                                $mutasi = new \common\models\RiwayatUangSaku();
                                $mutasi->santri_id = (int)$santriRow['id'];
                                $mutasi->jenis_transaksi = 'Masuk';
                                $mutasi->nominal = $nominalBaru;
                                $mutasi->keterangan = 'Top-Up divalidasi Admin (Resi: ' . $model->order_id . ')';
                                $mutasi->created_at = date('Y-m-d H:i:s');
                                $mutasi->save(false);
                            } elseif ($oldStatus === 'Success' && $model->status_transaksi !== 'Success') {
                                if ($currentSaldo < $nominalLama) {
                                    $transaction->rollBack();
                                    Yii::$app->session->setFlash('error', '❌ Pembatalan Top-Up ditolak: Saldo uang saku santri (Rp ' . number_format($currentSaldo, 0, ',', '.') . ') lebih kecil dari nominal Top-Up (Rp ' . number_format($nominalLama, 0, ',', '.') . ') karena sebagian dana sudah dibelanjakan.');
                                    return $this->redirect(['update', 'id' => $model->id]);
                                }
                                $db->createCommand()->update('santri', ['saldo_uang_saku' => $currentSaldo - $nominalLama], ['id' => (int)$santriRow['id']])->execute();

                                $mutasi = new \common\models\RiwayatUangSaku();
                                $mutasi->santri_id = (int)$santriRow['id'];
                                $mutasi->jenis_transaksi = 'Keluar';
                                $mutasi->nominal = $nominalLama;
                                $mutasi->keterangan = 'Pembatalan Transaksi oleh Admin (Resi: ' . $model->order_id . ')';
                                $mutasi->created_at = date('Y-m-d H:i:s');
                                $mutasi->save(false);
                            } elseif ($oldStatus === 'Success' && $model->status_transaksi === 'Success' && $nominalBaru !== $nominalLama) {
                                // Nominal diubah saat status tetap Success -> sesuaikan saldo dengan delta secara aman
                                $delta = $nominalBaru - $nominalLama;
                                if ($delta < 0 && $currentSaldo < abs($delta)) {
                                    $transaction->rollBack();
                                    Yii::$app->session->setFlash('error', '❌ Pengurangan nominal Top-Up ditolak: Saldo santri saat ini (Rp ' . number_format($currentSaldo, 0, ',', '.') . ') tidak mencukupi untuk selisih pengurangan Rp ' . number_format(abs($delta), 0, ',', '.') . '.');
                                    return $this->redirect(['update', 'id' => $model->id]);
                                }
                                $db->createCommand()->update('santri', ['saldo_uang_saku' => $currentSaldo + $delta], ['id' => (int)$santriRow['id']])->execute();

                                $mutasi = new \common\models\RiwayatUangSaku();
                                $mutasi->santri_id = (int)$santriRow['id'];
                                $mutasi->jenis_transaksi = $delta > 0 ? 'Masuk' : 'Keluar';
                                $mutasi->nominal = abs($delta);
                                $mutasi->keterangan = 'Koreksi Nominal Top-Up oleh Admin (Resi: ' . $model->order_id . ')';
                                $mutasi->created_at = date('Y-m-d H:i:s');
                                $mutasi->save(false);
                            }
                        }
                    }
                }

                \common\models\AuditLog::record(
                    'pembayaran_update',
                    Pembayaran::class,
                    $model->id,
                    [
                        'tagihan_id' => $oldTagihanId,
                        'nominal_bayar' => $oldNominal,
                        'status_transaksi' => $oldStatus,
                        'metode_pembayaran' => $lockedRow['metode_pembayaran'] ?? null,
                    ],
                    [
                        'tagihan_id' => (int)$model->tagihan_id,
                        'nominal_bayar' => (float)$model->nominal_bayar,
                        'status_transaksi' => $model->status_transaksi,
                        'metode_pembayaran' => $model->metode_pembayaran,
                    ]
                );

                $transaction->commit();
                return $this->redirect(['view', 'id' => $model->id]);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal update pembayaran #' . $id . ': ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat memperbarui data pembayaran.');
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Pembayaran model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();

        try {
            $lockedRow = $db->createCommand(
                'SELECT id, tagihan_id, order_id, nominal_bayar, status_transaksi FROM pembayaran WHERE id = :id FOR UPDATE',
                [':id' => (int)$model->id]
            )->queryOne();

            if (!$lockedRow) {
                $transaction->rollBack();
                throw new NotFoundHttpException('Data pembayaran tidak ditemukan.');
            }

            $tagihanId = (int)$lockedRow['tagihan_id'];
            $orderId = (string)($lockedRow['order_id'] ?? $id);
            $nominalBayar = (int)round((float)$lockedRow['nominal_bayar']);
            $statusBayar = (string)$lockedRow['status_transaksi'];

            if ($statusBayar === 'Success' && $tagihanId > 0) {
                $tagihan = Tagihan::findOne($tagihanId);
                if ($tagihan && Tagihan::isTopUpJenis($tagihan->jenis_tagihan) && $nominalBayar > 0) {
                    $santriRow = $db->createCommand(
                        'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                        [':sid' => (int)$tagihan->santri_id]
                    )->queryOne();
                    if ($santriRow) {
                        $currentSaldo = (int)$santriRow['saldo_uang_saku'];
                        if ($currentSaldo < $nominalBayar) {
                            $transaction->rollBack();
                            Yii::$app->session->setFlash(
                                'error',
                                '❌ Pembayaran Top-Up (' . Html::encode($orderId) . ') tidak dapat dihapus karena saldo uang saku santri sudah terpakai (Saldo saat ini: Rp '
                                . number_format($currentSaldo, 0, ',', '.') . ', Nominal Top-Up: Rp ' . number_format($nominalBayar, 0, ',', '.') . ').'
                            );
                            return $this->redirect(['index']);
                        }
                        $newSaldo = $currentSaldo - $nominalBayar;
                        $db->createCommand()->update('santri', ['saldo_uang_saku' => $newSaldo], ['id' => (int)$santriRow['id']])->execute();

                        $mutasi = new \common\models\RiwayatUangSaku();
                        $mutasi->santri_id = (int)$santriRow['id'];
                        $mutasi->jenis_transaksi = 'Keluar';
                        $mutasi->nominal = $nominalBayar;
                        $mutasi->keterangan = 'Penyesuaian: Transaksi Pembayaran Dihapus Admin (Resi: ' . $orderId . ')';
                        $mutasi->created_at = date('Y-m-d H:i:s');
                        $mutasi->save(false);
                    }
                }
            }

            $model->delete();

            if ($tagihanId > 0) {
                $tagihan = Tagihan::findOne($tagihanId);
                if ($tagihan) {
                    $tagihan->updateStatusBayar(true);
                }
            }

            \common\models\AuditLog::record('pembayaran_delete', Pembayaran::class, $id, $lockedRow, null);

            $transaction->commit();
            Yii::$app->session->setFlash('success', "✅ Data transaksi pembayaran (" . Html::encode($orderId) . ") berhasil dihapus.");
        } catch (\yii\db\IntegrityException $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', "❌ Pembayaran tidak dapat dihapus karena masih terkait dengan data tagihan.");
        } catch (NotFoundHttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error('Gagal menghapus pembayaran #' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus data pembayaran. Silakan periksa log sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Pembayaran model based on its primary key value & enforces unit isolation (SEC-21).
     * @param int $id ID
     * @return Pembayaran the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException if outside actor's unit
     */
    protected function findModel($id)
    {
        if (($model = Pembayaran::findOne(['id' => $id])) !== null) {
            if ($model->tagihan) {
                $this->assertTagihanUnitScope($model->tagihan);
            } else {
                // Fail-closed: non-Pusat users cannot access orphan pembayaran records without a tagihan
                $user = Yii::$app->user->identity;
                if (!($user instanceof User) || !$user->isPusatFinance()) {
                    throw new ForbiddenHttpException('Akses ditolak: Data tagihan terkait tidak valid atau berada di luar wewenang unit Anda.');
                }
            }
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}

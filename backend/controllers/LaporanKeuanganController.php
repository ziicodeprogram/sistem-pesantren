<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\User;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

class LaporanKeuanganController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['tarik-dana'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return ($user instanceof User) && $user->isPusatFinance();
                        },
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return ($user instanceof User) && ($user->isSuperAdmin() || $user->isUnitAdmin() || $user->isBendahara());
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'tarik-dana' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Normalisasi definisi unit pendidikan dari database secara dinamis (MTs, MA, Madin, PAUD, MI, Kuliah, dst.)
     * Tanpa salah mencocokkan "MADRASAH" ke "MA".
     *
     * @return array<string, array{id: int, key: string, label: string, nama_unit: string, is_pesantren: bool, aliases: string[]}>
     */
    private function getUnitCatalog(): array
    {
        $pesantrenId = User::resolvePesantrenUnitId();
        $units = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        $catalog = [];

        foreach ($units as $u) {
            $nama = trim((string)$u->nama_unit);
            $upper = strtoupper($nama);
            $isPesantren = ((int)$u->id === $pesantrenId)
                || strpos($upper, 'MADIN') !== false
                || strpos($upper, 'DINIYAH') !== false
                || strpos($upper, 'PONDOK') !== false
                || strpos($upper, 'PESANTREN') !== false;

            if ($isPesantren) {
                $key = 'Madin';
                $label = 'Madin / Pesantren';
                $aliases = array_values(array_unique(['Madin', $nama]));
            } elseif (preg_match('/\bMTS\b/i', $nama)) {
                $key = 'MTs';
                $label = $nama;
                $aliases = array_values(array_unique(['MTs', $nama]));
            } elseif (preg_match('/\bMA\b/i', $nama)) {
                $key = 'MA';
                $label = $nama;
                $aliases = array_values(array_unique(['MA', $nama]));
            } else {
                $key = $nama;
                $label = $nama;
                $aliases = [$nama];
            }

            $catalog[$key] = [
                'id' => (int)$u->id,
                'key' => $key,
                'label' => $label,
                'nama_unit' => $nama,
                'is_pesantren' => $isPesantren,
                'aliases' => $aliases,
            ];
        }

        return $catalog;
    }

    /**
     * Kondisi SQL PostgreSQL-safe untuk memisahkan Top-Up / Uang Saku & tagihan Madin vs Sekolah Formal.
     */
    private function getSqlConditions(int $pesantrenId): array
    {
        $condIsTopUp = [
            'or',
            ['ilike', 't.jenis_tagihan', 'top'],
            ['ilike', 't.jenis_tagihan', 'saku'],
            ['ilike', 't.jenis_tagihan', 'saldo'],
            ['ilike', 't.jenis_tagihan', 'deposit'],
        ];
        $condNotTopUp = [
            'and',
            ['not ilike', 't.jenis_tagihan', 'top'],
            ['not ilike', 't.jenis_tagihan', 'saku'],
            ['not ilike', 't.jenis_tagihan', 'saldo'],
            ['not ilike', 't.jenis_tagihan', 'deposit'],
        ];
        $condMadinOwn = [
            'and',
            $condNotTopUp,
            [
                'or',
                ['s.unit_id' => $pesantrenId],
                ['ilike', 't.jenis_tagihan', 'madin'],
                ['ilike', 't.jenis_tagihan', 'pondok'],
                ['ilike', 't.jenis_tagihan', 'pesantren'],
                ['ilike', 't.jenis_tagihan', 'diniyah'],
                ['ilike', 't.jenis_tagihan', 'asrama'],
            ],
        ];
        $condNotMadinOrTopUp = [
            'and',
            $condNotTopUp,
            ['not ilike', 't.jenis_tagihan', 'madin'],
            ['not ilike', 't.jenis_tagihan', 'pondok'],
            ['not ilike', 't.jenis_tagihan', 'pesantren'],
            ['not ilike', 't.jenis_tagihan', 'diniyah'],
            ['not ilike', 't.jenis_tagihan', 'asrama'],
        ];

        return [
            'isTopUp' => $condIsTopUp,
            'notTopUp' => $condNotTopUp,
            'madinOwn' => $condMadinOwn,
            'notMadinOrTopUp' => $condNotMadinOrTopUp,
            'tunai' => new \yii\db\Expression("COALESCE(p.metode_pembayaran, '') ILIKE '%tunai%'"),
            'bank' => new \yii\db\Expression("COALESCE(p.metode_pembayaran, '') NOT ILIKE '%tunai%'"),
        ];
    }

    /**
     * Resolves financial unit label with fail-closed isolation for non-pusat actors.
     * @return array{isPusat: bool, unitAktif: string, unitId: ?int}
     */
    private function resolveScope(): array
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User)) {
            throw new ForbiddenHttpException('Akses ditolak.');
        }
        if ($user->isPusatFinance()) {
            return ['isPusat' => true, 'unitAktif' => '', 'unitId' => null];
        }
        $unitId = $user->getMappedUnitId();
        $pesantrenId = User::resolvePesantrenUnitId();
        $role = $user->getRoleLower();
        $catalog = $this->getUnitCatalog();

        if ($unitId === $pesantrenId || strpos($role, 'madin') !== false || strpos($role, 'pondok') !== false) {
            return ['isPusat' => false, 'unitAktif' => 'Madin', 'unitId' => $pesantrenId];
        }
        foreach ($catalog as $key => $meta) {
            if ($unitId > 0 && (int)$meta['id'] === (int)$unitId) {
                return ['isPusat' => false, 'unitAktif' => $key, 'unitId' => (int)$meta['id']];
            }
        }
        throw new ForbiddenHttpException('Akses ditolak: Unit keuangan Anda tidak terdefinisi.');
    }

    /**
     * Hitung seluruh agregat keuangan (per-unit, kantin, eksternal, pengeluaran, distribusi, dana amanah)
     * menggunakan SQL SUM()/GROUP BY — tanpa full-table PHP loop dan memisahkan Dana Amanah dari Kekayaan Yayasan.
     */
    private function buildReportData(string $startDate, string $endDate, bool $isPusat, string $unitAktif): array
    {
        $pesantrenId = User::resolvePesantrenUnitId();
        $catalog = $this->getUnitCatalog();
        $cond = $this->getSqlConditions($pesantrenId);
        $hasRange = ($startDate !== '' && $endDate !== '');

        // Map alias lowercase -> canonical unit key
        $aliasToKey = [];
        foreach ($catalog as $key => $meta) {
            foreach ($meta['aliases'] as $al) {
                $aliasToKey[strtolower(trim($al))] = $key;
            }
        }

        // Inisialisasi struktur laporan per unit (dinamis untuk semua unit)
        $unitReports = [];
        foreach ($catalog as $key => $meta) {
            $unitReports[$key] = [
                'id' => $meta['id'],
                'key' => $key,
                'label' => $meta['label'],
                'nama_unit' => $meta['nama_unit'],
                'is_pesantren' => $meta['is_pesantren'],
                'bank' => 0.0,
                'tunai' => 0.0,
                'eks' => 0.0,
                'keluar' => 0.0,
                'out' => 0.0,
            ];
        }

        // 1. AGREGASI PEMBAYARAN INTERNAL PER UNIT (SINGLE SQL SUM CASE — EXCLUDE TOP-UP)
        foreach ($catalog as $key => $meta) {
            if (!$isPusat && $key !== $unitAktif) {
                continue;
            }
            $qUnitPay = (new \yii\db\Query())
                ->select([
                    'bank_total' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN COALESCE(p.metode_pembayaran, '') NOT ILIKE '%tunai%' THEN p.nominal_bayar ELSE 0 END), 0)"),
                    'tunai_total' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN COALESCE(p.metode_pembayaran, '') ILIKE '%tunai%' THEN p.nominal_bayar ELSE 0 END), 0)"),
                ])
                ->from('pembayaran p')
                ->innerJoin('tagihan t', 't.id = p.tagihan_id')
                ->innerJoin('santri s', 's.id = t.santri_id')
                ->where(['p.status_transaksi' => 'Success'])
                ->andWhere($meta['is_pesantren'] ? $cond['madinOwn'] : ['and', ['s.unit_id' => $meta['id']], $cond['notMadinOrTopUp']]);

            if ($hasRange) {
                $qUnitPay->andWhere(['between', 'p.waktu_bayar', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            }
            $payRow = $qUnitPay->one();
            $unitReports[$key]['bank'] = (float)($payRow['bank_total'] ?? 0);
            $unitReports[$key]['tunai'] = (float)($payRow['tunai_total'] ?? 0);
        }

        // 2. HITUNG KANTIN & DANA AMANAH (SQL GROUP BY — NO FULL-TABLE LOOP)
        $daftarKantin = \common\models\Kantin::find()->orderBy(['id' => SORT_ASC])->all();
        $daftarKantinData = [];
        $kantinById = [];
        $kantinByNameLower = [];
        foreach ($daftarKantin as $k) {
            $daftarKantinData[$k->id] = [
                'id' => (int)$k->id,
                'nama' => (string)$k->nama_kantin,
                'masuk' => 0.0,
                'keluar' => 0.0,
                'sisa' => 0.0,
                'user_id' => $k->user_id ? (int)$k->user_id : null,
            ];
            $kantinById[(int)$k->id] = (int)$k->id;
            $kantinByNameLower[strtolower(trim((string)$k->nama_kantin))] = (int)$k->id;
        }

        $totalJajan = 0.0;
        $masukKantinLama = 0.0;
        $totalTopUp = 0.0;
        $titipanSantri = 0.0;

        if ($isPusat || $unitAktif === 'Madin') {
            $qJajanAgg = (new \yii\db\Query())
                ->select([
                    'kantin_id',
                    'ket_lower' => new \yii\db\Expression("LOWER(COALESCE(keterangan, ''))"),
                    'total' => new \yii\db\Expression('COALESCE(SUM(nominal), 0)'),
                ])
                ->from('riwayat_uang_saku')
                ->where(['jenis_transaksi' => 'Keluar'])
                ->groupBy(['kantin_id', new \yii\db\Expression("LOWER(COALESCE(keterangan, ''))")]);
            if ($hasRange) {
                $qJajanAgg->andWhere(['between', 'created_at', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            }
            foreach ($qJajanAgg->all() as $jRow) {
                $nom = (float)$jRow['total'];
                $totalJajan += $nom;
                $kId = $jRow['kantin_id'] !== null ? (int)$jRow['kantin_id'] : null;
                $ket = (string)$jRow['ket_lower'];

                $matchedId = null;
                if ($kId !== null && isset($kantinById[$kId])) {
                    $matchedId = $kId;
                } else {
                    foreach ($daftarKantinData as $kIdx => $kVal) {
                        if (
                            ($kId !== null && $kVal['user_id'] !== null && $kId === $kVal['user_id'])
                            || ($kVal['nama'] !== '' && strpos($ket, strtolower($kVal['nama'])) !== false)
                        ) {
                            $matchedId = $kIdx;
                            break;
                        }
                    }
                }

                if ($matchedId !== null) {
                    $daftarKantinData[$matchedId]['masuk'] += $nom;
                } elseif (strpos($ket, 'tarik tunai') === false && strpos($ket, 'bank mini') === false) {
                    $masukKantinLama += $nom;
                }
            }

            $qTopUp = (new \yii\db\Query())
                ->from('pembayaran p')
                ->innerJoin('tagihan t', 't.id = p.tagihan_id')
                ->where(['p.status_transaksi' => 'Success'])
                ->andWhere($cond['isTopUp']);
            if ($hasRange) {
                $qTopUp->andWhere(['between', 'p.waktu_bayar', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            }
            $totalTopUp = (float)($qTopUp->sum('p.nominal_bayar') ?: 0);
            $titipanSantri = max(0.0, $totalTopUp - $totalJajan);
        } else {
            $daftarKantinData = [];
        }

        // 3. HITUNG DISTRIBUSI DANA (SQL GROUP BY)
        $qKeluar = (new \yii\db\Query())
            ->select(['kategori_unit', 'total' => new \yii\db\Expression('COALESCE(SUM(nominal), 0)')])
            ->from('distribusi_dana')
            ->groupBy('kategori_unit');
        if ($hasRange) {
            $qKeluar->andWhere(['between', 'tanggal', $startDate, $endDate]);
        }

        $totalDistribusiUnit = 0.0;
        $totalDistribusiKantin = 0.0;
        $keluarLainnya = 0.0;

        foreach ($qKeluar->all() as $dRow) {
            $kUnit = trim((string)($dRow['kategori_unit'] ?? ''));
            $kLower = strtolower($kUnit);
            $nom = (float)$dRow['total'];

            if (isset($aliasToKey[$kLower])) {
                $canonKey = $aliasToKey[$kLower];
                if ($isPusat || $canonKey === $unitAktif) {
                    $unitReports[$canonKey]['keluar'] += $nom;
                    $totalDistribusiUnit += $nom;
                }
            } elseif (isset($kantinByNameLower[$kLower])) {
                $kIdx = $kantinByNameLower[$kLower];
                if (isset($daftarKantinData[$kIdx])) {
                    $daftarKantinData[$kIdx]['keluar'] += $nom;
                }
                if ($isPusat) {
                    $totalDistribusiKantin += $nom;
                }
            } elseif ($isPusat) {
                if (stripos($kUnit, 'kantin') !== false) {
                    $totalDistribusiKantin += $nom;
                } else {
                    $keluarLainnya += $nom;
                }
            }
        }

        foreach ($daftarKantinData as $kIdx => $kVal) {
            $daftarKantinData[$kIdx]['sisa'] = $kVal['masuk'] - $kVal['keluar'];
        }

        // 4. HITUNG PENGELUARAN KAS (SQL GROUP BY)
        $qOut = (new \yii\db\Query())
            ->select(['kategori_unit', 'total' => new \yii\db\Expression('COALESCE(SUM(nominal), 0)')])
            ->from('pengeluaran_kas')
            ->groupBy('kategori_unit');
        if ($hasRange) {
            $qOut->andWhere(['between', 'tanggal', $startDate, $endDate]);
        }
        $outPusat = 0.0;
        foreach ($qOut->all() as $oRow) {
            $kLower = strtolower(trim((string)($oRow['kategori_unit'] ?? '')));
            $nom = (float)$oRow['total'];
            if (isset($aliasToKey[$kLower])) {
                $canonKey = $aliasToKey[$kLower];
                if ($isPusat || $canonKey === $unitAktif) {
                    $unitReports[$canonKey]['out'] += $nom;
                }
            } elseif ($isPusat) {
                $outPusat += $nom;
            }
        }

        // 5. HITUNG PEMASUKAN EKSTERNAL (SQL GROUP BY)
        $qEks = (new \yii\db\Query())
            ->select(['kategori_unit', 'total' => new \yii\db\Expression('COALESCE(SUM(nominal), 0)')])
            ->from('pemasukan_eksternal')
            ->groupBy('kategori_unit');
        if ($hasRange) {
            $qEks->andWhere(['between', 'tanggal', $startDate, $endDate]);
        }
        $eksPusat = 0.0;
        $masukEksternal = 0.0;
        foreach ($qEks->all() as $eRow) {
            $kLower = strtolower(trim((string)($eRow['kategori_unit'] ?? '')));
            $nom = (float)$eRow['total'];
            if (isset($aliasToKey[$kLower])) {
                $canonKey = $aliasToKey[$kLower];
                if ($isPusat || $canonKey === $unitAktif) {
                    $unitReports[$canonKey]['eks'] += $nom;
                    $masukEksternal += $nom;
                }
            } elseif ($isPusat) {
                $eksPusat += $nom;
                $masukEksternal += $nom;
            }
        }

        // Jika non-pusat, hanya ekspos unit miliknya
        if (!$isPusat) {
            $unitReports = isset($unitReports[$unitAktif]) ? [$unitAktif => $unitReports[$unitAktif]] : [];
            $outPusat = 0.0;
            $eksPusat = 0.0;
            $keluarLainnya = 0.0;
            $totalDistribusiKantin = 0.0;
        }

        // Saldo Dana Amanah aktif (akumulasi saldo_uang_saku santri saat ini)
        $danaAmanahAktif = $isPusat
            ? (float)((new \yii\db\Query())->from('santri')->where(['>', 'saldo_uang_saku', 0])->sum('saldo_uang_saku') ?: 0)
            : 0.0;

        return [
            'unitReports' => $unitReports,
            'daftarKantinData' => $daftarKantinData,
            'outPusat' => $outPusat,
            'eksPusat' => $eksPusat,
            'masukEksternal' => $masukEksternal,
            'totalDistribusiUnit' => $totalDistribusiUnit,
            'totalDistribusiKantin' => $totalDistribusiKantin,
            'keluarLainnya' => $keluarLainnya,
            'totalKeluar' => $totalDistribusiUnit + $keluarLainnya,
            'totalTopUp' => $totalTopUp,
            'totalJajan' => $totalJajan,
            'titipanSantri' => $titipanSantri,
            'danaAmanahAktif' => $danaAmanahAktif,
            'masukKantinLama' => $masukKantinLama,
        ];
    }

    /**
     * Validasi ketat string tanggal format Y-m-d agar PostgreSQL tidak melempar 500 Invalid datetime format.
     *
     * @return array{date: string, valid: bool}
     */
    private function parseValidDate(?string $value, string $fallback): array
    {
        if ($value === null) {
            return ['date' => $fallback, 'valid' => true];
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return ['date' => $fallback, 'valid' => true];
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $trimmed);
        if ($dt && $dt->format('Y-m-d') === $trimmed) {
            return ['date' => $trimmed, 'valid' => true];
        }
        return ['date' => $fallback, 'valid' => false];
    }

    public function actionIndex()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $scope['unitAktif'];

        $defaultStart = date('Y-m-01');
        $defaultEnd   = date('Y-m-t');
        $rawStart = Yii::$app->request->get('start_date');
        $rawEnd   = Yii::$app->request->get('end_date');

        $parsedStart = $this->parseValidDate(is_string($rawStart) ? $rawStart : null, $defaultStart);
        $parsedEnd   = $this->parseValidDate(is_string($rawEnd) ? $rawEnd : null, $defaultEnd);
        $startDate   = $parsedStart['date'];
        $endDate     = $parsedEnd['date'];

        if (!$parsedStart['valid'] || !$parsedEnd['valid']) {
            Yii::$app->session->setFlash('warning', 'Format tanggal filter tidak valid. Sistem otomatis menampilkan periode bulan ini.');
        } elseif ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
            Yii::$app->session->setFlash('warning', 'Rentang tanggal disesuaikan otomatis karena tanggal awal lebih besar dari tanggal akhir.');
        }

        $report = $this->buildReportData($startDate, $endDate, $isPusat, $unitAktif);

        return $this->render('index', array_merge([
            'isPusat' => $isPusat,
            'unitAktif' => $unitAktif,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ], $report));
    }

    public function actionTarikDana()
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User) || !$user->isPusatFinance()) {
            throw new ForbiddenHttpException('Hanya Super Admin / Bendahara Pusat yang berhak mencairkan dana distribusi.');
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $unit = trim((string)($post['kategori_unit'] ?? ''));
            $nominalTarik = (float)str_replace(['Rp', '.', ' ', ','], '', (string)($post['nominal'] ?? '0'));
            $keterangan = trim((string)($post['keterangan'] ?? ''));

            $startDate = Yii::$app->request->post('start_date_filter', date('Y-m-01'));
            $endDate   = Yii::$app->request->post('end_date_filter', date('Y-m-t'));

            // SEC-15: Validasi nominal wajib > 0 dan unit valid
            if ($unit === '' || $nominalTarik <= 0) {
                Yii::$app->session->setFlash('error', '🛑 Nominal pencairan harus lebih besar dari Rp 0 dan unit tujuan wajib dipilih.');
                return $this->redirect(['index', 'start_date' => $startDate, 'end_date' => $endDate]);
            }

            $db = Yii::$app->db;
            $transaction = $db->beginTransaction();
            try {
                // SEC-15: Advisory lock per unit agar 2 pencairan paralel tidak bisa melebihi saldo jatah
                if ($db->driverName === 'pgsql') {
                    $db->createCommand("SELECT pg_advisory_xact_lock(hashtext(:lockKey))", [':lockKey' => 'distribusi_dana:' . strtolower($unit)])->execute();
                }

                $pesantrenUnitId = User::resolvePesantrenUnitId();
                $catalog = $this->getUnitCatalog();
                $cond = $this->getSqlConditions($pesantrenUnitId);

                // Cari apakah target adalah salah satu unit pendidikan dinamis (MTs, MA, Madin, PAUD, MI, Kuliah, dst.)
                $matchedUnitMeta = null;
                foreach ($catalog as $key => $meta) {
                    foreach ($meta['aliases'] as $al) {
                        if (strcasecmp($unit, $al) === 0) {
                            $matchedUnitMeta = $meta;
                            $unit = $key; // Normalisasi ke key kanonik
                            break 2;
                        }
                    }
                }

                $masukBank = 0.0;
                $keluarAliases = [$unit];

                // MED-04: Hitung saldo bank kumulatif sepanjang waktu (all-time) di dalam advisory lock
                // PENTING: Top-Up / Uang Saku DIKELUARKAN dari saldo bank Madin agar tidak bisa ditarik ganda ke Madin & Kantin!
                if ($matchedUnitMeta !== null) {
                    $queryMasuk = (new \yii\db\Query())
                        ->from('pembayaran p')
                        ->innerJoin('tagihan t', 't.id = p.tagihan_id')
                        ->innerJoin('santri s', 's.id = t.santri_id')
                        ->where(['p.status_transaksi' => 'Success'])
                        ->andWhere($cond['bank'])
                        ->andWhere($matchedUnitMeta['is_pesantren']
                            ? $cond['madinOwn']
                            : ['and', ['s.unit_id' => $matchedUnitMeta['id']], $cond['notMadinOrTopUp']]);

                    $masukBank = (float)($queryMasuk->sum('p.nominal_bayar') ?: 0);
                    $keluarAliases = $matchedUnitMeta['aliases'];
                } elseif (stripos($unit, 'kantin') !== false || \common\models\Kantin::find()->where(['ilike', 'nama_kantin', $unit])->exists()) {
                    $queryJajan = (new \yii\db\Query())
                        ->from('riwayat_uang_saku')
                        ->where(['jenis_transaksi' => 'Keluar'])
                        ->andWhere(['not ilike', 'keterangan', 'tarik tunai'])
                        ->andWhere(['not ilike', 'keterangan', 'bank mini']);

                    $kantinItem = \common\models\Kantin::find()->where(['ilike', 'nama_kantin', $unit])->one();
                    if ($kantinItem) {
                        $unit = (string)$kantinItem->nama_kantin;
                        $kantinIds = array_values(array_unique(array_filter([(int)$kantinItem->id, $kantinItem->user_id ? (int)$kantinItem->user_id : null])));
                        $queryJajan->andWhere([
                            'or',
                            ['kantin_id' => $kantinIds],
                            ['ilike', 'keterangan', $unit],
                        ]);
                        $keluarAliases = [$unit];
                    } else {
                        $queryJajan->andWhere(['ilike', 'keterangan', $unit]);
                    }
                    $masukBank = (float)($queryJajan->sum('nominal') ?: 0);
                } else {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '🛑 Unit distribusi tidak dikenali.');
                    return $this->redirect(['index', 'start_date' => $startDate, 'end_date' => $endDate]);
                }

                $keluar = (float)((new \yii\db\Query())
                    ->from('distribusi_dana')
                    ->where(['kategori_unit' => $keluarAliases])
                    ->sum('nominal') ?: 0);

                $sisaJatahMaksimal = $masukBank - $keluar;
                if ($nominalTarik > $sisaJatahMaksimal) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '🛑 <b>TRANSAKSI DITOLAK:</b> Nominal pencairan (Rp ' . number_format($nominalTarik, 0, ',', '.') . ') melebihi saldo akumulatif <b>Saldo Bank</b> milik <b>' . Html::encode($unit) . '</b> yang hanya sebesar Rp ' . number_format(max(0, $sisaJatahMaksimal), 0, ',', '.') . '!');
                    return $this->redirect(['index', 'start_date' => $startDate, 'end_date' => $endDate]);
                }

                $db->createCommand()->insert('distribusi_dana', [
                    'kategori_unit' => $unit,
                    'nominal' => $nominalTarik,
                    'tanggal' => date('Y-m-d'),
                    'keterangan' => $keterangan,
                ])->execute();

                $transaction->commit();
                Yii::$app->session->setFlash('success', '✅ Dana berhasil dicairkan dan dicatat ke dalam laporan distribusi ' . Html::encode($unit));
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal mencatat pencairan distribusi dana: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', '❌ Terjadi kesalahan saat memproses pencairan dana.');
            }
            return $this->redirect(['index', 'start_date' => $startDate, 'end_date' => $endDate]);
        }
        return $this->redirect(['index']);
    }

    public function actionExport()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $scope['unitAktif'];

        $defaultStart = date('Y-m-01');
        $defaultEnd   = date('Y-m-t');
        $rawStart = Yii::$app->request->get('start_date');
        $rawEnd   = Yii::$app->request->get('end_date');

        $parsedStart = $this->parseValidDate(is_string($rawStart) ? $rawStart : null, $defaultStart);
        $parsedEnd   = $this->parseValidDate(is_string($rawEnd) ? $rawEnd : null, $defaultEnd);
        $startDate   = $parsedStart['date'];
        $endDate     = $parsedEnd['date'];

        if (!$parsedStart['valid'] || !$parsedEnd['valid']) {
            Yii::$app->session->setFlash('warning', 'Format tanggal ekspor tidak valid. Menggunakan periode bulan ini.');
        } elseif ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
            Yii::$app->session->setFlash('warning', 'Rentang tanggal ekspor disesuaikan otomatis.');
        }
        $hasRange  = ($startDate !== '' && $endDate !== '');

        $pesantrenId = User::resolvePesantrenUnitId();
        $catalog = $this->getUnitCatalog();
        $cond = $this->getSqlConditions($pesantrenId);
        $report = $this->buildReportData($startDate, $endDate, $isPusat, $unitAktif);

        $activeUnitMeta = (!$isPusat && isset($catalog[$unitAktif])) ? $catalog[$unitAktif] : null;

        // A. RINCIAN PENDAPATAN INTERNAL PER JENIS TAGIHAN (SQL GROUP BY — EXCLUDE TOP-UP)
        $qTagihanDetail = (new \yii\db\Query())
            ->select([
                'jenis' => new \yii\db\Expression('UPPER(t.jenis_tagihan)'),
                'total' => new \yii\db\Expression('COALESCE(SUM(p.nominal_bayar), 0)'),
            ])
            ->from('pembayaran p')
            ->innerJoin('tagihan t', 't.id = p.tagihan_id')
            ->innerJoin('santri s', 's.id = t.santri_id')
            ->where(['p.status_transaksi' => 'Success'])
            ->andWhere($cond['notTopUp'])
            ->groupBy(new \yii\db\Expression('UPPER(t.jenis_tagihan)'))
            ->orderBy(['total' => SORT_DESC]);

        if ($hasRange) {
            $qTagihanDetail->andWhere(['between', 'p.waktu_bayar', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }
        if ($activeUnitMeta !== null) {
            $qTagihanDetail->andWhere($activeUnitMeta['is_pesantren']
                ? $cond['madinOwn']
                : ['and', ['s.unit_id' => $activeUnitMeta['id']], $cond['notMadinOrTopUp']]);
        }
        $dataTagihanDetail = [];
        foreach ($qTagihanDetail->all() as $r) {
            $dataTagihanDetail[(string)$r['jenis']] = (float)$r['total'];
        }

        // B. RINCIAN PENGELUARAN PER KATEGORI (SQL GROUP BY)
        $qOutDetail = (new \yii\db\Query())
            ->select([
                'jenis' => new \yii\db\Expression('UPPER(jenis_pengeluaran)'),
                'total' => new \yii\db\Expression('COALESCE(SUM(nominal), 0)'),
            ])
            ->from('pengeluaran_kas')
            ->groupBy(new \yii\db\Expression('UPPER(jenis_pengeluaran)'))
            ->orderBy(['total' => SORT_DESC]);
        if ($hasRange) {
            $qOutDetail->andWhere(['between', 'tanggal', $startDate, $endDate]);
        }
        if ($activeUnitMeta !== null) {
            $qOutDetail->andWhere(['kategori_unit' => $activeUnitMeta['aliases']]);
        }
        $dataPengeluaranDetail = [];
        foreach ($qOutDetail->all() as $r) {
            $dataPengeluaranDetail[(string)$r['jenis']] = (float)$r['total'];
        }

        // C. RINCIAN TUNGGAKAN / PIUTANG SANTRI (TERMASUK SISA CICILAN — SQL LEFT JOIN GROUP BY)
        $paidSub = (new \yii\db\Query())
            ->select([
                'tagihan_id',
                'total_paid' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN status_transaksi = 'Success' THEN nominal_bayar ELSE 0 END), 0)"),
            ])
            ->from('pembayaran')
            ->groupBy('tagihan_id');

        $qBelum = (new \yii\db\Query())
            ->select([
                'jenis' => new \yii\db\Expression('UPPER(t.jenis_tagihan)'),
                'total_tunggakan' => new \yii\db\Expression('COALESCE(SUM(GREATEST(0, t.nominal - COALESCE(pb.total_paid, 0))), 0)'),
            ])
            ->from('tagihan t')
            ->innerJoin('santri s', 's.id = t.santri_id')
            ->leftJoin(['pb' => $paidSub], 'pb.tagihan_id = t.id')
            ->where(['!=', 't.status_tagihan', 'Lunas'])
            ->andWhere($cond['notTopUp'])
            ->andWhere(new \yii\db\Expression('GREATEST(0, t.nominal - COALESCE(pb.total_paid, 0)) > 0'))
            ->groupBy(new \yii\db\Expression('UPPER(t.jenis_tagihan)'))
            ->orderBy(['total_tunggakan' => SORT_DESC]);

        if ($activeUnitMeta !== null) {
            $qBelum->andWhere($activeUnitMeta['is_pesantren']
                ? $cond['madinOwn']
                : ['and', ['s.unit_id' => $activeUnitMeta['id']], $cond['notMadinOrTopUp']]);
        }
        $dataTunggakanDetail = [];
        foreach ($qBelum->all() as $r) {
            $dataTunggakanDetail[(string)$r['jenis']] = (float)$r['total_tunggakan'];
        }

        // 🌟 RENDER KE FILE EXCEL 🌟
        $content = $this->renderPartial('export', array_merge([
            'isPusat' => $isPusat,
            'unitAktif' => $unitAktif,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dataTagihanDetail' => $dataTagihanDetail,
            'dataPengeluaranDetail' => $dataPengeluaranDetail,
            'dataTunggakanDetail' => $dataTunggakanDetail,
        ], $report));

        $prefix = $isPusat ? 'Laporan_Global_Yayasan_' : 'Laporan_Unit_' . strtoupper($unitAktif) . '_';
        $filename = SecurityHelper::sanitizeDownloadFilename($prefix . date('d_M', strtotime($startDate)) . '_sd_' . date('d_M_Y', strtotime($endDate)) . '.xls', 'Laporan_Keuangan.xls');

        return Yii::$app->response->sendContentAsFile($content, $filename, [
            'mimeType' => 'application/vnd.ms-excel',
            'inline' => false,
        ]);
    }
}
<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model class for table "santri_haid".
 * Pencatatan santri putri haid (udzur syar'i) untuk izin otomatis sholat berjamaah.
 *
 * @property int $id
 * @property int $santri_id
 * @property string $tanggal_mulai
 * @property string $tanggal_selesai
 * @property string $status
 * @property string|null $keterangan
 * @property int|null $petugas_id
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Santri $santri
 * @property User $petugas
 */
class SantriHaid extends \yii\db\ActiveRecord
{
    const STATUS_AKTIF = 'Aktif';
    const STATUS_SELESAI = 'Selesai';

    public static function tableName()
    {
        return 'santri_haid';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * Memastikan tabel santri_haid telah terbuat di PostgreSQL secara aman
     */
    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public function rules()
    {
        return [
            [['santri_id', 'tanggal_mulai', 'tanggal_selesai'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['santri_id', 'petugas_id', 'created_at', 'updated_at'], 'integer'],
            [['tanggal_mulai', 'tanggal_selesai'], 'date', 'format' => 'php:Y-m-d'],
            ['tanggal_selesai', 'compare', 'compareAttribute' => 'tanggal_mulai', 'operator' => '>=', 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'],
            [['status'], 'string', 'max' => 20],
            [['status'], 'default', 'value' => self::STATUS_AKTIF],
            [['status'], 'in', 'range' => [self::STATUS_AKTIF, self::STATUS_SELESAI]],
            [['keterangan'], 'string'],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
            ['santri_id', 'validateSantriPutri'],
            ['santri_id', 'validateNoDuplicateAktif'],
        ];
    }

    public function validateNoDuplicateAktif($attribute, $params)
    {
        if ($this->santri_id && $this->status === self::STATUS_AKTIF) {
            $query = self::find()->where([
                'santri_id' => $this->santri_id,
                'status' => self::STATUS_AKTIF,
            ]);
            if (!$this->isNewRecord && $this->id) {
                $query->andWhere(['!=', 'id', $this->id]);
            }
            if ($query->exists()) {
                $this->addError($attribute, 'Santriwati ini masih memiliki catatan haid aktif yang belum ditandai selesai.');
            }
        }
    }

    public function validateSantriPutri($attribute, $params)
    {
        if ($this->santri_id) {
            $santri = $this->santri ?: Santri::findOne($this->santri_id);
            if ($santri && strtoupper((string)$santri->jenis_kelamin) !== 'P') {
                $this->addError($attribute, 'Data haid hanya dapat dicatat untuk santri putri (jenis kelamin P).');
            }
        }
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'santri_id' => 'Santri Putri (Santriwati)',
            'tanggal_mulai' => 'Tanggal Mulai Haid',
            'tanggal_selesai' => 'Perkiraan / Tanggal Selesai',
            'status' => 'Status Haid',
            'keterangan' => 'Catatan / Keterangan',
            'petugas_id' => 'Petugas Keamanan / Asrama',
            'created_at' => 'Waktu Catat',
            'updated_at' => 'Terakhir Diperbarui',
        ];
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    public function getPetugas()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_id']);
    }

    public static function getStatusList()
    {
        return [
            self::STATUS_AKTIF => 'Aktif (Sedang Berhalangan)',
            self::STATUS_SELESAI => 'Selesai (Sudah Suci)',
        ];
    }

    public function getStatusBadge()
    {
        if ($this->status === self::STATUS_AKTIF) {
            return '<span class="badge bg-danger text-white px-2 py-1"><i class="fas fa-heartbeat me-1"></i> Sedang Haid</span>';
        }
        return '<span class="badge bg-success text-white px-2 py-1"><i class="fas fa-check-circle me-1"></i> Sudah Suci</span>';
    }

    /**
     * Cek apakah santri putri saat ini sedang dalam masa haid aktif
     * @param int $santriId
     * @param string|null $tanggal
     * @return bool
     */
    public static function isHaidAktif($santriId, $tanggal = null)
    {
        self::ensureSchema();
        if (empty($tanggal)) {
            $tanggal = date('Y-m-d');
        }

        return self::find()
            ->where(['santri_id' => $santriId, 'status' => self::STATUS_AKTIF])
            ->andWhere(['<=', 'tanggal_mulai', $tanggal])
            ->andWhere(['>=', 'tanggal_selesai', $tanggal])
            ->exists();
    }

    /**
     * Sinkronisasi otomatis ke seluruh sesi sholat berjamaah saat haid dicatat
     */
    public function sinkronisasiPresensiJamaah()
    {
        if (empty($this->santri_id) || $this->status !== self::STATUS_AKTIF) {
            return false;
        }

        $santri = $this->santri ?: Santri::findOne($this->santri_id);
        if (!$santri || strtoupper((string)$santri->jenis_kelamin) !== 'P') {
            return false;
        }
        $santriKomplek = trim((string)$santri->komplek);

        $tglMulai = $this->tanggal_mulai ?: date('Y-m-d');
        $tglSelesai = $this->tanggal_selesai ?: date('Y-m-d');
        $today = date('Y-m-d');
        $tglAkhir = ($tglSelesai > $today) ? $tglSelesai : $today;

        // Cari sesi sholat jamaah
        $sesiJamaah = SesiAbsensi::find()
            ->where(['or',
                ['kategori' => 'Jamaah'],
                ['ilike', 'nama_sesi', 'shalat'],
                ['ilike', 'nama_sesi', 'sholat'],
                ['ilike', 'nama_sesi', 'jamaah'],
            ])
            ->andWhere(['or',
                ['tanggal' => null],
                ['between', 'tanggal', $tglMulai, $tglAkhir]
            ])
            ->all();

        foreach ($sesiJamaah as $sesi) {
            // JANGAN PERNAH memasukkan santriwati ke sesi Jamaah Putra atau Komplek lain!
            $target = trim((string)$sesi->komplek_target);
            $namaSesi = trim((string)$sesi->nama_sesi);
            $combinedLabel = $target . ' ' . $namaSesi;

            $isPutraTarget = (stripos($combinedLabel, 'putra') !== false || stripos($combinedLabel, 'laki') !== false);
            $isPutriTarget = (stripos($combinedLabel, 'putri') !== false || stripos($combinedLabel, 'perempuan') !== false);
            if ($isPutraTarget && !$isPutriTarget) {
                continue;
            }

            // Jika sesi menargetkan komplek spesifik (mis. Mahmudah / Rohmatullah / Abdan), cocokkan dengan komplek santriwati
            if ($target !== '' && stripos($target, 'semua') === false) {
                $komplekClean = trim((string)preg_replace('/\b(komplek|jamaah|putra|putri|laki-laki|laki|perempuan|khusus|asrama)\b/i', '', $target));
                $komplekClean = trim($komplekClean, " -_/()");
                if ($komplekClean !== '') {
                    if ($santriKomplek === '' || (strcasecmp($santriKomplek, $komplekClean) !== 0 && stripos($santriKomplek, $komplekClean) === false && stripos($komplekClean, $santriKomplek) === false)) {
                        continue;
                    }
                }
            }

            $presensiList = Presensi::find()
                ->where(['sesi_id' => $sesi->id, 'santri_id' => $this->santri_id])
                ->andWhere(['>=', 'waktu_scan', $tglMulai . ' 00:00:00'])
                ->andWhere(['<=', 'waktu_scan', $tglAkhir . ' 23:59:59'])
                ->all();

            if (!empty($presensiList)) {
                foreach ($presensiList as $pr) {
                    if ($pr->status_kehadiran === 'A' || $pr->status_kehadiran === 'Alfa') {
                        $pr->status_kehadiran = 'I';
                        $pr->keterangan = "Udzur Syar'i / Izin Haid (Pos Keamanan)";
                        $pr->save(false);
                    }
                }
            } else {
                if ($sesi->status_aktif == 1 || $sesi->tanggal == $today) {
                    try {
                        $pr = new Presensi();
                        $pr->sesi_id = $sesi->id;
                        $pr->santri_id = $this->santri_id;
                        $pr->status_kehadiran = 'I';
                        $pr->keterangan = "Udzur Syar'i / Izin Haid (Pos Keamanan)";
                        $pr->waktu_scan = date('Y-m-d H:i:s');
                        $pr->save(false);
                    } catch (\yii\db\IntegrityException $e) {
                        // Sudah tercatat hari ini
                    }
                }
            }
        }

        return true;
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert && empty($this->petugas_id) && Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $this->petugas_id = Yii::$app->user->id;
        }

        return true;
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($this->status === self::STATUS_AKTIF) {
            $this->sinkronisasiPresensiJamaah();
        }
    }
}

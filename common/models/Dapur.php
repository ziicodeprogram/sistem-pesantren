<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * Model Dapur (Pengelolaan Dapur & Jatah Konsumsi Santri)
 *
 * @property int $id
 * @property string $nama_dapur
 * @property string $kode_dapur
 * @property string $lokasi
 * @property string $penanggung_jawab
 * @property string $telepon
 * @property int $kapasitas_porsi
 * @property string $komplek_santri
 * @property int $status_aktif
 * @property string $keterangan
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Santri[] $santris
 */
class Dapur extends ActiveRecord
{
    const STATUS_AKTIF = 1;
    const STATUS_NONAKTIF = 0;

    public static function tableName()
    {
        return '{{%dapur}}';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [['nama_dapur', 'kode_dapur'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['kapasitas_porsi', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['keterangan'], 'string'],
            [['nama_dapur'], 'string', 'max' => 100],
            [['kode_dapur'], 'string', 'max' => 50],
            [['lokasi'], 'string', 'max' => 255],
            [['penanggung_jawab'], 'string', 'max' => 100],
            [['telepon'], 'string', 'max' => 30],
            [['komplek_santri'], 'string', 'max' => 100],
            ['status_aktif', 'default', 'value' => self::STATUS_AKTIF],
            ['kapasitas_porsi', 'default', 'value' => 0],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID Dapur',
            'nama_dapur' => 'Nama Dapur',
            'kode_dapur' => 'Kode Dapur',
            'lokasi' => 'Lokasi Dapur',
            'penanggung_jawab' => 'Penanggung Jawab / Kepala Dapur',
            'telepon' => 'Kontak / No. Telepon',
            'kapasitas_porsi' => 'Kapasitas Porsi / Daya Tampung',
            'komplek_santri' => 'Target Komplek Santri Default',
            'status_aktif' => 'Status Aktif',
            'keterangan' => 'Keterangan Tambahan',
            'created_at' => 'Dibuat Pada',
            'updated_at' => 'Diperbarui Pada',
        ];
    }

    /**
     * Relasi ke santri yang terdaftar makan di dapur ini
     */
    public function getSantris()
    {
        return $this->hasMany(Santri::class, ['dapur_id' => 'id']);
    }

    /**
     * Hitung total santri aktif yang terdaftar di dapur ini
     */
    public function getTotalSantri()
    {
        return (int)$this->getSantris()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']])
            ->count();
    }

    /**
     * Hitung total santri yang sudah mengambil jatah makan hari ini pada slot/sesi tertentu atau seluruh sesi.
     *
     * @param string|null $tanggal format Y-m-d
     * @param int|string|null $sesiOrSlot ID sesi (int) atau label slot makan seperti 'Makan Pagi' / 'Makan Siang' / 'Makan Sore' (string)
     * @return int
     */
    public function getSantriSudahMakanHariIni($tanggal = null, $sesiOrSlot = null)
    {
        $tgl = $tanggal ?: date('Y-m-d');
        $db = $this->getDb();

        try {
            $query = (new \yii\db\Query())
                ->from(['p' => 'presensi'])
                ->innerJoin(['s' => 'sesi_absensi'], 'p.sesi_id = s.id')
                ->innerJoin(['sn' => 'santri'], 'p.santri_id = sn.id')
                ->where(['s.kategori' => 'Makan'])
                ->andWhere(['in', 'p.status_kehadiran', ['H', 'Hadir']])
                ->andWhere(['between', 'p.waktu_scan', $tgl . ' 00:00:00', $tgl . ' 23:59:59'])
                ->andWhere(['or', ['s.dapur_id' => $this->id], ['and', ['s.dapur_id' => null], ['sn.dapur_id' => $this->id]]]);

            if ($sesiOrSlot !== null && $sesiOrSlot !== '') {
                if (is_int($sesiOrSlot) || ctype_digit((string)$sesiOrSlot)) {
                    $query->andWhere(['s.id' => (int)$sesiOrSlot]);
                } else {
                    $query->andWhere(['ilike', 's.nama_sesi', trim((string)$sesiOrSlot)]);
                }
            }

            return (int)$query->count('DISTINCT p.santri_id', $db);
        } catch (\Throwable $e) {
            Yii::error('Gagal getSantriSudahMakanHariIni: ' . $e->getMessage(), __METHOD__);
            return 0;
        }
    }

    /**
     * Dropdown list untuk form select
     *
     * @return array [id => 'Nama Dapur (Kode)']
     */
    public static function getDropdownOptions()
    {
        $models = static::find()->where(['status_aktif' => self::STATUS_AKTIF])->orderBy(['nama_dapur' => SORT_ASC])->all();
        $options = [];
        foreach ($models as $m) {
            $options[$m->id] = $m->nama_dapur . ' (' . $m->kode_dapur . ')';
        }
        return $options;
    }

    /**
     * Memastikan skema tabel dapur dan foreign key dapur_id tersedia di database aktif
     */
    public static function ensureSchema($db = null)
    {
        // Schema changes handled via migrations (PERF-01)
    }
}

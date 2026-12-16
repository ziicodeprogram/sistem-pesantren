<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

class SesiAbsensi extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'sesi_absensi';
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
            // 1. Kolom yang WAJIB DIISI
            [['nama_sesi', 'kategori'], 'required'],
            [['dapur_id'], 'required', 'when' => function($model) {
                return $model->kategori === 'Makan';
            }, 'message' => 'Lokasi Dapur Makan wajib dipilih untuk sesi kategori Makan.'],

            // 2. Kolom dengan tipe data ANGKA (Integer)
            [['unit_id', 'pengampu_id', 'dapur_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],

            // 3. Kolom dengan tipe data TANGGAL & WAKTU
            [['tanggal', 'waktu_mulai', 'waktu_selesai'], 'safe'],
            [['nama_sesi'], 'string', 'max' => 100],
            [['kategori'], 'string', 'max' => 20],
            [['hari_rutinan', 'komplek_target'], 'string', 'max' => 50],

            // 4. Validasi Relasi Database (Pastikan ID yang diinput benar-benar ada di tabel master)
            [['pengampu_id'], 'exist', 'skipOnError' => true, 'targetClass' => Pengampu::class, 'targetAttribute' => ['pengampu_id' => 'id']],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'nama_sesi' => 'Nama Sesi (Misal: Makan Siang)',
            'kategori' => 'Kategori Absensi',
            'pengampu_id' => 'Jadwal / Pengampu (Khusus Formal)',
            'komplek_target' => 'Target Peserta (Jamaah / Rutinan)',
            'dapur_id' => 'Lokasi Dapur Makan (Akses Makan)',
            'tanggal' => 'Tanggal Pelaksanaan',
            'waktu_mulai' => 'Waktu Mulai',
            'waktu_selesai' => 'Waktu Selesai',
            'status_aktif' => 'Status Sesi',
        ];
    }

    public function getDapur()
    {
        return $this->hasOne(Dapur::class, ['id' => 'dapur_id']);
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    public function getPengampu()
    {
        return $this->hasOne(Pengampu::class, ['id' => 'pengampu_id']);
    }

    public function getPresensis()
    {
        return $this->hasMany(Presensi::class, ['sesi_id' => 'id']);
    }

    /**
     * Memeriksa apakah sesi absensi ini sedang dalam masa libur (sekolah atau madin/pondok)
     * @param string|null $tanggal
     * @return bool
     */
    public function isLibur($tanggal = null)
    {
        return $this->getLiburAktif($tanggal) !== null;
    }

    /**
     * Mendapatkan objek PeriodeLibur aktif yang mempengaruhi sesi ini
     * @param string|null $tanggal
     * @return PeriodeLibur|null
     */
    public function getLiburAktif($tanggal = null)
    {
        $tgl = $tanggal ?: ($this->tanggal ?: date('Y-m-d'));
        $kategori = strtolower(trim((string)$this->kategori));
        $unitId = $this->unit_id;

        $kelasId = null;
        $tingkat = null;

        if ($this->pengampu) {
            $kelasId = $this->pengampu->kelas_id;
            if ($this->pengampu->kelas) {
                $tingkat = $this->pengampu->kelas->getTingkat();
                if (empty($unitId)) {
                    $unitId = $this->pengampu->unit_id ?: $this->pengampu->kelas->unit_id;
                }
            }
        } elseif ($this->hasAttribute('kelas_id') && !empty($this->kelas_id)) {
            $kelasId = $this->kelas_id;
            $k = Kelas::findOne($kelasId);
            if ($k) {
                $tingkat = $k->getTingkat();
                if (empty($unitId)) $unitId = $k->unit_id;
            }
        }

        // Kategori pondok / madin: makan, jamaah, asrama, pondok, atau unit_id 3 (Madin)
        $isMadinOrPondok = in_array($kategori, ['makan', 'jamaah', 'asrama', 'pondok']) || $unitId == 3;

        if ($isMadinOrPondok) {
            return PeriodeLibur::getLiburAktif($tgl, PeriodeLibur::KATEGORI_MADIN_PONDOK, $unitId, $kelasId, $tingkat);
        } else {
            // Sekolah formal
            return PeriodeLibur::getLiburAktif($tgl, PeriodeLibur::KATEGORI_SEKOLAH, $unitId, $kelasId, $tingkat);
        }
    }
}
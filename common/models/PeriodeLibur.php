<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "periode_libur".
 *
 * @property int $id
 * @property string $nama_libur
 * @property string $kategori
 * @property string $tanggal_mulai
 * @property string $tanggal_selesai
 * @property int|null $unit_id
 * @property string|null $keterangan
 * @property int $status_aktif
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 *
 * @property UnitPendidikan $unit
 * @property AbsensiLiburSantri[] $absensiLiburSantris
 */
class PeriodeLibur extends \yii\db\ActiveRecord
{
    const KATEGORI_SEKOLAH = 'sekolah';
    const KATEGORI_MADIN_PONDOK = 'madin_pondok';
    const KATEGORI_SEMUA = 'semua';

    const JENIS_LIBUR = 'libur';
    const JENIS_UTS = 'uts';
    const JENIS_UAS = 'uas';
    const JENIS_UJIAN_KHUSUS = 'ujian_khusus';
    const JENIS_KEGIATAN = 'kegiatan';

    const TIPE_OFF_SEMUA = 'semua';
    const TIPE_OFF_KBM = 'kbm';
    const TIPE_OFF_MADIN = 'madin';

    public function init()
    {
        parent::init();
        self::ensureSchema();
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'periode_libur';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nama_libur', 'kategori', 'tanggal_mulai', 'tanggal_selesai'], 'required', 'message' => '{attribute} tidak boleh kosong.'],
            [['tanggal_mulai', 'tanggal_selesai', 'created_at', 'updated_at'], 'safe'],
            [['unit_id', 'status_aktif', 'created_by', 'kelas_id'], 'integer'],
            [['keterangan'], 'string'],
            [['nama_libur'], 'string', 'max' => 150],
            [['kategori', 'jenis_agenda', 'tingkat', 'tipe_off_absensi'], 'string', 'max' => 50],
            ['kategori', 'in', 'range' => [self::KATEGORI_SEKOLAH, self::KATEGORI_MADIN_PONDOK, self::KATEGORI_SEMUA]],
            ['jenis_agenda', 'default', 'value' => self::JENIS_LIBUR],
            ['tingkat', 'default', 'value' => 'semua'],
            ['tipe_off_absensi', 'default', 'value' => self::TIPE_OFF_SEMUA],
            ['status_aktif', 'default', 'value' => 1],
            ['status_aktif', 'in', 'range' => [0, 1]],
            ['tanggal_selesai', 'compare', 'compareAttribute' => 'tanggal_mulai', 'operator' => '>=', 'message' => 'Tanggal selesai libur tidak boleh lebih awal dari tanggal mulai.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_libur' => 'Nama Agenda / Liburan',
            'jenis_agenda' => 'Jenis Agenda (Libur / UTS / UAS / Ujian Khusus)',
            'kategori' => 'Cakupan Sistem',
            'tipe_off_absensi' => 'Sesi yang Diistirahatkan (Off Absensi)',
            'tingkat' => 'Sasaran Tingkat Kelas (Fleksibel)',
            'kelas_id' => 'Khusus Rombel Tertentu (Opsional)',
            'tanggal_mulai' => 'Tanggal Mulai',
            'tanggal_selesai' => 'Batas Akhir Selesai',
            'unit_id' => 'Khusus Unit / Lembaga (Opsional)',
            'keterangan' => 'Keterangan / Maklumat Agenda',
            'status_aktif' => 'Status Agenda',
            'created_at' => 'Waktu Dibuat',
            'updated_at' => 'Terakhir Diubah',
            'created_by' => 'Dibuat Oleh',
        ];
    }

    public function beforeSave($insert)
    {
        date_default_timezone_set('Asia/Jakarta');
        if (parent::beforeSave($insert)) {
            $now = date('Y-m-d H:i:s');
            if ($insert) {
                $this->created_at = $now;
                if (empty($this->created_by) && Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) {
                    $this->created_by = Yii::$app->user->id;
                }
            }
            $this->updated_at = $now;
            return true;
        }
        return false;
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    public function getKelas()
    {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_id']);
    }

    public function getAbsensiLiburSantris()
    {
        return $this->hasMany(AbsensiLiburSantri::class, ['periode_libur_id' => 'id']);
    }

    public static function getKategoriList()
    {
        return [
            self::KATEGORI_SEKOLAH => 'Libur Sekolah Formal (KBM Sekolah Tutup)',
            self::KATEGORI_MADIN_PONDOK => 'Libur Madin & Pondok Pesantren (KBM Madin, Jamaah & Makan Istirahat)',
            self::KATEGORI_SEMUA => 'Libur Semua (Sekolah, Madin & Seluruh Kegiatan Pondok)',
        ];
    }

    public static function getJenisAgendaList()
    {
        return [
            self::JENIS_LIBUR => 'Liburan Umum / Kalender / Cuti Bersama',
            self::JENIS_UTS => 'Ujian Tengah Semester (UTS / PTS)',
            self::JENIS_UAS => 'Ujian Akhir Semester / Tahun (UAS / PAS / PAT)',
            self::JENIS_UJIAN_KHUSUS => 'Ujian Khusus / Asesmen Nasional / Ujian Kelulusan',
            self::JENIS_KEGIATAN => 'Kegiatan / Outing / Event / Classmeeting',
        ];
    }

    public static function getTipeOffAbsensiList()
    {
        return [
            self::TIPE_OFF_SEMUA => 'Off Seluruh Sesi (KBM Sekolah Formal + Madin + Seluruh Kegiatan Pondok)',
            self::TIPE_OFF_KBM => 'Hanya Off Sesi KBM Sekolah (Kegiatan Pengajian Madin & Pondok Tetap Berjalan)',
            self::TIPE_OFF_MADIN => 'Hanya Off Sesi Madin & Pengajian Pondok',
        ];
    }

    public static function getTingkatList()
    {
        return [
            'semua' => 'Semua Tingkat / Seluruh Jenjang Siswa',
            '9' => 'Khusus Kelas 9 (MTs / SMP - UAS/Ujian Kelulusan)',
            '8' => 'Khusus Kelas 8 (MTs / SMP)',
            '7' => 'Khusus Kelas 7 (MTs / SMP)',
            '12' => 'Khusus Kelas 12 (MA / SMA / SMK - Ujian Akhir)',
            '11' => 'Khusus Kelas 11 (MA / SMA / SMK)',
            '10' => 'Khusus Kelas 10 (MA / SMA / SMK)',
            '1' => 'Khusus Tingkat 1 / Awaliyah',
            '2' => 'Khusus Tingkat 2 / Wustho',
            '3' => 'Khusus Tingkat 3 / Ulya',
        ];
    }

    public function getKategoriLabel()
    {
        $list = self::getKategoriList();
        return $list[$this->kategori] ?? ucfirst($this->kategori);
    }

    public function getJenisAgendaLabel()
    {
        $list = self::getJenisAgendaList();
        return $list[$this->jenis_agenda] ?? ucfirst((string)$this->jenis_agenda);
    }

    public function getKategoriBadge()
    {
        if ($this->kategori === self::KATEGORI_SEKOLAH) {
            return '<span class="badge bg-primary text-white px-2 py-1"><i class="fas fa-school me-1"></i> Libur Sekolah Formal</span>';
        } elseif ($this->kategori === self::KATEGORI_MADIN_PONDOK) {
            return '<span class="badge bg-success text-white px-2 py-1"><i class="fas fa-mosque me-1"></i> Libur Madin & Pondok</span>';
        }
        return '<span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-campground me-1"></i> Libur Semua (Total)</span>';
    }

    public function getJenisAgendaBadge()
    {
        switch ($this->jenis_agenda) {
            case self::JENIS_UTS:
                return '<span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-edit me-1"></i> UTS / PTS</span>';
            case self::JENIS_UAS:
                return '<span class="badge bg-danger text-white px-2 py-1"><i class="fas fa-graduation-cap me-1"></i> UAS / PAS</span>';
            case self::JENIS_UJIAN_KHUSUS:
                return '<span class="badge text-white px-2 py-1" style="background:#7c3aed !important;"><i class="fas fa-file-signature me-1"></i> Ujian Khusus</span>';
            case self::JENIS_KEGIATAN:
                return '<span class="badge bg-info text-dark px-2 py-1"><i class="fas fa-hiking me-1"></i> Kegiatan Khusus</span>';
            default:
                return '<span class="badge bg-secondary text-white px-2 py-1"><i class="fas fa-umbrella-beach me-1"></i> Liburan</span>';
        }
    }

    public function getTingkatBadge()
    {
        if (!empty($this->kelas_id) && $this->kelas) {
            return '<span class="badge bg-light text-dark border px-2 py-1"><i class="fas fa-door-open me-1 text-primary"></i> Kelas ' . \yii\helpers\Html::encode($this->kelas->nama_kelas) . '</span>';
        }
        if (!empty($this->tingkat) && $this->tingkat !== 'semua') {
            return '<span class="badge bg-light text-primary border border-primary px-2 py-1"><i class="fas fa-users-class me-1"></i> Khusus Kelas ' . \yii\helpers\Html::encode($this->tingkat) . '</span>';
        }
        return '<span class="badge bg-light text-muted border px-2 py-1"><i class="fas fa-globe me-1"></i> Semua Tingkat</span>';
    }

    public function getTipeOffBadge()
    {
        if ($this->tipe_off_absensi === self::TIPE_OFF_KBM) {
            return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="fas fa-school me-1"></i> Off KBM Formal</span>';
        } elseif ($this->tipe_off_absensi === self::TIPE_OFF_MADIN) {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-mosque me-1"></i> Off Madin</span>';
        }
        return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fas fa-ban me-1"></i> Off Semua Sesi</span>';
    }

    public function getStatusBadge()
    {
        if ($this->status_aktif == 1) {
            $today = date('Y-m-d');
            if ($today >= $this->tanggal_mulai && $today <= $this->tanggal_selesai) {
                return '<span class="badge bg-danger text-white px-2 py-1 animate-pulse"><i class="fas fa-play-circle me-1"></i> Sedang Libur</span>';
            } elseif ($today < $this->tanggal_mulai) {
                return '<span class="badge bg-info text-white px-2 py-1"><i class="fas fa-clock me-1"></i> Akan Datang</span>';
            } else {
                return '<span class="badge bg-secondary text-white px-2 py-1"><i class="fas fa-check-circle me-1"></i> Selesai</span>';
            }
        }
        return '<span class="badge bg-light text-muted border px-2 py-1"><i class="fas fa-ban me-1"></i> Nonaktif</span>';
    }

    /**
     * Memeriksa apakah tanggal yang diberikan (default hari ini) sedang masa libur sekolah
     * @param string|null $tanggal Y-m-d
     * @param int|null $unitId
     * @return bool
     */
    public static function isLiburSekolah($tanggal = null, $unitId = null)
    {
        self::ensureSchema();
        $tgl = $tanggal ?: date('Y-m-d');
        $query = self::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['<=', 'tanggal_mulai', $tgl])
            ->andWhere(['>=', 'tanggal_selesai', $tgl])
            ->andWhere(['kategori' => [self::KATEGORI_SEKOLAH, self::KATEGORI_SEMUA]])
            ->andWhere(['or', ['tipe_off_absensi' => [self::TIPE_OFF_KBM, self::TIPE_OFF_SEMUA]], ['is', 'tipe_off_absensi', null]]);

        if (!empty($unitId)) {
            $query->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
        }

        return $query->exists();
    }

    /**
     * Memeriksa apakah tanggal yang diberikan sedang masa libur madin/pondok
     * @param string|null $tanggal Y-m-d
     * @param int|null $unitId
     * @return bool
     */
    public static function isLiburMadinPondok($tanggal = null, $unitId = null)
    {
        self::ensureSchema();
        $tgl = $tanggal ?: date('Y-m-d');
        $query = self::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['<=', 'tanggal_mulai', $tgl])
            ->andWhere(['>=', 'tanggal_selesai', $tgl])
            ->andWhere(['kategori' => [self::KATEGORI_MADIN_PONDOK, self::KATEGORI_SEMUA]])
            ->andWhere(['or', ['tipe_off_absensi' => [self::TIPE_OFF_MADIN, self::TIPE_OFF_SEMUA]], ['is', 'tipe_off_absensi', null]]);

        if (!empty($unitId)) {
            $query->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
        }

        return $query->exists();
    }

    /**
     * Mendapatkan objek PeriodeLibur aktif untuk hari ini / tanggal tertentu
     * Mendukung fleksibilitas per tingkat (misal khusus kelas 9 UAS) dan per rombel/kelas
     */
    public static function getLiburAktif($tanggal = null, $kategori = null, $unitId = null, $kelasId = null, $tingkat = null)
    {
        date_default_timezone_set('Asia/Jakarta');
        self::ensureSchema();
        $tgl = $tanggal ?: date('Y-m-d');
        $query = self::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['<=', 'tanggal_mulai', $tgl])
            ->andWhere(['>=', 'tanggal_selesai', $tgl]);

        if (!empty($unitId)) {
            $query->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
        }

        if (!empty($kategori)) {
            if ($kategori === self::KATEGORI_SEKOLAH) {
                $query->andWhere(['kategori' => [self::KATEGORI_SEKOLAH, self::KATEGORI_SEMUA]])
                      ->andWhere(['or', ['tipe_off_absensi' => [self::TIPE_OFF_KBM, self::TIPE_OFF_SEMUA]], ['is', 'tipe_off_absensi', null]]);
            } elseif ($kategori === self::KATEGORI_MADIN_PONDOK) {
                $query->andWhere(['kategori' => [self::KATEGORI_MADIN_PONDOK, self::KATEGORI_SEMUA]])
                      ->andWhere(['or', ['tipe_off_absensi' => [self::TIPE_OFF_MADIN, self::TIPE_OFF_SEMUA]], ['is', 'tipe_off_absensi', null]]);
            } else {
                $query->andWhere(['kategori' => $kategori]);
            }
        }

        $records = $query->orderBy(['id' => SORT_DESC])->all();
        if (empty($records)) {
            return null;
        }

        // Jika tidak ada parameter kelas/tingkat yang dikirim (misal cek status global kalender)
        if (empty($kelasId) && empty($tingkat)) {
            foreach ($records as $r) {
                if (empty($r->kelas_id) && (empty($r->tingkat) || $r->tingkat === 'semua')) {
                    return $r;
                }
            }
            return $records[0];
        }

        // 1. Cek kecocokan target kelas spesifik
        if (!empty($kelasId)) {
            foreach ($records as $r) {
                if (!empty($r->kelas_id) && $r->kelas_id == $kelasId) {
                    return $r;
                }
            }
        }

        // 2. Cek kecocokan tingkat spesifik (misal: tingkat = '9')
        if (!empty($tingkat)) {
            foreach ($records as $r) {
                if (empty($r->kelas_id) && !empty($r->tingkat) && $r->tingkat !== 'semua' && strtolower((string)$r->tingkat) === strtolower((string)$tingkat)) {
                    return $r;
                }
            }
        }

        // 3. Fallback: ambil yang berlaku umum (semua tingkat dan tanpa filter kelas)
        foreach ($records as $r) {
            if (empty($r->kelas_id) && (empty($r->tingkat) || $r->tingkat === 'semua')) {
                return $r;
            }
        }

        return null;
    }

    /**
     * Sinkronisasi daftar santri mukim aktif ke dalam tabel absensi liburan menggunakan batchInsert.
     */
    public function syncSantri()
    {
        date_default_timezone_set('Asia/Jakarta');
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $querySantri = Santri::find()
            ->with(['kelas'])
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']]);

        // Filter unit spesifik jika agenda ditargetkan untuk unit tertentu
        if (!empty($this->unit_id)) {
            if ((int)$this->unit_id === $pesantrenUnitId) {
                $querySantri->andWhere(['not', ['kelas_madin_id' => null]]);
            } else {
                $querySantri->andWhere(['unit_id' => $this->unit_id]);
            }
        }

        // Filter kelas spesifik jika ditentukan
        if (!empty($this->kelas_id)) {
            $querySantri->andWhere(['or', ['kelas_id' => $this->kelas_id], ['kelas_madin_id' => $this->kelas_id]]);
        }

        $santriAktif = $querySantri->all();
        if (empty($santriAktif)) {
            return;
        }

        // Preload semua santri_id yang sudah terdaftar pada periode ini (1 query, anti N+1)
        $existingIds = array_flip(array_map('intval', AbsensiLiburSantri::find()
            ->select('santri_id')
            ->where(['periode_libur_id' => $this->id])
            ->column()));

        $db = Yii::$app->db;
        $now = date('Y-m-d H:i:s');
        $rowsToInsert = [];

        foreach ($santriAktif as $s) {
            if (isset($existingIds[(int)$s->id])) {
                continue;
            }
            // Filter tingkat jika ditentukan (misal khusus kelas 9)
            if (!empty($this->tingkat) && $this->tingkat !== 'semua') {
                $tingkatSantri = $s->kelas ? $s->kelas->getTingkat() : null;
                if ($tingkatSantri !== (string)$this->tingkat) {
                    continue;
                }
            }

            $rowsToInsert[] = [
                (int)$this->id,
                (int)$s->id,
                'belum_pulang',
                'belum_kembali',
                $s->nama_ayah ?: ($s->nama_ibu ?: 'Orang Tua / Wali'),
                $s->no_telepon_wali ?: '',
                'Wali / Orang Tua',
                $now,
                $now,
            ];
        }

        if (!empty($rowsToInsert)) {
            $columns = [
                'periode_libur_id',
                'santri_id',
                'status_pulang',
                'status_kembali',
                'penjemput_nama',
                'penjemput_kontak',
                'penjemput_hubungan',
                'created_at',
                'updated_at',
            ];
            foreach (array_chunk($rowsToInsert, 500) as $chunk) {
                $db->createCommand()->batchInsert('absensi_libur_santri', $columns, $chunk)->execute();
            }
        }
    }

    /**
     * Menghitung statistik kepulangan dan kedatangan santri (khusus santri mukim aktif)
     */
    public function getStats()
    {
        date_default_timezone_set('Asia/Jakarta');
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $querySantri = Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']]);

        if (!empty($this->unit_id)) {
            if ((int)$this->unit_id === $pesantrenUnitId) {
                $querySantri->andWhere(['not', ['kelas_madin_id' => null]]);
            } else {
                $querySantri->andWhere(['unit_id' => $this->unit_id]);
            }
        }
        if (!empty($this->kelas_id)) {
            $querySantri->andWhere(['or', ['kelas_id' => $this->kelas_id], ['kelas_madin_id' => $this->kelas_id]]);
        }

        if (!empty($this->tingkat) && $this->tingkat !== 'semua') {
            $santriList = $querySantri->with('kelas')->all();
            $totalSantri = 0;
            foreach ($santriList as $s) {
                $tingkatSantri = $s->kelas ? $s->kelas->getTingkat() : null;
                if ($tingkatSantri === (string)$this->tingkat) {
                    $totalSantri++;
                }
            }
        } else {
            $totalSantri = (int)$querySantri->count();
        }

        $sudahPulang = (int)AbsensiLiburSantri::find()->where(['periode_libur_id' => $this->id, 'status_pulang' => 'sudah_pulang'])->count();
        $belumPulang = $totalSantri - $sudahPulang;
        if ($belumPulang < 0) $belumPulang = 0;

        $sudahKembali = (int)AbsensiLiburSantri::find()->where(['periode_libur_id' => $this->id, 'status_kembali' => 'sudah_kembali'])->count();
        $terlambat = (int)AbsensiLiburSantri::find()->where(['periode_libur_id' => $this->id, 'status_kembali' => 'sudah_kembali', 'status_kedatangan' => 'terlambat'])->count();
        $belumKembali = $sudahPulang - $sudahKembali;
        if ($belumKembali < 0) $belumKembali = 0;

        return [
            'total_santri' => (int)$totalSantri,
            'sudah_pulang' => (int)$sudahPulang,
            'belum_pulang' => (int)$belumPulang,
            'sudah_kembali' => (int)$sudahKembali,
            'belum_kembali' => (int)$belumKembali,
            'terlambat' => (int)$terlambat,
        ];
    }
}

<?php

namespace common\models;

use Yii;
use yii\helpers\Html;

/**
 * This is the model class for table "santri_pulang".
 *
 * @property int $id
 * @property string|null $nomor_surat
 * @property int $santri_id
 * @property string|null $komplek
 * @property string|null $kamar
 * @property int|null $unit_id
 * @property int|null $kelas_id
 * @property string $tanggal_pulang
 * @property string|null $jam_pulang
 * @property string $tanggal_kembali_rencana
 * @property string|null $jam_kembali_rencana
 * @property string|null $tanggal_kembali_aktual
 * @property string|null $jam_kembali_aktual
 * @property string $alasan
 * @property string|null $keterangan
 * @property string|null $nama_penjemput
 * @property string|null $hubungan_penjemput
 * @property string|null $no_telp_penjemput
 * @property string $status
 * @property string|null $catatan_kembali
 * @property int|null $petugas_id
 * @property int|null $petugas_kembali_id
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Santri $santri
 * @property UnitPendidikan $unit
 * @property Kelas $kelas
 * @property User $petugas
 * @property User $petugasKembali
 */
class SantriPulang extends \yii\db\ActiveRecord
{
    const STATUS_SEDANG_PULANG = 'Sedang Pulang';
    const STATUS_SUDAH_KEMBALI = 'Sudah Kembali';
    const STATUS_TERLAMBAT = 'Terlambat';
    const STATUS_DIBATALKAN = 'Dibatalkan';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'santri_pulang';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'tanggal_pulang', 'tanggal_kembali_rencana', 'alasan'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['santri_id', 'unit_id', 'kelas_id', 'petugas_id', 'petugas_kembali_id'], 'integer'],
            [['tanggal_pulang', 'tanggal_kembali_rencana'], 'date', 'format' => 'php:Y-m-d'],
            ['tanggal_kembali_rencana', 'compare', 'compareAttribute' => 'tanggal_pulang', 'operator' => '>=', 'message' => 'Tanggal kembali rencana tidak boleh lebih awal dari tanggal pulang.'],
            [['tanggal_kembali_aktual', 'created_at', 'updated_at'], 'safe'],
            [['keterangan', 'catatan_kembali'], 'string'],
            [['nomor_surat', 'hubungan_penjemput', 'status'], 'string', 'max' => 50],
            [['status'], 'default', 'value' => self::STATUS_SEDANG_PULANG],
            [['status'], 'in', 'range' => [self::STATUS_SEDANG_PULANG, self::STATUS_SUDAH_KEMBALI, self::STATUS_TERLAMBAT, self::STATUS_DIBATALKAN], 'message' => 'Status izin pulang tidak valid.'],
            [['jam_pulang', 'jam_kembali_rencana', 'jam_kembali_aktual'], 'string', 'max' => 10],
            [['alasan', 'nama_penjemput'], 'string', 'max' => 255],
            [['komplek', 'kamar'], 'string', 'max' => 100],
            [['no_telp_penjemput'], 'string', 'max' => 30],
            [['nomor_surat'], 'unique'],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
            ['santri_id', 'validateNoDuplicateActiveLeave'],
        ];
    }

    /**
     * Cegah duplikasi izin pulang aktif (STATUS_SEDANG_PULANG) untuk santri yang sama.
     */
    public function validateNoDuplicateActiveLeave($attribute, $params)
    {
        if ($this->santri_id && $this->status === self::STATUS_SEDANG_PULANG) {
            $q = self::find()->where([
                'santri_id' => $this->santri_id,
                'status' => self::STATUS_SEDANG_PULANG,
            ]);
            if (!$this->isNewRecord && $this->id) {
                $q->andWhere(['!=', 'id', $this->id]);
            }
            if ($q->exists()) {
                $this->addError($attribute, 'Santri ini masih memiliki izin pulang aktif (Sedang Pulang). Konfirmasi kepulangan izin sebelumnya terlebih dahulu.');
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nomor_surat' => 'No. Surat Izin',
            'santri_id' => 'Santri',
            'komplek' => 'Komplek Asrama',
            'kamar' => 'Kamar',
            'unit_id' => 'Unit Pendidikan (Sekolah)',
            'kelas_id' => 'Kelas',
            'tanggal_pulang' => 'Tgl Pulang',
            'jam_pulang' => 'Jam Pulang',
            'tanggal_kembali_rencana' => 'Batas Tgl Kembali (Seharusnya)',
            'jam_kembali_rencana' => 'Batas Jam Kembali',
            'tanggal_kembali_aktual' => 'Tgl Kembali Aktual',
            'jam_kembali_aktual' => 'Jam Kembali Aktual',
            'alasan' => 'Alasan / Keperluan Pulang',
            'keterangan' => 'Keterangan Rinci',
            'nama_penjemput' => 'Nama Penjemput',
            'hubungan_penjemput' => 'Hubungan Penjemput',
            'no_telp_penjemput' => 'No. HP / WA Penjemput',
            'status' => 'Status Izin Pulang',
            'catatan_kembali' => 'Catatan Saat Kembali',
            'petugas_id' => 'Petugas Pemberi Izin',
            'petugas_kembali_id' => 'Petugas Penerima Kembali',
            'created_at' => 'Waktu Dibuat',
            'updated_at' => 'Waktu Diupdate',
        ];
    }

    /**
     * Relasi ke Santri
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * Relasi ke Unit Pendidikan
     */
    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    /**
     * Relasi ke Kelas
     */
    public function getKelas()
    {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_id']);
    }

    /**
     * Relasi ke Petugas Pemberi Izin
     */
    public function getPetugas()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_id']);
    }

    /**
     * Relasi ke Petugas Penerima Kembali
     */
    public function getPetugasKembali()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_kembali_id']);
    }

    /**
     * Auto snapshot data santri dan nomor surat sebelum simpan
     */
    public function beforeSave($insert)
    {
        date_default_timezone_set('Asia/Jakarta');
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Isi otomatis data snapshot dari Santri jika belum terisi
        if ($this->santri_id && $this->santri) {
            if (empty($this->komplek)) {
                $this->komplek = $this->santri->komplek;
            }
            if (empty($this->kamar)) {
                $this->kamar = $this->santri->kamar;
            }
            if (empty($this->unit_id)) {
                $this->unit_id = $this->santri->unit_id;
            }
            if (empty($this->kelas_id)) {
                $this->kelas_id = $this->santri->kelas_id;
            }
        }

        // Generate Nomor Surat Otomatis jika kosong
        if (empty($this->nomor_surat)) {
            $prefix = 'SIP-' . date('Ymd');
            $lastSurat = self::find()
                ->select('nomor_surat')
                ->where(['like', 'nomor_surat', $prefix . '-%', false])
                ->orderBy(['id' => SORT_DESC])
                ->scalar();
            $nextSeq = 1;
            if ($lastSurat && preg_match('/-(\d+)$/', (string)$lastSurat, $m)) {
                $nextSeq = (int)$m[1] + 1;
            }
            while (self::find()->where(['nomor_surat' => $prefix . '-' . sprintf('%03d', $nextSeq)])->exists()) {
                $nextSeq++;
            }
            $this->nomor_surat = $prefix . '-' . sprintf('%03d', $nextSeq);
        }

        // Set default jam jika kosong
        if (empty($this->jam_pulang)) {
            $this->jam_pulang = date('H:i');
        }
        if (empty($this->jam_kembali_rencana)) {
            $this->jam_kembali_rencana = '17:00';
        }

        // Catat petugas
        if ($insert && empty($this->petugas_id) && Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $this->petugas_id = Yii::$app->user->id;
        }

        if ($insert) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        $this->updated_at = date('Y-m-d H:i:s');

        return true;
    }

    /**
     * Cek apakah izin saat ini sudah melewati batas waktu dan santri belum kembali
     */
    public function isOverdue()
    {
        date_default_timezone_set('Asia/Jakarta');
        if ($this->status !== self::STATUS_SEDANG_PULANG) {
            return false;
        }

        $batasWaktu = strtotime($this->tanggal_kembali_rencana . ' ' . ($this->jam_kembali_rencana ?: '23:59:59'));
        return time() > $batasWaktu;
    }

    /**
     * Hitung durasi izin dalam hari
     */
    public function getDurasiHari()
    {
        $tgl1 = strtotime($this->tanggal_pulang);
        $tgl2 = strtotime($this->tanggal_kembali_rencana);
        if ($tgl1 && $tgl2) {
            $diff = round(($tgl2 - $tgl1) / 86400);
            return max(1, $diff + 1);
        }
        return 1;
    }

    /**
     * Hitung berapa hari keterlambatan jika telat
     */
    public function getHariTerlambat()
    {
        if ($this->status === self::STATUS_SEDANG_PULANG && $this->isOverdue()) {
            $batas = strtotime($this->tanggal_kembali_rencana);
            $hariIni = strtotime(date('Y-m-d'));
            return max(1, round(($hariIni - $batas) / 86400));
        }

        if ($this->status === self::STATUS_TERLAMBAT && $this->tanggal_kembali_aktual) {
            $batas = strtotime($this->tanggal_kembali_rencana);
            $aktual = strtotime($this->tanggal_kembali_aktual);
            return max(1, round(($aktual - $batas) / 86400));
        }

        return 0;
    }

    /**
     * Render badge status yang cantik dan informatif
     */
    public function getStatusBadge()
    {
        if ($this->status === self::STATUS_SEDANG_PULANG) {
            if ($this->isOverdue()) {
                $hari = $this->getHariTerlambat();
                return '<span class="badge bg-danger shadow-sm px-2 py-1"><i class="fas fa-exclamation-triangle me-1"></i> Telat ' . $hari . ' Hari</span>';
            }
            return '<span class="badge bg-warning text-dark shadow-sm px-2 py-1"><i class="fas fa-clock me-1"></i> Sedang Pulang</span>';
        } elseif ($this->status === self::STATUS_SUDAH_KEMBALI) {
            return '<span class="badge bg-success shadow-sm px-2 py-1"><i class="fas fa-check-circle me-1"></i> Sudah Kembali</span>';
        } elseif ($this->status === self::STATUS_TERLAMBAT) {
            return '<span class="badge bg-danger shadow-sm px-2 py-1"><i class="fas fa-history me-1"></i> Kembali (Terlambat)</span>';
        } elseif ($this->status === self::STATUS_DIBATALKAN) {
            return '<span class="badge bg-secondary shadow-sm px-2 py-1"><i class="fas fa-ban me-1"></i> Dibatalkan</span>';
        }

        return '<span class="badge bg-secondary px-2 py-1">' . Html::encode($this->status) . '</span>';
    }

    /**
     * Format nomor HP/WhatsApp ke format internasional 62...
     */
    public function getCleanWhatsappNumber()
    {
        $phone = $this->no_telp_penjemput;
        if (empty($phone) && $this->santri) {
            $phone = $this->santri->no_telepon_wali ?: $this->santri->ibu_no_telepon;
        }
        if (empty($phone)) {
            return null;
        }

        return \common\components\WhatsappHelper::normalizePhone((string)$phone);
    }

    /**
     * Dapatkan teks pesan pengingat WhatsApp yang sopan & islami
     */
    public function getPesanWaPengingat()
    {
        $santri = $this->santri;
        $namaSantri = $santri ? $santri->nama_lengkap : 'Santri';
        $nis = $santri ? $santri->nis : '-';
        $komplek = $this->komplek ?: ($santri ? $santri->komplek : 'Pondok');
        $kamar = $this->kamar ?: ($santri ? $santri->kamar : '-');
        $namaWali = $this->nama_penjemput ?: ($santri ? ($santri->nama_ayah ?: $santri->nama_ibu) : 'Bapak/Ibu');
        $brandFull = User::getPesantrenBrand()['full'] ?? 'Pondok Pesantren Darul Hikmah';

        $tglBatas = date('d F Y', strtotime($this->tanggal_kembali_rencana));
        $jamBatas = $this->jam_kembali_rencana ?: '17:00';

        if ($this->isOverdue()) {
            $hariTelat = $this->getHariTerlambat();
            $pesan = "Assalamu'alaikum Wr. Wb.\n\n"
                   . "Yth. *{$namaWali}*,\n"
                   . "Wali dari ananda *{$namaSantri}* (NIS: {$nis} • {$komplek} / Kamar {$kamar}).\n\n"
                   . "⚠️ *PEMBERITAHUAN KETERLAMBATAN SANTRI KEMBALI KE PONDOK*\n\n"
                   . "Kami dari Bagian Keamanan & Ketertiban (Kamtib) {$brandFull} menginformasikan bahwa ananda tercatat *BELUM KEMBALI* ke pondok pesantren dan telah melewati batas izin pulang:\n"
                   . "• No. Surat Izin: *{$this->nomor_surat}*\n"
                   . "• Batas Waktu Kembali: *{$tglBatas}*, Pukul *{$jamBatas} WIB*\n"
                   . "• Status: *Terlambat {$hariTelat} Hari*\n\n"
                   . "Mohon agar Bapak/Ibu segera mengantarkan ananda kembali ke pondok pesantren atau memberikan konfirmasi resmi kepada pihak keamanan jika terdapat kendala darurat.\n\n"
                   . "Atas perhatian dan kerjasamanya, kami sampaikan terima kasih.\n"
                   . "Jazakumullahu Khairan Katsiran.\n\n"
                   . "Wassalamu'alaikum Wr. Wb.\n"
                   . "_Bagian Keamanan & Ketertiban (Kamtib) {$brandFull}_";
        } elseif ($this->tanggal_kembali_rencana === date('Y-m-d')) {
            $pesan = "Assalamu'alaikum Wr. Wb.\n\n"
                   . "Yth. *{$namaWali}*,\n"
                   . "Wali dari ananda *{$namaSantri}* (NIS: {$nis} • {$komplek} / Kamar {$kamar}).\n\n"
                   . "⏰ *PENGINGAT: HARI INI JADWAL ANANDA KEMBALI KE PONDOK*\n\n"
                   . "Kami dari Bagian Keamanan & Ketertiban (Kamtib) {$brandFull} mengingatkan bahwa masa izin pulang ananda berakhir *HARI INI*:\n"
                   . "• No. Surat Izin: *{$this->nomor_surat}*\n"
                   . "• Batas Waktu Kembali: *Hari ini, {$tglBatas}*, Paling Lambat Pukul *{$jamBatas} WIB*\n\n"
                   . "Mohon pastikan ananda tiba di pondok tepat waktu dan melapor ke Pos Keamanan dengan membawa Surat Izin Pulang (SIP) untuk verifikasi kedatangan.\n\n"
                   . "Semoga perjalanan ananda kembali ke pondok diberikan kelancaran dan keselamatan.\n"
                   . "Jazakumullahu Khairan Katsiran.\n\n"
                   . "Wassalamu'alaikum Wr. Wb.\n"
                   . "_Bagian Keamanan & Ketertiban (Kamtib) {$brandFull}_";
        } else {
            $sisaHari = max(1, round((strtotime($this->tanggal_kembali_rencana) - strtotime(date('Y-m-d'))) / 86400));
            $pesan = "Assalamu'alaikum Wr. Wb.\n\n"
                   . "Yth. *{$namaWali}*,\n"
                   . "Wali dari ananda *{$namaSantri}* (NIS: {$nis} • {$komplek} / Kamar {$kamar}).\n\n"
                   . "📅 *PENGINGAT JADWAL KEMBALI KE PONDOK PESANTREN*\n\n"
                   . "Kami dari Bagian Keamanan & Ketertiban (Kamtib) {$brandFull} menginformasikan bahwa masa izin pulang ananda tersisa *{$sisaHari} hari lagi*:\n"
                   . "• No. Surat Izin: *{$this->nomor_surat}*\n"
                   . "• Batas Waktu Kembali: *{$tglBatas}*, Pukul *{$jamBatas} WIB*\n\n"
                   . "Mohon mempersiapkan kepulangan ananda agar dapat tiba di pondok tepat waktu sesuai jadwal yang telah ditentukan.\n\n"
                   . "Jazakumullahu Khairan Katsiran.\n\n"
                   . "Wassalamu'alaikum Wr. Wb.\n"
                   . "_Bagian Keamanan & Ketertiban (Kamtib) {$brandFull}_";
        }

        return $pesan;
    }

    /**
     * Dapatkan URL WhatsApp langsung untuk mengirim pesan pengingat
     */
    public function getUrlWaPengingat()
    {
        $phone = $this->getCleanWhatsappNumber();
        if (!$phone) {
            return null;
        }

        $text = $this->getPesanWaPengingat();
        return 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . urlencode($text);
    }


    /**
     * Pilihan standar alasan pulang
     */
    public static function getAlasanList()
    {
        return [
            'Sakit / Rawat Jalan' => 'Sakit / Rawat Jalan / Kontrol Medis',
            'Rawat Inap RS' => 'Rawat Inap Rumah Sakit',
            'Acara Keluarga / Pernikahan' => 'Hajatan / Acara Pernikahan Keluarga Inti',
            'Keluarga Sakit / Berduka' => 'Keluarga Sakit Keras / Berduka Cita',
            'Keperluan Administrasi / KTP' => 'Urusan Administrasi Sipil / KTP / Paspor',
            'Libur Pondok / Semester' => 'Libur Resmi Pondok Pesantren / Semester',
            'Hajat Khusus / Syawalan' => 'Hajat Khusus / Ziarah / Syawalan',
            'Lainnya' => 'Keperluan Lainnya (Tulis di Keterangan)',
        ];
    }

    /**
     * Pilihan standar hubungan penjemput
     */
    public static function getHubunganList()
    {
        return [
            'Ayah Kandung' => 'Ayah Kandung',
            'Ibu Kandung' => 'Ibu Kandung',
            'Wali / Orang Tua Asuh' => 'Wali / Orang Tua Asuh',
            'Kakek / Nenek' => 'Kakek / Nenek',
            'Paman / Bibi' => 'Paman / Bibi',
            'Kakak Kandung' => 'Kakak Kandung',
            'Saudara / Kerabat' => 'Saudara / Kerabat',
            'Pulang Mandiri' => 'Pulang Mandiri (Atas Izin Wali)',
            'Lainnya' => 'Lainnya',
        ];
    }

    /**
     * Pilihan status izin
     */
    public static function getStatusList()
    {
        return [
            self::STATUS_SEDANG_PULANG => 'Sedang Pulang (Di Luar Pondok)',
            self::STATUS_SUDAH_KEMBALI => 'Sudah Kembali (Tepat Waktu)',
            self::STATUS_TERLAMBAT => 'Sudah Kembali (Terlambat)',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
        ];
    }

    /**
     * Sinkronisasi otomatis ke semua sesi absensi terkait saat santri sedang pulang
     * Mengubah status dari Alfa atau belum absen menjadi Pulang/Izin resmi
     */
    public function sinkronisasiPresensiPulang()
    {
        if (empty($this->santri_id) || $this->status !== self::STATUS_SEDANG_PULANG) {
            return false;
        }

        $santri = $this->santri ?: Santri::findOne($this->santri_id);
        if (!$santri) return false;

        $tglMulai = $this->tanggal_pulang ?: date('Y-m-d');
        $tglSelesai = $this->tanggal_kembali_rencana ?: date('Y-m-d');
        $today = date('Y-m-d');

        $tglAkhirSinkron = ($tglSelesai > $today) ? $tglSelesai : $today;

        // Cari semua sesi absensi yang aktif / ada di rentang tanggal pulang
        $querySesi = SesiAbsensi::find()
            ->leftJoin('pengampu p', 'p.id = sesi_absensi.pengampu_id')
            ->where(['or',
                ['sesi_absensi.tanggal' => null],
                ['between', 'sesi_absensi.tanggal', $tglMulai, $tglAkhirSinkron]
            ]);

        $kelasId = $santri->kelas_id;
        $kelasMadinId = $santri->kelas_madin_id;

        $conditions = [
            'or',
            ['and', ['sesi_absensi.kategori' => ['Pesantren', 'Jamaah', 'Makan', 'Kajian']], ['sesi_absensi.pengampu_id' => null]],
        ];
        if (!empty($kelasId)) {
            $conditions[] = ['and', ['sesi_absensi.kategori' => 'Akademik'], ['p.kelas_id' => $kelasId]];
        }
        if (!empty($kelasMadinId)) {
            $conditions[] = ['and', ['sesi_absensi.kategori' => 'Pesantren'], ['p.kelas_id' => $kelasMadinId]];
        }
        $querySesi->andWhere($conditions);

        $daftarSesi = $querySesi->all();

        foreach ($daftarSesi as $sesi) {
            // Cek presensi santri di sesi ini
            $presensiList = Presensi::find()
                ->where(['sesi_id' => $sesi->id, 'santri_id' => $santri->id])
                ->andWhere(['>=', 'waktu_scan', $tglMulai . ' 00:00:00'])
                ->andWhere(['<=', 'waktu_scan', $tglAkhirSinkron . ' 23:59:59'])
                ->all();

            if (!empty($presensiList)) {
                foreach ($presensiList as $pr) {
                    // Jika tercatat Alfa 'A' atau kosong, otomatis ubah jadi Pulang / Izin
                    if ($pr->status_kehadiran === 'A' || $pr->status_kehadiran === 'Alfa') {
                        $pr->status_kehadiran = 'Pulang';
                        $pr->keterangan = "Izin Pulang Resmi (No. Surat: {$this->nomor_surat})";
                        $pr->save(false);
                    }
                }
            } else {
                // Jika sesi aktif hari ini dan santri belum ada data presensi, otomatis catat Pulang
                if ($sesi->status_aktif == 1 || $sesi->tanggal == $today) {
                    $presensiBaru = new Presensi();
                    $presensiBaru->sesi_id = $sesi->id;
                    $presensiBaru->santri_id = $santri->id;
                    $presensiBaru->status_kehadiran = 'Pulang';
                    $presensiBaru->keterangan = "Izin Pulang Resmi (No. Surat: {$this->nomor_surat})";
                    $presensiBaru->waktu_scan = date('Y-m-d H:i:s');
                    $presensiBaru->save(false);
                }
            }
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($this->status === self::STATUS_SEDANG_PULANG) {
            $this->sinkronisasiPresensiPulang();
        }
    }
}

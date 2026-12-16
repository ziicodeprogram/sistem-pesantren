<?php

namespace common\components\ai;

use Yii;
use yii\db\Query;
use common\models\Santri;
use common\models\User;
use common\models\Guru;
use common\models\Kelas;
use common\models\MataPelajaran;
use common\models\Pengampu;
use common\models\Kamar;
use common\models\Dapur;
use common\models\UnitPendidikan;
use common\models\TahunAkademik;
use common\models\Agenda;
use common\models\SesiAbsensi;
use common\models\PeriodeLibur;
use common\models\SantriPulang;
use common\models\SantriSakit;

/**
 * AiToolRegistry
 *
 * Menyediakan:
 * 1. Deklarasi Gemini Function Calling (`functionDeclarations`) yang difilter secara dinamis
 *    berdasarkan role & permission pengguna aktif (Bendahara tidak pernah menerima write tools).
 * 2. Eksekutor 13 Read Tools terparameterisasi (dengan proyeksi kolom ketat anti-PII & batas baris).
 * 3. Eksekutor 4 Write Proposal Tools khusus Admin yang HANYA membuat Approval Proposal (tidak pernah
 *    menulis langsung ke DB tanpa persetujuan eksplisit pengguna).
 */
class AiToolRegistry
{
    const MAX_ROWS = 30;

    /**
     * Kembalikan array `functionDeclarations` sesuai izin role user aktif.
     */
    public static function getGeminiToolDeclarations(array $ctx): array
    {
        $all = self::allDeclarations();
        $allowed = [];
        foreach ($all as $decl) {
            if (AiAccessPolicy::canCallTool($ctx, $decl['name'])) {
                $allowed[] = $decl;
            }
        }
        return $allowed;
    }

    /**
     * Definisi seluruh FunctionDeclarations OpenAPI 3.03 untuk Gemini API
     */
    protected static function allDeclarations(): array
    {
        return [
            // ===================== READ TOOLS (13) =====================
            [
                'name' => 'get_student_data',
                'description' => 'Mengambil profil operasional 1 santri berdasarkan santri_id atau NIS (tanpa data rahasia/NIK/PIN).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'santri_id' => ['type' => 'INTEGER', 'description' => 'ID santri di database'],
                        'nis'       => ['type' => 'STRING',  'description' => 'Nomor Induk Santri (NIS)'],
                    ],
                ],
            ],
            [
                'name' => 'search_students',
                'description' => 'Mencari dan memfilter daftar santri aktif berdasarkan nama, NIS, kelas, komplek, status mukim, atau unit (maks 30 hasil).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query'        => ['type' => 'STRING',  'description' => 'Kata kunci nama atau NIS santri'],
                        'kelas_id'     => ['type' => 'INTEGER', 'description' => 'Filter ID kelas formal atau madin'],
                        'kelas_nama'   => ['type' => 'STRING',  'description' => 'Filter nama kelas (mis. 7A, X IPA, 1 Ula)'],
                        'komplek'      => ['type' => 'STRING',  'description' => 'Filter komplek (Mahmudah, Rohmatullah, Abdan)'],
                        'kode_santri'  => ['type' => 'STRING',  'description' => 'Filter kode santri (CA, CB, A, B)'],
                        'status_mukim' => ['type' => 'STRING',  'description' => 'Mukim atau Non-Mukim'],
                        'jenis_kelamin'=> ['type' => 'STRING',  'description' => 'L atau P'],
                        'unit_id'      => ['type' => 'INTEGER', 'description' => 'Filter unit pendidikan (diabaikan jika user terkunci ke 1 unit)'],
                        'limit'        => ['type' => 'INTEGER', 'description' => 'Jumlah hasil maksimal (1-30, default 15)'],
                    ],
                ],
            ],
            [
                'name' => 'get_teacher_data',
                'description' => 'Mencari atau mengambil daftar guru/ustadz beserta unit mengajarnya.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'guru_id' => ['type' => 'INTEGER', 'description' => 'ID guru tertentu'],
                        'query'   => ['type' => 'STRING',  'description' => 'Cari nama atau NIP guru'],
                        'unit_id' => ['type' => 'INTEGER', 'description' => 'Filter unit pendidikan'],
                        'limit'   => ['type' => 'INTEGER', 'description' => 'Batas jumlah data (maks 30)'],
                    ],
                ],
            ],
            [
                'name' => 'get_teacher_schedule',
                'description' => 'Mengambil jadwal mengajar (tabel pengampu) milik seorang guru/ustadz berdasarkan guru_id atau nama guru.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'guru_id'   => ['type' => 'INTEGER', 'description' => 'ID guru'],
                        'guru_nama' => ['type' => 'STRING',  'description' => 'Nama guru/ustadz'],
                        'hari'      => ['type' => 'STRING',  'description' => 'Filter hari (Senin..Minggu)'],
                        'semester'  => ['type' => 'STRING',  'description' => 'Ganjil atau Genap'],
                    ],
                ],
            ],
            [
                'name' => 'get_class_schedule',
                'description' => 'Mengambil jadwal pelajaran suatu kelas/rombel berdasarkan kelas_id atau nama kelas.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'kelas_id'   => ['type' => 'INTEGER', 'description' => 'ID kelas'],
                        'kelas_nama' => ['type' => 'STRING',  'description' => 'Nama kelas (mis. 7A, 3A, 1 Ula)'],
                        'hari'       => ['type' => 'STRING',  'description' => 'Filter hari (Senin..Minggu)'],
                        'semester'   => ['type' => 'STRING',  'description' => 'Ganjil atau Genap'],
                    ],
                ],
            ],
            [
                'name' => 'check_schedule_conflict',
                'description' => 'Memeriksa bentrok jadwal pada guru atau kelas untuk hari & jam tertentu, sekaligus menyarankan slot waktu alternatif yang kosong.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'hari'                => ['type' => 'STRING',  'description' => 'Hari (Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu)'],
                        'waktu_mulai'         => ['type' => 'STRING',  'description' => 'Jam mulai format HH:MM (mis. 07:00)'],
                        'waktu_selesai'       => ['type' => 'STRING',  'description' => 'Jam selesai format HH:MM (mis. 08:30)'],
                        'guru_id'             => ['type' => 'INTEGER', 'description' => 'ID guru yang diperiksa'],
                        'kelas_id'            => ['type' => 'INTEGER', 'description' => 'ID kelas yang diperiksa'],
                        'exclude_pengampu_id' => ['type' => 'INTEGER', 'description' => 'ID jadwal yang sedang akan dipindahkan agar tidak bentrok dengan dirinya sendiri'],
                    ],
                    'required' => ['hari'],
                ],
            ],
            [
                'name' => 'get_attendance_data',
                'description' => 'Mengambil ringkasan & data absensi santri (Akademik/Sekolah, Pesantren/Madin, Makan, Jamaah) atau kehadiran guru pada periode tanggal tertentu.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'tanggal_mulai'   => ['type' => 'STRING',  'description' => 'Tanggal mulai YYYY-MM-DD (default hari ini)'],
                        'tanggal_selesai' => ['type' => 'STRING',  'description' => 'Tanggal selesai YYYY-MM-DD (default sama dengan tanggal_mulai)'],
                        'kategori'        => ['type' => 'STRING',  'description' => 'Filter kategori sesi: Akademik, Pesantren, Makan, Jamaah'],
                        'kelas_id'        => ['type' => 'INTEGER', 'description' => 'Filter kelas tertentu'],
                        'santri_id'       => ['type' => 'INTEGER', 'description' => 'Filter santri tertentu'],
                        'tipe'            => ['type' => 'STRING',  'description' => 'santri (default) atau guru'],
                    ],
                ],
            ],
            [
                'name' => 'get_academic_summary',
                'description' => 'Mengambil ringkasan data akademik & nilai santri (rata-rata per kelas/mapel, distribusi grade, atau nilai per santri).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'kelas_id'          => ['type' => 'INTEGER', 'description' => 'Filter ID kelas'],
                        'mata_pelajaran_id' => ['type' => 'INTEGER', 'description' => 'Filter ID mata pelajaran'],
                        'santri_id'         => ['type' => 'INTEGER', 'description' => 'Filter ID santri tertentu'],
                        'unit_id'           => ['type' => 'INTEGER', 'description' => 'Filter ID unit'],
                    ],
                ],
            ],
            [
                'name' => 'get_room_availability',
                'description' => 'Memeriksa daftar kamar asrama, kapasitas, jumlah penghuni aktif, dan sisa tempat kosong.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'komplek'        => ['type' => 'STRING',  'description' => 'Filter gedung/komplek (Mahmudah, Rohmatullah, Abdan)'],
                        'jenis_kelamin'  => ['type' => 'STRING',  'description' => 'Filter Putra/L atau Putri/P'],
                        'hanya_tersedia' => ['type' => 'BOOLEAN', 'description' => 'Jika true, hanya tampilkan kamar yang masih memiliki slot kosong'],
                    ],
                ],
            ],
            [
                'name' => 'get_pondok_activities',
                'description' => 'Mengambil data agenda kegiatan pondok, sesi rutinan, periode libur aktif, santri izin pulang, dan santri sakit.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'jenis' => ['type' => 'STRING', 'description' => 'semua (default), agenda, libur, izin_pulang, sakit, sesi_rutin'],
                    ],
                ],
            ],
            [
                'name' => 'get_financial_summary',
                'description' => 'READ-ONLY: Mengambil ringkasan dan analisis keuangan (tagihan, pembayaran masuk, tunggakan, pemasukan eksternal, pengeluaran kas, penggajian) serta perbandingan antar periode.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'tanggal_mulai'      => ['type' => 'STRING', 'description' => 'Tanggal awal periode utama YYYY-MM-DD (default awal bulan ini)'],
                        'tanggal_selesai'    => ['type' => 'STRING', 'description' => 'Tanggal akhir periode utama YYYY-MM-DD (default hari ini)'],
                        'bandingkan_mulai'   => ['type' => 'STRING', 'description' => 'Opsional: tanggal awal periode pembanding YYYY-MM-DD'],
                        'bandingkan_selesai' => ['type' => 'STRING', 'description' => 'Opsional: tanggal akhir periode pembanding YYYY-MM-DD'],
                        'unit_id'            => ['type' => 'INTEGER', 'description' => 'Opsional filter unit (hanya berlaku bagi Super Admin / Bendahara Pusat)'],
                    ],
                ],
            ],
            [
                'name' => 'get_payment_data',
                'description' => 'READ-ONLY: Mengambil daftar tagihan santri, analisis tunggakan, dan riwayat transaksi pembayaran sesuai filter (maks 30 baris).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'status_tagihan'  => ['type' => 'STRING',  'description' => 'Filter status: Lunas, Belum Lunas, atau semua'],
                        'santri_id'       => ['type' => 'INTEGER', 'description' => 'Filter ID santri tertentu'],
                        'santri_query'    => ['type' => 'STRING',  'description' => 'Cari nama atau NIS santri'],
                        'hanya_jatuh_tempo' => ['type' => 'BOOLEAN', 'description' => 'Jika true, hanya tampilkan tagihan belum lunas yang sudah lewat jatuh tempo'],
                        'tanggal_mulai'   => ['type' => 'STRING',  'description' => 'Filter pembayaran dari tanggal YYYY-MM-DD'],
                        'tanggal_selesai' => ['type' => 'STRING',  'description' => 'Filter pembayaran sampai tanggal YYYY-MM-DD'],
                        'limit'           => ['type' => 'INTEGER', 'description' => 'Jumlah data (1-30, default 20)'],
                    ],
                ],
            ],
            [
                'name' => 'get_reference_options',
                'description' => 'Mengambil daftar master ID & nama (unit pendidikan, kelas, mata pelajaran, tahun akademik aktif, dapur) untuk keperluan validasi parameter.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'jenis'   => ['type' => 'STRING',  'description' => 'unit, kelas, mapel, tahun_akademik, dapur, atau semua'],
                        'unit_id' => ['type' => 'INTEGER', 'description' => 'Filter unit tertentu'],
                        'query'   => ['type' => 'STRING',  'description' => 'Kata kunci pencarian nama'],
                    ],
                ],
            ],

            // ===================== WRITE PROPOSAL TOOLS (5 — ADMIN ONLY, NO DELETE, NO FINANCE) =====================
            [
                'name' => 'create_operational_data',
                'description' => 'KHUSUS ADMIN (BUTUH APPROVAL, HANYA TAMBAH/CREATE — BUKAN HAPUS): Mengajukan penambahan 1 data operasional non-keuangan baru. Entitas yang didukung: santri, guru, kelas, mata_pelajaran, kamar, agenda, periode_libur, sesi_absensi, santri_sakit, santri_pulang. DILARANG KERAS untuk data keuangan (tagihan, pembayaran, kas, gaji, saldo), user/role, atau penghapusan data.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'entity' => [
                            'type' => 'STRING',
                            'description' => 'Entitas tujuan (HANYA: santri, guru, kelas, mata_pelajaran, kamar, agenda, periode_libur, sesi_absensi, santri_sakit, santri_pulang)',
                        ],
                        'fields' => [
                            'type' => 'OBJECT',
                            'description' => 'Kolom data baru sesuai entitas. santri: {nis, nama_lengkap, jenis_kelamin (L|P), tempat_lahir, tanggal_lahir (YYYY-MM-DD), unit_id, komplek (Mahmudah|Rohmatullah|Abdan), kode_santri (CA|CB|A|B), status_mukim (Mukim|Non-Mukim), kelas_id, kamar_id, alamat_lengkap, nama_ayah, nama_ibu}. guru: {nama_lengkap, jenis_kelamin (L|P), unit_id, nip, pendidikan_terakhir, no_telepon, alamat}. kelas: {nama_kelas, unit_id, guru_id (wali kelas), tahun_akademik_id, kapasitas}. mata_pelajaran: {kode_mapel, nama_mapel, unit_id, kelompok, nama_kitab}. kamar: {nama_kamar, gedung_komplek (Mahmudah|Rohmatullah|Abdan), jenis_kelamin (L|P), kapasitas, wali_kamar, lantai, keterangan}. agenda: {nama_kegiatan, tanggal_mulai (YYYY-MM-DD), tanggal_selesai, kategori (Libur|Ujian|Kegiatan|Rapat|Lainnya), keterangan, unit_id}. periode_libur: {nama_libur, tanggal_mulai, tanggal_selesai, kategori (sekolah|madin_pondok|semua), jenis_agenda (libur|uts|uas|ujian_khusus|kegiatan), keterangan, unit_id}. sesi_absensi: {nama_sesi, kategori (Jamaah|Makan|Madin|Rutinan|Formal), waktu_mulai (HH:MM), waktu_selesai (HH:MM), hari_rutinan, komplek_target, dapur_id (wajib jika Makan), unit_id}. santri_sakit: {santri_id, keluhan, tanggal_mulai, status, diagnosa, suhu_tubuh, obat_tindakan, keterangan}. santri_pulang: {santri_id, tanggal_pulang, tanggal_kembali_rencana, alasan, nama_penjemput, hubungan_penjemput, keterangan}.',
                        ],
                        'alasan' => ['type' => 'STRING', 'description' => 'Alasan singkat penambahan data'],
                    ],
                    'required' => ['entity', 'fields'],
                ],
            ],
            [
                'name' => 'create_schedule',
                'description' => 'KHUSUS ADMIN (BUTUH APPROVAL): Mengajukan pembuatan jadwal pelajaran baru (tabel pengampu). Tidak langsung disimpan sebelum pengguna menekan tombol Setujui.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'unit_id'           => ['type' => 'INTEGER', 'description' => 'ID unit pendidikan'],
                        'tahun_akademik_id' => ['type' => 'INTEGER', 'description' => 'ID tahun akademik (opsional, otomatis pakai yang aktif)'],
                        'kelas_id'          => ['type' => 'INTEGER', 'description' => 'ID kelas'],
                        'mata_pelajaran_id' => ['type' => 'INTEGER', 'description' => 'ID mata pelajaran'],
                        'guru_id'           => ['type' => 'INTEGER', 'description' => 'ID guru pengampu'],
                        'semester'          => ['type' => 'STRING',  'description' => 'Ganjil atau Genap'],
                        'hari'              => ['type' => 'STRING',  'description' => 'Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, atau Minggu'],
                        'waktu_mulai'       => ['type' => 'STRING',  'description' => 'Jam mulai HH:MM (mis. 08:00)'],
                        'waktu_selesai'     => ['type' => 'STRING',  'description' => 'Jam selesai HH:MM (mis. 09:30)'],
                        'alasan'            => ['type' => 'STRING',  'description' => 'Alasan singkat pembuatan jadwal'],
                    ],
                    'required' => ['kelas_id', 'mata_pelajaran_id', 'guru_id', 'hari', 'waktu_mulai', 'waktu_selesai'],
                ],
            ],
            [
                'name' => 'update_schedule',
                'description' => 'KHUSUS ADMIN (BUTUH APPROVAL): Mengajukan perubahan jadwal pelajaran (pindah hari/jam/guru) pada tabel pengampu dengan pratinjau sebelum & sesudah.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'pengampu_id'   => ['type' => 'INTEGER', 'description' => 'ID jadwal pengampu yang akan diubah'],
                        'hari'          => ['type' => 'STRING',  'description' => 'Hari baru (Senin..Minggu)'],
                        'waktu_mulai'   => ['type' => 'STRING',  'description' => 'Jam mulai baru HH:MM'],
                        'waktu_selesai' => ['type' => 'STRING',  'description' => 'Jam selesai baru HH:MM'],
                        'guru_id'       => ['type' => 'INTEGER', 'description' => 'Opsional: ID guru pengganti'],
                        'kelas_id'      => ['type' => 'INTEGER', 'description' => 'Opsional: ID kelas baru'],
                        'alasan'        => ['type' => 'STRING',  'description' => 'Alasan perubahan (mis. menyelesaikan bentrok jadwal)'],
                    ],
                    'required' => ['pengampu_id'],
                ],
            ],
            [
                'name' => 'update_room_assignment',
                'description' => 'KHUSUS ADMIN (BUTUH APPROVAL): Mengajukan pemindahan/penempatan kamar asrama santri setelah validasi kapasitas & jenis kelamin kamar.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'santri_id' => ['type' => 'INTEGER', 'description' => 'ID santri'],
                        'kamar_id'  => ['type' => 'INTEGER', 'description' => 'ID kamar tujuan'],
                        'alasan'    => ['type' => 'STRING',  'description' => 'Alasan pemindahan kamar'],
                    ],
                    'required' => ['santri_id', 'kamar_id'],
                ],
            ],
            [
                'name' => 'update_operational_data',
                'description' => 'KHUSUS ADMIN (BUTUH APPROVAL): Mengajukan pembuatan/pembaruan data operasional yang diizinkan (entity: agenda, sesi_absensi, atau santri_operational). DILARANG untuk modul keuangan, user, role, atau struktur DB.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'entity'    => ['type' => 'STRING',  'description' => 'Hanya boleh: agenda, sesi_absensi, atau santri_operational'],
                        'action'    => ['type' => 'STRING',  'description' => 'create (khusus agenda) atau update'],
                        'record_id' => ['type' => 'INTEGER', 'description' => 'ID record yang diubah (wajib untuk update)'],
                        'fields'    => ['type' => 'OBJECT',  'description' => 'Pasangan kolom dan nilai baru sesuai entity. Untuk agenda: nama_kegiatan, tanggal_mulai (YYYY-MM-DD), tanggal_selesai (YYYY-MM-DD), kategori (Libur|Ujian|Kegiatan|Rapat|Lainnya), keterangan. Untuk sesi_absensi: nama_sesi, hari_rutinan, waktu_mulai, waktu_selesai, komplek_target. Untuk santri_operational: komplek, kode_santri, status_mukim, dapur_id, tingkatan_quran.'],
                        'alasan'    => ['type' => 'STRING',  'description' => 'Alasan perubahan'],
                    ],
                    'required' => ['entity', 'action', 'fields'],
                ],
            ],
        ];
    }

    /**
     * Eksekusi 1 tool secara terkontrol dengan penegakan policy & audit log
     *
     * @return array ['ok' => bool, 'data' => ..., 'proposal' => array|null, 'error' => string|null]
     */
    public static function executeTool(array $ctx, string $toolName, array $args): array
    {
        $toolName = trim($toolName);

        // 1. Cek otorisasi tool terhadap role context
        if (!AiAccessPolicy::canCallTool($ctx, $toolName)) {
            $reason = AiAccessPolicy::isWriteTool($toolName)
                ? "Role '{$ctx['role_label']}' bersifat READ-ONLY dan tidak diizinkan memanggil fungsi perubahan '{$toolName}'."
                : "Role '{$ctx['role_label']}' tidak memiliki izin mengakses fungsi '{$toolName}'.";

            AiAuditLogger::record($ctx, [
                'event_type'       => 'tool_denied',
                'tool_name'        => $toolName,
                'request_summary'  => json_encode(AiAuditLogger::redactSensitive($args), JSON_UNESCAPED_UNICODE),
                'execution_status' => 'denied',
                'failure_reason'   => $reason,
            ]);

            return ['ok' => false, 'error' => $reason, 'proposal' => null];
        }

        try {
            switch ($toolName) {
                case 'get_student_data':         $res = self::toolGetStudentData($ctx, $args); break;
                case 'search_students':          $res = self::toolSearchStudents($ctx, $args); break;
                case 'get_teacher_data':         $res = self::toolGetTeacherData($ctx, $args); break;
                case 'get_teacher_schedule':     $res = self::toolGetTeacherSchedule($ctx, $args); break;
                case 'get_class_schedule':       $res = self::toolGetClassSchedule($ctx, $args); break;
                case 'check_schedule_conflict':  $res = self::toolCheckScheduleConflict($ctx, $args); break;
                case 'get_attendance_data':      $res = self::toolGetAttendanceData($ctx, $args); break;
                case 'get_academic_summary':     $res = self::toolGetAcademicSummary($ctx, $args); break;
                case 'get_room_availability':    $res = self::toolGetRoomAvailability($ctx, $args); break;
                case 'get_pondok_activities':    $res = self::toolGetPondokActivities($ctx, $args); break;
                case 'get_financial_summary':    $res = self::toolGetFinancialSummary($ctx, $args); break;
                case 'get_payment_data':         $res = self::toolGetPaymentData($ctx, $args); break;
                case 'get_reference_options':    $res = self::toolGetReferenceOptions($ctx, $args); break;
                // Write Proposal Tools (selalu menghasilkan proposal, TIDAK langsung commit ke DB, TIDAK ADA DELETE)
                case 'create_operational_data':  return self::toolProposeCreateOperationalData($ctx, $args);
                case 'create_schedule':          return self::toolProposeCreateSchedule($ctx, $args);
                case 'update_schedule':          return self::toolProposeUpdateSchedule($ctx, $args);
                case 'update_room_assignment':   return self::toolProposeUpdateRoomAssignment($ctx, $args);
                case 'update_operational_data':  return self::toolProposeUpdateOperationalData($ctx, $args);
                default:
                    throw new \InvalidArgumentException("Fungsi '{$toolName}' tidak terdaftar.");
            }

            AiAuditLogger::record($ctx, [
                'event_type'       => 'tool_read',
                'tool_name'        => $toolName,
                'target_resource'  => $res['_resource'] ?? $toolName,
                'request_summary'  => json_encode(AiAuditLogger::redactSensitive($args), JSON_UNESCAPED_UNICODE),
                'execution_status' => 'ok',
            ]);
            unset($res['_resource']);

            return ['ok' => true, 'data' => $res, 'proposal' => null];
        } catch (\Throwable $e) {
            AiAuditLogger::record($ctx, [
                'event_type'       => AiAccessPolicy::isWriteTool($toolName) ? 'proposal_failed' : 'tool_error',
                'tool_name'        => $toolName,
                'request_summary'  => json_encode(AiAuditLogger::redactSensitive($args), JSON_UNESCAPED_UNICODE),
                'execution_status' => 'failed',
                'failure_reason'   => $e->getMessage(),
            ]);
            return ['ok' => false, 'error' => $e->getMessage(), 'proposal' => null];
        }
    }

    // =========================================================================
    // HELPERS: NORMALISASI & UNIT SCOPING
    // =========================================================================

    protected static function normalizeHari(string $hari): string
    {
        $map = [
            'senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu',
            'kamis' => 'Kamis', 'jumat' => 'Jumat', "jum'at" => 'Jumat',
            'sabtu' => 'Sabtu', 'minggu' => 'Minggu', 'ahad' => 'Minggu',
        ];
        $k = strtolower(trim($hari));
        if (!isset($map[$k])) {
            throw new \InvalidArgumentException("Hari '{$hari}' tidak valid. Gunakan Senin–Minggu.");
        }
        return $map[$k];
    }

    protected static function normalizeTime(string $time): string
    {
        $t = str_replace('.', ':', trim($time));
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $t, $m)) {
            return sprintf('%02d:%02d:%02d', (int)$m[1], (int)$m[2], isset($m[3]) ? (int)$m[3] : 0);
        }
        throw new \InvalidArgumentException("Format jam '{$time}' tidak valid. Gunakan format HH:MM (mis. 07:30).");
    }

    protected static function resolveScopedUnitId(array $ctx, $requestedUnitId = null): ?int
    {
        if (!empty($ctx['is_unit_scoped'])) {
            $uId = (int)$ctx['unit_id'];
            if ($requestedUnitId !== null && $requestedUnitId !== '' && (int)$requestedUnitId !== $uId) {
                throw new \yii\web\ForbiddenHttpException("Akses ditolak: Cakupan Anda terbatas pada {$ctx['unit_name']} (Unit ID {$uId}).");
            }
            return $uId;
        }
        return ($requestedUnitId !== null && $requestedUnitId !== '') ? (int)$requestedUnitId : null;
    }

    // =========================================================================
    // IMPLEMENTASI 13 READ TOOLS (STRICT PROJECTION, PARAMETERIZED, LIMITED)
    // =========================================================================

    protected static function toolGetStudentData(array $ctx, array $args): array
    {
        $q = Santri::find()->with(['unit', 'kelas', 'kelasMadin', 'dapur', 'kamarRelasi']);
        if (!empty($args['santri_id'])) {
            $q->andWhere(['id' => (int)$args['santri_id']]);
        } elseif (!empty($args['nis'])) {
            $q->andWhere(['nis' => trim((string)$args['nis'])]);
        } else {
            throw new \InvalidArgumentException('Harap sertakan santri_id atau nis.');
        }

        $santri = $q->one();
        if (!$santri) {
            return ['_resource' => 'santri', 'found' => false, 'message' => 'Santri tidak ditemukan.'];
        }

        if (!empty($ctx['is_unit_scoped'])) {
            AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
        }

        // Strict projection — TANPA NIK, No KK, PIN, password, berkas, nomor HP pribadi
        return [
            '_resource' => 'santri#' . $santri->id,
            'found' => true,
            'santri' => [
                'id'              => (int)$santri->id,
                'nis'             => $santri->nis,
                'kode_santri'     => $santri->kode_santri,
                'nama_lengkap'    => $santri->nama_lengkap,
                'jenis_kelamin'   => $santri->jenis_kelamin,
                'status_aktif'    => (int)$santri->status_aktif === 1 ? 'Aktif' : 'Non-Aktif',
                'status_mukim'    => $santri->status_mukim,
                'unit_id'         => $santri->unit_id ? (int)$santri->unit_id : null,
                'unit'            => $santri->unit ? $santri->unit->nama_unit : '-',
                'kelas_formal'    => $santri->kelas ? $santri->kelas->nama_kelas : '-',
                'kelas_madin'     => $santri->kelasMadin ? $santri->kelasMadin->nama_kelas : '-',
                'komplek'         => $santri->komplek ?: '-',
                'kamar_id'        => $santri->kamar_id ? (int)$santri->kamar_id : null,
                'kamar'           => $santri->kamar ?: '-',
                'dapur'           => $santri->dapur ? $santri->dapur->nama_dapur : '-',
                'tingkatan_quran' => $santri->tingkatan_quran ?: '-',
                'is_tahfidz'      => (bool)$santri->is_tahfidz,
            ],
        ];
    }

    protected static function toolSearchStudents(array $ctx, array $args): array
    {
        $hasSpecificFilter = !empty($args['query'])
            || !empty($args['kelas_id'])
            || !empty($args['kelas_nama'])
            || !empty($args['komplek'])
            || !empty($args['kode_santri'])
            || !empty($args['status_mukim'])
            || !empty($args['jenis_kelamin'])
            || !empty($args['unit_id']);

        // Kebijakan anti-dump: tanpa filter spesifik, batasi ketat maksimal 15 ringkasan
        $maxCap = $hasSpecificFilter ? self::MAX_ROWS : 15;
        $limit = max(1, min($maxCap, (int)($args['limit'] ?? 15)));
        $unitId = self::resolveScopedUnitId($ctx, $args['unit_id'] ?? null);

        $q = (new Query())
            ->select([
                's.id', 's.nis', 's.kode_santri', 's.nama_lengkap', 's.jenis_kelamin',
                's.komplek', 's.kamar', 's.status_mukim', 's.unit_id',
                'nama_unit' => 'u.nama_unit',
                'kelas_formal' => 'kf.nama_kelas',
                'kelas_madin' => 'km.nama_kelas',
            ])
            ->from(['s' => 'santri'])
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = s.unit_id')
            ->leftJoin(['kf' => 'kelas'], 'kf.id = s.kelas_id')
            ->leftJoin(['km' => 'kelas'], 'km.id = s.kelas_madin_id')
            ->where(['s.status_aktif' => 1]);

        if ($unitId !== null) {
            $q->andWhere(['s.unit_id' => $unitId]);
        }
        if (!empty($args['query'])) {
            $kw = trim((string)$args['query']);
            $q->andWhere(['or', ['ilike', 's.nama_lengkap', $kw], ['ilike', 's.nis', $kw]]);
        }
        if (!empty($args['kelas_id'])) {
            $kid = (int)$args['kelas_id'];
            $q->andWhere(['or', ['s.kelas_id' => $kid], ['s.kelas_madin_id' => $kid]]);
        }
        if (!empty($args['kelas_nama'])) {
            $kn = trim((string)$args['kelas_nama']);
            $q->andWhere(['or', ['ilike', 'kf.nama_kelas', $kn], ['ilike', 'km.nama_kelas', $kn]]);
        }
        if (!empty($args['komplek'])) {
            $q->andWhere(['ilike', 's.komplek', trim((string)$args['komplek'])]);
        }
        if (!empty($args['kode_santri'])) {
            $q->andWhere(['s.kode_santri' => strtoupper(trim((string)$args['kode_santri']))]);
        }
        if (!empty($args['status_mukim'])) {
            $q->andWhere(['ilike', 's.status_mukim', trim((string)$args['status_mukim'])]);
        }
        if (!empty($args['jenis_kelamin'])) {
            $q->andWhere(['s.jenis_kelamin' => strtoupper(trim((string)$args['jenis_kelamin']))]);
        }

        $total = (int)(clone $q)->count();
        $rows = $q->orderBy(['s.nama_lengkap' => SORT_ASC])->limit($limit)->all();

        $result = [
            '_resource' => 'santri',
            'total_cocok' => $total,
            'ditampilkan' => count($rows),
            'unit_scope'  => $ctx['unit_name'],
            'items'       => $rows,
        ];
        if (!$hasSpecificFilter && $total > count($rows)) {
            $result['catatan_privasi'] = 'Hanya menampilkan ringkasan terbatas tanpa data pribadi sensitif. Gunakan filter spesifik (nama/NIS/kelas/komplek/unit) untuk pencarian lebih terarah.';
        }
        return $result;
    }

    protected static function toolGetTeacherData(array $ctx, array $args): array
    {
        $limit = max(1, min(self::MAX_ROWS, (int)($args['limit'] ?? 20)));
        $unitId = self::resolveScopedUnitId($ctx, $args['unit_id'] ?? null);

        $q = (new Query())
            ->select([
                'g.id', 'g.nip', 'g.nama_lengkap', 'g.jenis_kelamin',
                'g.pendidikan_terakhir', 'g.unit_id', 'g.status_aktif',
                'nama_unit' => 'u.nama_unit',
            ])
            ->from(['g' => 'guru'])
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = g.unit_id');

        if (!empty($args['guru_id'])) {
            $q->andWhere(['g.id' => (int)$args['guru_id']]);
        }
        if (!empty($args['query'])) {
            $kw = trim((string)$args['query']);
            $q->andWhere(['or', ['ilike', 'g.nama_lengkap', $kw], ['ilike', 'g.nip', $kw]]);
        }
        if ($unitId !== null) {
            $guruIdsInUnit = (new Query())->select('guru_id')->from('guru_unit')->where(['unit_id' => $unitId])->column();
            $q->andWhere(['or', ['g.unit_id' => $unitId], ['g.id' => $guruIdsInUnit ?: [0]]]);
        }

        $total = (int)(clone $q)->count();
        $rows = $q->orderBy(['g.nama_lengkap' => SORT_ASC])->limit($limit)->all();

        return [
            '_resource'   => 'guru',
            'total_cocok' => $total,
            'ditampilkan' => count($rows),
            'items'       => $rows,
        ];
    }

    protected static function toolGetTeacherSchedule(array $ctx, array $args): array
    {
        $unitId = self::resolveScopedUnitId($ctx);
        $q = (new Query())
            ->select([
                'p.id', 'p.unit_id', 'p.hari', 'p.waktu_mulai', 'p.waktu_selesai', 'p.semester',
                'p.guru_id', 'p.kelas_id', 'p.mata_pelajaran_id',
                'guru'  => 'g.nama_lengkap',
                'kelas' => 'k.nama_kelas',
                'mapel' => 'm.nama_mapel',
                'unit'  => 'u.nama_unit',
            ])
            ->from(['p' => 'pengampu'])
            ->innerJoin(['g' => 'guru'], 'g.id = p.guru_id')
            ->innerJoin(['k' => 'kelas'], 'k.id = p.kelas_id')
            ->innerJoin(['m' => 'mata_pelajaran'], 'm.id = p.mata_pelajaran_id')
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = p.unit_id');

        if ($unitId !== null) {
            $q->andWhere(['p.unit_id' => $unitId]);
        }
        if (!empty($args['guru_id'])) {
            $q->andWhere(['p.guru_id' => (int)$args['guru_id']]);
        } elseif (!empty($args['guru_nama'])) {
            $q->andWhere(['ilike', 'g.nama_lengkap', trim((string)$args['guru_nama'])]);
        }
        if (!empty($args['hari'])) {
            $q->andWhere(['ilike', 'p.hari', self::normalizeHari((string)$args['hari'])]);
        }
        if (!empty($args['semester'])) {
            $q->andWhere(['ilike', 'p.semester', trim((string)$args['semester'])]);
        }

        $rows = $q->orderBy(['p.hari' => SORT_ASC, 'p.waktu_mulai' => SORT_ASC])->limit(self::MAX_ROWS)->all();
        return ['_resource' => 'pengampu', 'total' => count($rows), 'jadwal' => $rows];
    }

    protected static function toolGetClassSchedule(array $ctx, array $args): array
    {
        $unitId = self::resolveScopedUnitId($ctx);
        $q = (new Query())
            ->select([
                'p.id', 'p.unit_id', 'p.hari', 'p.waktu_mulai', 'p.waktu_selesai', 'p.semester',
                'p.guru_id', 'p.kelas_id', 'p.mata_pelajaran_id',
                'guru'  => 'g.nama_lengkap',
                'kelas' => 'k.nama_kelas',
                'mapel' => 'm.nama_mapel',
                'unit'  => 'u.nama_unit',
            ])
            ->from(['p' => 'pengampu'])
            ->innerJoin(['g' => 'guru'], 'g.id = p.guru_id')
            ->innerJoin(['k' => 'kelas'], 'k.id = p.kelas_id')
            ->innerJoin(['m' => 'mata_pelajaran'], 'm.id = p.mata_pelajaran_id')
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = p.unit_id');

        if ($unitId !== null) {
            $q->andWhere(['p.unit_id' => $unitId]);
        }
        if (!empty($args['kelas_id'])) {
            $q->andWhere(['p.kelas_id' => (int)$args['kelas_id']]);
        } elseif (!empty($args['kelas_nama'])) {
            $q->andWhere(['ilike', 'k.nama_kelas', trim((string)$args['kelas_nama'])]);
        }
        if (!empty($args['hari'])) {
            $q->andWhere(['ilike', 'p.hari', self::normalizeHari((string)$args['hari'])]);
        }
        if (!empty($args['semester'])) {
            $q->andWhere(['ilike', 'p.semester', trim((string)$args['semester'])]);
        }

        $rows = $q->orderBy(['p.hari' => SORT_ASC, 'p.waktu_mulai' => SORT_ASC])->limit(self::MAX_ROWS)->all();
        return ['_resource' => 'pengampu', 'total' => count($rows), 'jadwal' => $rows];
    }

    protected static function toolCheckScheduleConflict(array $ctx, array $args): array
    {
        $hari = self::normalizeHari((string)($args['hari'] ?? 'Senin'));
        $guruId = !empty($args['guru_id']) ? (int)$args['guru_id'] : null;
        $kelasId = !empty($args['kelas_id']) ? (int)$args['kelas_id'] : null;
        $excludeId = !empty($args['exclude_pengampu_id']) ? (int)$args['exclude_pengampu_id'] : null;

        if ($kelasId !== null && !empty($ctx['is_unit_scoped'])) {
            $k = Kelas::findOne($kelasId);
            if (!$k) {
                throw new \InvalidArgumentException('Kelas tidak ditemukan.');
            }
            AiAccessPolicy::assertUnitScope($ctx, (int)$k->unit_id);
        }

        if ($guruId !== null && !empty($ctx['is_unit_scoped'])) {
            $g = Guru::findOne($guruId);
            if (!$g) {
                throw new \InvalidArgumentException('Guru tidak ditemukan.');
            }
            $scopeUnitId = (int)$ctx['unit_id'];
            $teachesInUnit = ((int)$g->unit_id === $scopeUnitId)
                || Pengampu::find()->where(['guru_id' => $guruId, 'unit_id' => $scopeUnitId])->exists();
            if (!$teachesInUnit) {
                throw new \yii\web\ForbiddenHttpException("Akses ditolak: Guru tersebut tidak bertugas pada cakupan {$ctx['unit_name']} (Unit ID {$scopeUnitId}).");
            }
        }

        $unitScopeForConflict = !empty($ctx['is_unit_scoped']) ? (int)$ctx['unit_id'] : null;

        $conflicts = [];
        $slotRequested = null;
        if (!empty($args['waktu_mulai']) && !empty($args['waktu_selesai']) && ($guruId || $kelasId)) {
            $mulai = self::normalizeTime((string)$args['waktu_mulai']);
            $selesai = self::normalizeTime((string)$args['waktu_selesai']);
            $slotRequested = substr($mulai, 0, 5) . ' - ' . substr($selesai, 0, 5);
            $conflicts = AiApprovalService::detectPengampuConflicts(
                $hari,
                $mulai,
                $selesai,
                $guruId ?: 0,
                $kelasId ?: 0,
                $excludeId,
                $unitScopeForConflict
            );
        }

        // Ambil seluruh jadwal terpakai hari tersebut untuk guru & kelas guna mencari slot bebas
        $busyQ = (new Query())
            ->select(['p.id', 'p.waktu_mulai', 'p.waktu_selesai', 'p.guru_id', 'p.kelas_id', 'mapel' => 'm.nama_mapel', 'kelas' => 'k.nama_kelas', 'guru' => 'g.nama_lengkap'])
            ->from(['p' => 'pengampu'])
            ->leftJoin(['m' => 'mata_pelajaran'], 'm.id = p.mata_pelajaran_id')
            ->leftJoin(['k' => 'kelas'], 'k.id = p.kelas_id')
            ->leftJoin(['g' => 'guru'], 'g.id = p.guru_id')
            ->where(['ilike', 'p.hari', $hari]);

        if (!empty($ctx['is_unit_scoped'])) {
            $busyQ->andWhere(['p.unit_id' => (int)$ctx['unit_id']]);
        }
        if ($excludeId !== null) {
            $busyQ->andWhere(['!=', 'p.id', $excludeId]);
        }
        $orCond = ['or'];
        if ($guruId) $orCond[] = ['p.guru_id' => $guruId];
        if ($kelasId) $orCond[] = ['p.kelas_id' => $kelasId];
        if (count($orCond) > 1) {
            $busyQ->andWhere($orCond);
        }

        $busyRows = $busyQ->orderBy(['p.waktu_mulai' => SORT_ASC])->limit(self::MAX_ROWS)->all();

        // Hitung rekomendasi slot standar 90 menit yang bebas di antara 07:00 - 16:00
        $candidateSlots = [
            ['07:00:00', '08:30:00'],
            ['08:30:00', '10:00:00'],
            ['10:00:00', '11:30:00'],
            ['12:30:00', '14:00:00'],
            ['14:00:00', '15:30:00'],
        ];
        $freeSlots = [];
        foreach ($candidateSlots as [$cs, $ce]) {
            $overlap = false;
            foreach ($busyRows as $b) {
                if (!empty($b['waktu_mulai']) && !empty($b['waktu_selesai'])) {
                    if ($b['waktu_mulai'] < $ce && $b['waktu_selesai'] > $cs) {
                        $overlap = true;
                        break;
                    }
                }
            }
            if (!$overlap) {
                $freeSlots[] = substr($cs, 0, 5) . ' - ' . substr($ce, 0, 5);
            }
        }

        return [
            '_resource'      => 'pengampu:conflict',
            'hari'           => $hari,
            'slot_diperiksa' => $slotRequested,
            'ada_bentrok'    => !empty($conflicts),
            'daftar_bentrok' => $conflicts,
            'jadwal_terisi'  => $busyRows,
            'rekomendasi_slot_bebas' => $freeSlots,
        ];
    }

    protected static function toolGetAttendanceData(array $ctx, array $args): array
    {
        date_default_timezone_set('Asia/Jakarta');
        $tglMulai = !empty($args['tanggal_mulai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['tanggal_mulai'])
            ? (string)$args['tanggal_mulai'] : date('Y-m-d');
        $tglSelesai = !empty($args['tanggal_selesai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['tanggal_selesai'])
            ? (string)$args['tanggal_selesai'] : $tglMulai;
        $tipe = strtolower(trim((string)($args['tipe'] ?? 'santri')));
        $unitId = self::resolveScopedUnitId($ctx);

        if ($tipe === 'guru') {
            $q = (new Query())
                ->select(['ah.tanggal', 'ah.jam_masuk', 'ah.status', 'guru' => 'g.nama_lengkap', 'unit' => 'u.nama_unit'])
                ->from(['ah' => 'absen_harian'])
                ->innerJoin(['g' => 'guru'], 'g.id = ah.guru_id')
                ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = g.unit_id')
                ->where(['between', 'ah.tanggal', $tglMulai, $tglSelesai]);
            if ($unitId !== null) {
                $q->andWhere(['g.unit_id' => $unitId]);
            }
            $rows = $q->orderBy(['ah.tanggal' => SORT_DESC, 'ah.jam_masuk' => SORT_ASC])->limit(self::MAX_ROWS)->all();
            return ['_resource' => 'absen_harian', 'periode' => "{$tglMulai} s/d {$tglSelesai}", 'total' => count($rows), 'items' => $rows];
        }

        $q = (new Query())
            ->select(['p.status_kehadiran', 'jumlah' => 'COUNT(*)'])
            ->from(['p' => 'presensi'])
            ->innerJoin(['s' => 'sesi_absensi'], 's.id = p.sesi_id')
            ->innerJoin(['st' => 'santri'], 'st.id = p.santri_id')
            ->where(['between', 'p.waktu_scan', $tglMulai . ' 00:00:00', $tglSelesai . ' 23:59:59']);

        if ($unitId !== null) {
            if ($unitId === User::resolvePesantrenUnitId()) {
                $q->andWhere(['s.unit_id' => $unitId]);
            } else {
                // Admin unit formal hanya boleh melihat absensi santri unitnya sendiri (anti cross-unit leak)
                $q->andWhere(['st.unit_id' => $unitId]);
            }
        }
        if (!empty($args['kategori'])) {
            $q->andWhere(['ilike', 's.kategori', trim((string)$args['kategori'])]);
        }
        if (!empty($args['kelas_id'])) {
            $kid = (int)$args['kelas_id'];
            $q->andWhere(['or', ['st.kelas_id' => $kid], ['st.kelas_madin_id' => $kid]]);
        }
        if (!empty($args['santri_id'])) {
            $q->andWhere(['p.santri_id' => (int)$args['santri_id']]);
        }

        $rekapStatus = $q->groupBy('p.status_kehadiran')->all();

        // Top 15 santri paling sering Alfa pada periode ini (jika bukan filter 1 santri)
        $topAlfa = [];
        if (empty($args['santri_id'])) {
            $qa = (new Query())
                ->select(['st.id', 'st.nis', 'st.nama_lengkap', 'jumlah_alfa' => 'COUNT(*)'])
                ->from(['p' => 'presensi'])
                ->innerJoin(['s' => 'sesi_absensi'], 's.id = p.sesi_id')
                ->innerJoin(['st' => 'santri'], 'st.id = p.santri_id')
                ->where(['between', 'p.waktu_scan', $tglMulai . ' 00:00:00', $tglSelesai . ' 23:59:59'])
                ->andWhere(['p.status_kehadiran' => 'A']);
            if ($unitId !== null) {
                if ($unitId === User::resolvePesantrenUnitId()) {
                    $qa->andWhere(['s.unit_id' => $unitId]);
                } else {
                    $qa->andWhere(['st.unit_id' => $unitId]);
                }
            }
            if (!empty($args['kategori'])) {
                $qa->andWhere(['ilike', 's.kategori', trim((string)$args['kategori'])]);
            }
            $topAlfa = $qa->groupBy(['st.id', 'st.nis', 'st.nama_lengkap'])
                ->orderBy(['jumlah_alfa' => SORT_DESC])
                ->limit(10)
                ->all();
        }

        return [
            '_resource'    => 'presensi',
            'periode'      => "{$tglMulai} s/d {$tglSelesai}",
            'rekap_status' => $rekapStatus,
            'top_alfa'     => $topAlfa,
        ];
    }

    protected static function toolGetAcademicSummary(array $ctx, array $args): array
    {
        $unitId = self::resolveScopedUnitId($ctx, $args['unit_id'] ?? null);

        $q = (new Query())
            ->select([
                'mapel'      => 'm.nama_mapel',
                'kelas'      => 'k.nama_kelas',
                'jumlah_data'=> 'COUNT(n.id)',
                'rata_rata'  => 'ROUND(AVG(n.nilai_akhir)::numeric, 2)',
                'tertinggi'  => 'MAX(n.nilai_akhir)',
                'terendah'   => 'MIN(n.nilai_akhir)',
            ])
            ->from(['n' => 'nilai'])
            ->innerJoin(['p' => 'pengampu'], 'p.id = n.pengampu_id')
            ->innerJoin(['m' => 'mata_pelajaran'], 'm.id = p.mata_pelajaran_id')
            ->innerJoin(['k' => 'kelas'], 'k.id = p.kelas_id');

        if ($unitId !== null) {
            $q->andWhere(['p.unit_id' => $unitId]);
        }
        if (!empty($args['kelas_id'])) {
            $q->andWhere(['p.kelas_id' => (int)$args['kelas_id']]);
        }
        if (!empty($args['mata_pelajaran_id'])) {
            $q->andWhere(['p.mata_pelajaran_id' => (int)$args['mata_pelajaran_id']]);
        }
        if (!empty($args['santri_id'])) {
            $q->andWhere(['n.santri_id' => (int)$args['santri_id']]);
        }

        $rows = $q->groupBy(['m.nama_mapel', 'k.nama_kelas'])
            ->orderBy(['rata_rata' => SORT_DESC])
            ->limit(25)
            ->all();

        return ['_resource' => 'nilai', 'total_kelompok' => count($rows), 'ringkasan' => $rows];
    }

    /**
     * Cek apakah pengguna berwenang mengakses data kepesantrenan/asrama/dapur
     * (Super Admin, Pengasuh, atau Admin/Bendahara unit Pesantren/Madin).
     */
    protected static function isPesantrenAuthorized(array $ctx): bool
    {
        if (empty($ctx['is_unit_scoped'])) {
            return true;
        }
        return (int)($ctx['unit_id'] ?? 0) === User::resolvePesantrenUnitId();
    }

    /**
     * Terapkan filter kategori_unit secara presisi (exact match / word-boundary PostgreSQL ~*)
     * agar keyword pendek seperti 'MA' atau 'MI' tidak membocorkan data unit lain (mis. 'Madin'/'Admin').
     */
    protected static function applyFinanceKategoriScope(Query $q, array $keywords): void
    {
        $or = ['or'];
        foreach (array_values($keywords) as $i => $kw) {
            $cleanKw = trim((string)$kw);
            if ($cleanKw === '') {
                continue;
            }
            $escaped = preg_replace('/([\\\\.^$*+?()\\[\\]{}|-])/', '\\\\$1', $cleanKw);
            $pEq = ':fkat_eq_' . $i;
            $pRe = ':fkat_re_' . $i;
            $or[] = new \yii\db\Expression(
                "LOWER(TRIM(COALESCE(kategori_unit, ''))) = LOWER({$pEq}) OR COALESCE(kategori_unit, '') ~* {$pRe}",
                [
                    $pEq => $cleanKw,
                    $pRe => '\\m' . $escaped . '\\M',
                ]
            );
        }
        if (count($or) > 1) {
            $q->andWhere($or);
        } else {
            $q->andWhere('1=0');
        }
    }

    protected static function toolGetRoomAvailability(array $ctx, array $args): array
    {
        if (!self::isPesantrenAuthorized($ctx)) {
            throw new \yii\web\ForbiddenHttpException('Akses ditolak: Data ketersediaan kamar asrama hanya dapat diakses oleh pengelola Pesantren/Madin, Pengasuh, atau Super Administrator.');
        }

        $q = (new Query())
            ->select([
                'k.id', 'k.nama_kamar', 'k.gedung_komplek', 'k.kapasitas',
                'k.jenis_kelamin', 'k.wali_kamar', 'k.lantai',
                'terisi' => 'COUNT(s.id)',
            ])
            ->from(['k' => 'kamar'])
            ->leftJoin(['s' => 'santri'], 's.kamar_id = k.id AND s.status_aktif = 1')
            ->where(['k.status_aktif' => 1])
            ->groupBy(['k.id', 'k.nama_kamar', 'k.gedung_komplek', 'k.kapasitas', 'k.jenis_kelamin', 'k.wali_kamar', 'k.lantai']);

        if (!empty($args['komplek'])) {
            $q->andWhere(['ilike', 'k.gedung_komplek', trim((string)$args['komplek'])]);
        }
        if (!empty($args['jenis_kelamin'])) {
            $q->andWhere(['ilike', 'k.jenis_kelamin', trim((string)$args['jenis_kelamin'])]);
        }

        $rows = $q->orderBy(['k.gedung_komplek' => SORT_ASC, 'k.nama_kamar' => SORT_ASC])->limit(self::MAX_ROWS)->all();
        $out = [];
        foreach ($rows as $r) {
            $kap = (int)$r['kapasitas'];
            $isi = (int)$r['terisi'];
            $sisa = max(0, $kap - $isi);
            if (!empty($args['hanya_tersedia']) && $kap > 0 && $sisa <= 0) {
                continue;
            }
            $r['terisi'] = $isi;
            $r['kapasitas'] = $kap;
            $r['sisa_slot'] = $sisa;
            $out[] = $r;
        }

        return ['_resource' => 'kamar', 'total_kamar' => count($out), 'kamar' => $out];
    }

    protected static function toolGetPondokActivities(array $ctx, array $args): array
    {
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        $jenis = strtolower(trim((string)($args['jenis'] ?? 'semua')));
        $unitId = self::resolveScopedUnitId($ctx);
        $data = ['_resource' => 'kegiatan_pondok', 'tanggal' => $today];

        if ($jenis === 'semua' || $jenis === 'agenda') {
            $qa = (new Query())->select(['id', 'nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori', 'unit_id'])
                ->from('agenda')->where(['>=', 'tanggal_selesai', $today]);
            if ($unitId !== null) {
                $qa->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
            }
            $data['agenda_mendatang'] = $qa->orderBy(['tanggal_mulai' => SORT_ASC])->limit(15)->all();
        }

        if ($jenis === 'semua' || $jenis === 'libur') {
            $ql = (new Query())->select(['id', 'nama_libur', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'unit_id'])
                ->from('periode_libur')->where(['status_aktif' => 1])->andWhere(['>=', 'tanggal_selesai', $today]);
            if ($unitId !== null) {
                $ql->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
            }
            $data['periode_libur_aktif'] = $ql->orderBy(['tanggal_mulai' => SORT_ASC])->limit(10)->all();
        }

        if ($jenis === 'semua' || $jenis === 'izin_pulang') {
            $qp = (new Query())->select(['sp.nomor_surat', 's.nama_lengkap', 'sp.tanggal_pulang', 'sp.tanggal_kembali_rencana', 'sp.alasan', 'sp.status'])
                ->from(['sp' => 'santri_pulang'])
                ->innerJoin(['s' => 'santri'], 's.id = sp.santri_id')
                ->where(['sp.status' => SantriPulang::STATUS_SEDANG_PULANG]);
            if ($unitId !== null) {
                $qp->andWhere(['s.unit_id' => $unitId]);
            }
            $data['santri_sedang_pulang'] = $qp->orderBy(['sp.tanggal_kembali_rencana' => SORT_ASC])->limit(15)->all();
        }

        if ($jenis === 'semua' || $jenis === 'sakit') {
            $qs = (new Query())->select(['s.nama_lengkap', 'ss.tanggal_mulai', 'ss.status', 'ss.keluhan'])
                ->from(['ss' => 'santri_sakit'])
                ->innerJoin(['s' => 'santri'], 's.id = ss.santri_id')
                ->where(['!=', 'ss.status', SantriSakit::STATUS_SEMBUH]);
            if ($unitId !== null) {
                $qs->andWhere(['s.unit_id' => $unitId]);
            }
            $data['santri_sedang_sakit'] = $qs->orderBy(['ss.tanggal_mulai' => SORT_DESC])->limit(15)->all();
        }

        if ($jenis === 'semua' || $jenis === 'sesi_rutin') {
            $qr = (new Query())->select(['id', 'nama_sesi', 'kategori', 'hari_rutinan', 'waktu_mulai', 'waktu_selesai', 'komplek_target', 'status_aktif'])
                ->from('sesi_absensi')
                ->where(['is', 'pengampu_id', null]);
            if ($unitId !== null) {
                $qr->andWhere(['unit_id' => $unitId]);
            }
            $data['sesi_rutin'] = $qr->orderBy(['kategori' => SORT_ASC, 'waktu_mulai' => SORT_ASC])->limit(20)->all();
        }

        return $data;
    }

    /**
     * READ-ONLY: Ringkasan keuangan + perbandingan periode (mematuhi isolasi unit untuk Admin/Bendahara Unit)
     */
    protected static function toolGetFinancialSummary(array $ctx, array $args): array
    {
        date_default_timezone_set('Asia/Jakarta');
        $tglMulai = !empty($args['tanggal_mulai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['tanggal_mulai'])
            ? (string)$args['tanggal_mulai'] : date('Y-m-01');
        $tglSelesai = !empty($args['tanggal_selesai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['tanggal_selesai'])
            ? (string)$args['tanggal_selesai'] : date('Y-m-d');

        $unitId = self::resolveScopedUnitId($ctx, $args['unit_id'] ?? null);
        $allowedKatKeywords = AiAccessPolicy::getAllowedFinanceKategoriKeywords($ctx);

        $computePeriod = function (string $start, string $end) use ($unitId, $allowedKatKeywords) {
            // 1. Pembayaran santri yang berhasil (Lunas / Sukses / Settlement / Paid)
            $qBayar = (new Query())
                ->from(['pb' => 'pembayaran'])
                ->innerJoin(['t' => 'tagihan'], 't.id = pb.tagihan_id')
                ->innerJoin(['s' => 'santri'], 's.id = t.santri_id')
                ->where(['between', 'pb.waktu_bayar', $start . ' 00:00:00', $end . ' 23:59:59'])
                ->andWhere(['not in', 'LOWER(COALESCE(pb.status_transaksi, \'\'))', ['gagal', 'failed', 'cancel', 'expired', 'batal']]);
            if ($unitId !== null) {
                $qBayar->andWhere(['s.unit_id' => $unitId]);
            }
            $totalPembayaran = (float)$qBayar->sum('pb.nominal_bayar');
            $jumlahTransaksi = (int)$qBayar->count();

            // 2. Tagihan (Lunas vs Belum Lunas) — status keseluruhan dalam cakupan unit
            $qTag = (new Query())
                ->select([
                    'status_tagihan' => 't.status_tagihan',
                    'jumlah'         => 'COUNT(*)',
                    'total_nominal'  => 'COALESCE(SUM(t.nominal), 0)',
                ])
                ->from(['t' => 'tagihan'])
                ->innerJoin(['s' => 'santri'], 's.id = t.santri_id');
            if ($unitId !== null) {
                $qTag->andWhere(['s.unit_id' => $unitId]);
            }
            $rekapTagihan = $qTag->groupBy('t.status_tagihan')->all();

            // 3. Pemasukan Eksternal
            $qMasuk = (new Query())->from('pemasukan_eksternal')->where(['between', 'tanggal', $start, $end]);
            if ($allowedKatKeywords !== null) {
                self::applyFinanceKategoriScope($qMasuk, $allowedKatKeywords);
            }
            $totalPemasukanEksternal = (float)$qMasuk->sum('nominal');

            // 4. Pengeluaran Kas
            $qKeluar = (new Query())->from('pengeluaran_kas')->where(['between', 'tanggal', $start, $end]);
            if ($allowedKatKeywords !== null) {
                self::applyFinanceKategoriScope($qKeluar, $allowedKatKeywords);
            }
            $totalPengeluaranKas = (float)$qKeluar->sum('nominal');

            // 5. Penggajian
            $qGaji = (new Query())->from('penggajian')->where(['between', 'tanggal', $start, $end]);
            if ($allowedKatKeywords !== null) {
                self::applyFinanceKategoriScope($qGaji, $allowedKatKeywords);
            }
            $totalPenggajian = (float)$qGaji->sum('total_terima');

            $totalPemasukan   = $totalPembayaran + $totalPemasukanEksternal;
            $totalPengeluaran = $totalPengeluaranKas + $totalPenggajian;

            return [
                'periode'                  => "{$start} s/d {$end}",
                'pembayaran_santri_masuk'  => $totalPembayaran,
                'jumlah_transaksi_bayar'   => $jumlahTransaksi,
                'pemasukan_eksternal'      => $totalPemasukanEksternal,
                'total_pemasukan'          => $totalPemasukan,
                'pengeluaran_kas'          => $totalPengeluaranKas,
                'total_penggajian'         => $totalPenggajian,
                'total_pengeluaran'        => $totalPengeluaran,
                'surplus_defisit'          => $totalPemasukan - $totalPengeluaran,
                'ringkasan_status_tagihan' => $rekapTagihan,
            ];
        };

        $result = [
            '_resource'      => 'keuangan:summary (READ-ONLY)',
            'mode_akses'     => 'READ-ONLY (Perubahan finansial dilarang bagi AI)',
            'cakupan_unit'   => $ctx['unit_name'],
            'periode_utama'  => $computePeriod($tglMulai, $tglSelesai),
        ];

        if (!empty($args['bandingkan_mulai']) && !empty($args['bandingkan_selesai'])
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['bandingkan_mulai'])
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['bandingkan_selesai'])) {
            $result['periode_pembanding'] = $computePeriod((string)$args['bandingkan_mulai'], (string)$args['bandingkan_selesai']);
        }

        return $result;
    }

    /**
     * READ-ONLY: Daftar tagihan & pembayaran santri (dibatasi unit, tanpa url token sensitif)
     */
    protected static function toolGetPaymentData(array $ctx, array $args): array
    {
        $limit = max(1, min(self::MAX_ROWS, (int)($args['limit'] ?? 20)));
        $unitId = self::resolveScopedUnitId($ctx);
        $statusFilter = trim((string)($args['status_tagihan'] ?? ''));

        $q = (new Query())
            ->select([
                't.id', 't.santri_id', 's.nis', 's.nama_lengkap',
                'unit' => 'u.nama_unit',
                't.jenis_tagihan', 't.nominal', 't.jatuh_tempo', 't.status_tagihan',
            ])
            ->from(['t' => 'tagihan'])
            ->innerJoin(['s' => 'santri'], 's.id = t.santri_id')
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = s.unit_id');

        if ($unitId !== null) {
            $q->andWhere(['s.unit_id' => $unitId]);
        }
        if ($statusFilter !== '' && strtolower($statusFilter) !== 'semua') {
            $q->andWhere(['ilike', 't.status_tagihan', $statusFilter]);
        }
        if (!empty($args['santri_id'])) {
            $q->andWhere(['t.santri_id' => (int)$args['santri_id']]);
        }
        if (!empty($args['santri_query'])) {
            $kw = trim((string)$args['santri_query']);
            $q->andWhere(['or', ['ilike', 's.nama_lengkap', $kw], ['ilike', 's.nis', $kw]]);
        }
        if (!empty($args['hanya_jatuh_tempo'])) {
            $q->andWhere(['not ilike', 't.status_tagihan', 'Lunas'])
              ->andWhere(['<', 't.jatuh_tempo', date('Y-m-d')]);
        }

        $totalCount = (int)(clone $q)->count();
        $totalNominal = (float)(clone $q)->sum('t.nominal');
        $items = $q->orderBy(['t.jatuh_tempo' => SORT_ASC, 't.id' => SORT_DESC])->limit($limit)->all();

        // Transaksi pembayaran terbaru (tanpa url_pembayaran)
        $qPay = (new Query())
            ->select(['pb.id', 'pb.tagihan_id', 's.nama_lengkap', 't.jenis_tagihan', 'pb.nominal_bayar', 'pb.metode_pembayaran', 'pb.status_transaksi', 'pb.waktu_bayar'])
            ->from(['pb' => 'pembayaran'])
            ->innerJoin(['t' => 'tagihan'], 't.id = pb.tagihan_id')
            ->innerJoin(['s' => 'santri'], 's.id = t.santri_id');
        if ($unitId !== null) {
            $qPay->andWhere(['s.unit_id' => $unitId]);
        }
        if (!empty($args['santri_id'])) {
            $qPay->andWhere(['t.santri_id' => (int)$args['santri_id']]);
        }
        if (!empty($args['tanggal_mulai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['tanggal_mulai'])) {
            $qPay->andWhere(['>=', 'pb.waktu_bayar', $args['tanggal_mulai'] . ' 00:00:00']);
        }
        if (!empty($args['tanggal_selesai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$args['tanggal_selesai'])) {
            $qPay->andWhere(['<=', 'pb.waktu_bayar', $args['tanggal_selesai'] . ' 23:59:59']);
        }
        $payments = $qPay->orderBy(['pb.waktu_bayar' => SORT_DESC])->limit(15)->all();

        return [
            '_resource'        => 'tagihan,pembayaran (READ-ONLY)',
            'mode_akses'       => 'READ-ONLY',
            'cakupan_unit'     => $ctx['unit_name'],
            'total_tagihan'    => $totalCount,
            'total_nominal'    => $totalNominal,
            'daftar_tagihan'   => $items,
            'pembayaran_terbaru' => $payments,
        ];
    }

    protected static function toolGetReferenceOptions(array $ctx, array $args): array
    {
        $jenis = strtolower(trim((string)($args['jenis'] ?? 'semua')));
        $unitId = self::resolveScopedUnitId($ctx, $args['unit_id'] ?? null);
        $kw = trim((string)($args['query'] ?? ''));
        $res = ['_resource' => 'referensi:' . $jenis];

        if ($jenis === 'semua' || $jenis === 'unit') {
            $qu = (new Query())->select(['id', 'nama_unit'])->from('unit_pendidikan');
            if ($unitId !== null) $qu->andWhere(['id' => $unitId]);
            $res['units'] = $qu->orderBy(['id' => SORT_ASC])->all();
        }
        if ($jenis === 'semua' || $jenis === 'tahun_akademik') {
            $res['tahun_akademik'] = (new Query())->select(['id', 'nama_tahun', 'semester', 'status_aktif', 'unit_id'])
                ->from('tahun_akademik')->orderBy(['status_aktif' => SORT_DESC, 'id' => SORT_DESC])->limit(10)->all();
        }
        if ($jenis === 'semua' || $jenis === 'kelas') {
            $qk = (new Query())->select(['id', 'nama_kelas', 'unit_id', 'kapasitas'])->from('kelas');
            if ($unitId !== null) $qk->andWhere(['unit_id' => $unitId]);
            if ($kw !== '') $qk->andWhere(['ilike', 'nama_kelas', $kw]);
            $res['kelas'] = $qk->orderBy(['nama_kelas' => SORT_ASC])->limit(self::MAX_ROWS)->all();
        }
        if ($jenis === 'semua' || $jenis === 'mapel') {
            $qm = (new Query())->select(['id', 'kode_mapel', 'nama_mapel', 'unit_id'])->from('mata_pelajaran');
            if ($unitId !== null) $qm->andWhere(['unit_id' => $unitId]);
            if ($kw !== '') $qm->andWhere(['ilike', 'nama_mapel', $kw]);
            $res['mata_pelajaran'] = $qm->orderBy(['nama_mapel' => SORT_ASC])->limit(self::MAX_ROWS)->all();
        }
        if ($jenis === 'kamar' || $jenis === 'dapur') {
            if (!self::isPesantrenAuthorized($ctx)) {
                throw new \yii\web\ForbiddenHttpException('Akses ditolak: Data referensi kamar/dapur hanya dapat diakses oleh pengelola Pesantren/Madin, Pengasuh, atau Super Administrator.');
            }
        }
        if (($jenis === 'semua' || $jenis === 'dapur') && self::isPesantrenAuthorized($ctx)) {
            $res['dapur'] = (new Query())->select(['id', 'nama_dapur', 'kode_dapur'])->from('dapur')->where(['status_aktif' => 1])->all();
        }
        if ($jenis === 'kamar' && self::isPesantrenAuthorized($ctx)) {
            $res['kamar'] = (new Query())->select(['id', 'nama_kamar', 'gedung_komplek', 'kapasitas', 'jenis_kelamin'])->from('kamar')->where(['status_aktif' => 1])->orderBy(['gedung_komplek' => SORT_ASC, 'nama_kamar' => SORT_ASC])->limit(self::MAX_ROWS)->all();
        }
        return $res;
    }

    // =========================================================================
    // IMPLEMENTASI 4 WRITE PROPOSAL TOOLS (ADMIN ONLY — PROPOSAL ONLY!)
    // =========================================================================

    protected static function toolProposeCreateSchedule(array $ctx, array $args): array
    {
        $kelas = Kelas::findOne((int)($args['kelas_id'] ?? 0));
        $mapel = MataPelajaran::findOne((int)($args['mata_pelajaran_id'] ?? 0));
        $guru  = Guru::findOne((int)($args['guru_id'] ?? 0));

        if (!$kelas) throw new \InvalidArgumentException('Kelas tujuan tidak ditemukan.');
        if (!$mapel) throw new \InvalidArgumentException('Mata pelajaran tidak ditemukan.');
        if (!$guru)  throw new \InvalidArgumentException('Guru pengampu tidak ditemukan.');

        $unitId = !empty($args['unit_id']) ? (int)$args['unit_id'] : (int)$kelas->unit_id;
        AiAccessPolicy::assertUnitScope($ctx, $unitId);
        if ((int)$kelas->unit_id !== $unitId) {
            throw new \InvalidArgumentException('Unit pendidikan tidak sesuai dengan unit kelas yang dipilih.');
        }
        if (!empty($ctx['is_unit_scoped'])) {
            AiAccessPolicy::assertUnitScope($ctx, $guru->unit_id ? (int)$guru->unit_id : null);
        }

        $taId = !empty($args['tahun_akademik_id']) ? (int)$args['tahun_akademik_id'] : null;
        if (!$taId) {
            $ta = TahunAkademik::find()->where(['status_aktif' => 1])->orderBy(['id' => SORT_DESC])->one()
                ?: TahunAkademik::find()->orderBy(['id' => SORT_DESC])->one();
            $taId = $ta ? (int)$ta->id : 0;
        }
        if (!$taId) {
            throw new \InvalidArgumentException('Tahun akademik aktif tidak ditemukan.');
        }

        $hari    = self::normalizeHari((string)($args['hari'] ?? ''));
        $mulai   = self::normalizeTime((string)($args['waktu_mulai'] ?? ''));
        $selesai = self::normalizeTime((string)($args['waktu_selesai'] ?? ''));
        if ($selesai <= $mulai) {
            throw new \InvalidArgumentException('Jam selesai harus lebih besar dari jam mulai.');
        }

        // Validasi bentrok sebelum membuat proposal (scoped sesuai unit admin agar jadwal lintas unit tidak bocor)
        $scopeUnitId = !empty($ctx['is_unit_scoped']) ? (int)$ctx['unit_id'] : null;
        $conflicts = AiApprovalService::detectPengampuConflicts($hari, $mulai, $selesai, (int)$guru->id, (int)$kelas->id, null, $scopeUnitId);
        if (!empty($conflicts)) {
            return [
                'ok' => false,
                'error' => 'Usulan ditolak karena jadwal bentrok dengan jadwal lain. Silakan cek slot kosong dengan check_schedule_conflict.',
                'data' => ['conflicts' => $conflicts],
                'proposal' => null,
            ];
        }

        $semester = in_array($args['semester'] ?? '', ['Ganjil', 'Genap'], true) ? $args['semester'] : 'Ganjil';
        $alasan   = trim((string)($args['alasan'] ?? 'Pembuatan jadwal baru via SIAKAD AI'));

        $before = ['Status' => 'Belum ada jadwal'];
        $after  = [
            'Mata Pelajaran' => $mapel->nama_mapel,
            'Kelas'          => $kelas->nama_kelas,
            'Guru Pengampu'  => $guru->nama_lengkap,
            'Hari'           => $hari,
            'Waktu'          => substr($mulai, 0, 5) . ' - ' . substr($selesai, 0, 5) . ' WIB',
            'Semester'       => $semester,
        ];

        $proposal = AiApprovalService::createProposal(
            $ctx,
            'create_schedule',
            'pengampu',
            null,
            "Buat Jadwal Baru: {$mapel->nama_mapel} ({$kelas->nama_kelas})",
            $alasan,
            $before,
            $after,
            [
                'unit_id'           => $unitId,
                'tahun_akademik_id' => $taId,
                'kelas_id'          => (int)$kelas->id,
                'mata_pelajaran_id' => (int)$mapel->id,
                'guru_id'           => (int)$guru->id,
                'semester'          => $semester,
                'hari'              => $hari,
                'waktu_mulai'       => $mulai,
                'waktu_selesai'     => $selesai,
            ]
        );

        return [
            'ok' => true,
            'data' => [
                'status' => 'awaiting_user_approval',
                'pesan'  => 'Proposal jadwal baru telah dibuat dan menunggu persetujuan pengguna pada tombol [Setujui Perubahan].',
                'before' => $before,
                'after'  => $after,
            ],
            'proposal' => $proposal,
        ];
    }

    protected static function toolProposeUpdateSchedule(array $ctx, array $args): array
    {
        $model = Pengampu::find()
            ->with(['guru', 'kelas', 'mataPelajaran'])
            ->where(['id' => (int)($args['pengampu_id'] ?? 0)])
            ->one();

        if (!$model) {
            throw new \InvalidArgumentException('Jadwal pengampu tidak ditemukan.');
        }

        AiAccessPolicy::assertUnitScope($ctx, (int)$model->unit_id);

        $newHari    = !empty($args['hari']) ? self::normalizeHari((string)$args['hari']) : (string)$model->hari;
        $newMulai   = !empty($args['waktu_mulai']) ? self::normalizeTime((string)$args['waktu_mulai']) : (string)$model->waktu_mulai;
        $newSelesai = !empty($args['waktu_selesai']) ? self::normalizeTime((string)$args['waktu_selesai']) : (string)$model->waktu_selesai;
        if ($newSelesai <= $newMulai) {
            throw new \InvalidArgumentException('Jam selesai baru harus lebih besar dari jam mulai baru.');
        }

        $newGuru  = !empty($args['guru_id']) ? Guru::findOne((int)$args['guru_id']) : $model->guru;
        $newKelas = !empty($args['kelas_id']) ? Kelas::findOne((int)$args['kelas_id']) : $model->kelas;
        if (!$newGuru)  throw new \InvalidArgumentException('Guru tujuan tidak ditemukan.');
        if (!$newKelas) throw new \InvalidArgumentException('Kelas tujuan tidak ditemukan.');
        if (!empty($ctx['is_unit_scoped'])) {
            AiAccessPolicy::assertUnitScope($ctx, (int)$newKelas->unit_id);
            AiAccessPolicy::assertUnitScope($ctx, $newGuru->unit_id ? (int)$newGuru->unit_id : null);
        }

        // Cek bentrok pada slot baru
        $scopeUnitId = !empty($ctx['is_unit_scoped']) ? (int)$ctx['unit_id'] : null;
        $conflicts = AiApprovalService::detectPengampuConflicts($newHari, $newMulai, $newSelesai, (int)$newGuru->id, (int)$newKelas->id, (int)$model->id, $scopeUnitId);
        if (!empty($conflicts)) {
            return [
                'ok' => false,
                'error' => 'Slot baru masih bentrok dengan jadwal lain.',
                'data' => ['conflicts' => $conflicts],
                'proposal' => null,
            ];
        }

        $mapelName = $model->mataPelajaran ? $model->mataPelajaran->nama_mapel : ('Mapel #' . $model->mata_pelajaran_id);
        $before = [
            'Mata Pelajaran' => $mapelName,
            'Kelas'          => $model->kelas ? $model->kelas->nama_kelas : '-',
            'Guru Pengampu'  => $model->guru ? $model->guru->nama_lengkap : '-',
            'Hari'           => $model->hari,
            'Waktu'          => substr((string)$model->waktu_mulai, 0, 5) . ' - ' . substr((string)$model->waktu_selesai, 0, 5) . ' WIB',
        ];
        $after = [
            'Mata Pelajaran' => $mapelName,
            'Kelas'          => $newKelas->nama_kelas,
            'Guru Pengampu'  => $newGuru->nama_lengkap,
            'Hari'           => $newHari,
            'Waktu'          => substr($newMulai, 0, 5) . ' - ' . substr($newSelesai, 0, 5) . ' WIB',
        ];

        $proposal = AiApprovalService::createProposal(
            $ctx,
            'update_schedule',
            'pengampu',
            (int)$model->id,
            "Ubah Jadwal: {$mapelName} ({$newKelas->nama_kelas})",
            trim((string)($args['alasan'] ?? 'Penyesuaian jadwal pelajaran')),
            $before,
            $after,
            [
                'pengampu_id'   => (int)$model->id,
                'hari'          => $newHari,
                'waktu_mulai'   => $newMulai,
                'waktu_selesai' => $newSelesai,
                'guru_id'       => (int)$newGuru->id,
                'kelas_id'      => (int)$newKelas->id,
            ]
        );

        return [
            'ok' => true,
            'data' => [
                'status' => 'awaiting_user_approval',
                'pesan'  => 'Rekomendasi perubahan jadwal telah disiapkan dan menunggu persetujuan pengguna.',
                'before' => $before,
                'after'  => $after,
            ],
            'proposal' => $proposal,
        ];
    }

    protected static function toolProposeUpdateRoomAssignment(array $ctx, array $args): array
    {
        $santri = Santri::findOne((int)($args['santri_id'] ?? 0));
        if (!$santri || (int)$santri->status_aktif !== 1) {
            throw new \InvalidArgumentException('Santri aktif tidak ditemukan.');
        }
        AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);

        $kamar = Kamar::findOne((int)($args['kamar_id'] ?? 0));
        if (!$kamar || (int)$kamar->status_aktif !== 1) {
            throw new \InvalidArgumentException('Kamar tujuan tidak ditemukan atau tidak aktif.');
        }

        // Validasi gender & kapasitas
        $jkSantri = strtoupper(trim((string)$santri->jenis_kelamin));
        $jkKamar  = strtoupper(trim((string)$kamar->jenis_kelamin));
        if ($jkKamar !== '' && $jkSantri !== '' && $jkKamar !== 'CAMPURAN' && $jkKamar !== $jkSantri) {
            $okGender = ($jkKamar === 'PUTRA' && $jkSantri === 'L') || ($jkKamar === 'PUTRI' && $jkSantri === 'P');
            if (!$okGender) {
                throw new \InvalidArgumentException("Jenis kelamin santri ({$jkSantri}) tidak cocok dengan kamar ({$kamar->jenis_kelamin}).");
            }
        }

        $terisi = (int)Santri::find()->where(['kamar_id' => $kamar->id, 'status_aktif' => 1])->andWhere(['!=', 'id', $santri->id])->count();
        if ((int)$kamar->kapasitas > 0 && $terisi >= (int)$kamar->kapasitas) {
            throw new \InvalidArgumentException("Kamar {$kamar->nama_kamar} sudah penuh ({$terisi}/{$kamar->kapasitas}).");
        }

        $before = [
            'Santri'  => $santri->nama_lengkap . ' (' . $santri->nis . ')',
            'Kamar'   => $santri->kamar ?: 'Belum ditempatkan',
            'Komplek' => $santri->komplek ?: '-',
        ];
        $after = [
            'Santri'  => $santri->nama_lengkap . ' (' . $santri->nis . ')',
            'Kamar'   => $kamar->nama_kamar . " ({$terisi}/{$kamar->kapasitas} terisi)",
            'Komplek' => $kamar->gedung_komplek ?: ($santri->komplek ?: '-'),
        ];

        $proposal = AiApprovalService::createProposal(
            $ctx,
            'update_room_assignment',
            'santri',
            (int)$santri->id,
            "Pindah Kamar: {$santri->nama_lengkap} → {$kamar->nama_kamar}",
            trim((string)($args['alasan'] ?? 'Penyesuaian penempatan kamar asrama')),
            $before,
            $after,
            [
                'santri_id' => (int)$santri->id,
                'kamar_id'  => (int)$kamar->id,
            ]
        );

        return [
            'ok' => true,
            'data' => [
                'status' => 'awaiting_user_approval',
                'pesan'  => 'Usulan pemindahan kamar siap disetujui oleh pengguna.',
                'before' => $before,
                'after'  => $after,
            ],
            'proposal' => $proposal,
        ];
    }

    protected static function toolProposeUpdateOperationalData(array $ctx, array $args): array
    {
        $entity = strtolower(trim((string)($args['entity'] ?? '')));
        $action = strtolower(trim((string)($args['action'] ?? 'update')));
        $fields = is_array($args['fields'] ?? null) ? $args['fields'] : [];
        $alasan = trim((string)($args['alasan'] ?? 'Pembaruan data operasional via SIAKAD AI'));

        // Larangan mutlak: AI TIDAK PERNAH BOLEH menghapus data
        if (in_array($action, ['delete', 'remove', 'drop', 'truncate', 'destroy', 'clear', 'reset'], true)) {
            throw new \yii\web\ForbiddenHttpException(
                'Operasi penghapusan data DILARANG keras bagi AI. AI hanya diperbolehkan menambahkan atau memperbarui data operasional non-keuangan.'
            );
        }

        // Hard block semua tabel keuangan, auth, user, atau schema
        $entityTableMap = [
            'agenda'             => 'agenda',
            'sesi_absensi'       => 'sesi_absensi',
            'santri_operational' => 'santri',
        ];
        if (!isset($entityTableMap[$entity])) {
            throw new \yii\web\ForbiddenHttpException(
                "Entitas '{$entity}' ditolak. AI hanya dapat mengusulkan perubahan pada agenda, sesi_absensi, atau santri_operational (keuangan, user/role, dan struktur DB dilarang keras)."
            );
        }

        $targetTable = $entityTableMap[$entity];

        if ($entity === 'agenda') {
            if ($action === 'create') {
                if (empty($fields['nama_kegiatan']) || empty($fields['tanggal_mulai'])) {
                    throw new \InvalidArgumentException('Untuk membuat agenda baru wajib menyertakan nama_kegiatan dan tanggal_mulai (YYYY-MM-DD).');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $validKategori = array_keys(Agenda::optsKategori());
                $rawKat = trim((string)($fields['kategori'] ?? Agenda::KATEGORI_KEGIATAN));
                $matchedKat = null;
                foreach ($validKategori as $vk) {
                    if (strcasecmp($vk, $rawKat) === 0) {
                        $matchedKat = $vk;
                        break;
                    }
                }
                if ($matchedKat === null) {
                    throw new \InvalidArgumentException('Kategori agenda harus salah satu dari: ' . implode(', ', $validKategori) . '.');
                }
                $cleanFields = [
                    'nama_kegiatan'   => trim((string)$fields['nama_kegiatan']),
                    'tanggal_mulai'   => trim((string)$fields['tanggal_mulai']),
                    'tanggal_selesai' => trim((string)($fields['tanggal_selesai'] ?? $fields['tanggal_mulai'])),
                    'kategori'        => $matchedKat,
                    'keterangan'      => trim((string)($fields['keterangan'] ?? '')),
                    'unit_id'         => $unitId,
                ];
                $proposal = AiApprovalService::createProposal(
                    $ctx, 'update_operational_data', 'agenda', null,
                    'Buat Agenda Baru: ' . $cleanFields['nama_kegiatan'],
                    $alasan,
                    ['Status' => 'Agenda belum ada'],
                    $cleanFields,
                    ['entity' => 'agenda', 'action' => 'create', 'fields' => $cleanFields]
                );
            } else {
                $ag = Agenda::findOne((int)($args['record_id'] ?? 0));
                if (!$ag) throw new \InvalidArgumentException('Agenda tidak ditemukan.');
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $ag->unit_id ? (int)$ag->unit_id : null);
                }
                $allowedCols = ['nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori', 'keterangan'];
                $before = $ag->getAttributes($allowedCols);
                $after = $before;
                $cleanFields = [];
                foreach ($allowedCols as $c) {
                    if (array_key_exists($c, $fields) && $fields[$c] !== null) {
                        $cleanFields[$c] = trim((string)$fields[$c]);
                        $after[$c] = $cleanFields[$c];
                    }
                }
                if (empty($cleanFields)) throw new \InvalidArgumentException('Tidak ada kolom agenda yang diubah.');
                $proposal = AiApprovalService::createProposal(
                    $ctx, 'update_operational_data', 'agenda', (int)$ag->id,
                    'Ubah Agenda: ' . $ag->nama_kegiatan,
                    $alasan, $before, $after,
                    ['entity' => 'agenda', 'action' => 'update', 'record_id' => (int)$ag->id, 'fields' => $cleanFields]
                );
            }
        } elseif ($entity === 'sesi_absensi') {
            $sesi = SesiAbsensi::findOne((int)($args['record_id'] ?? 0));
            if (!$sesi) throw new \InvalidArgumentException('Sesi absensi tidak ditemukan.');
            if (!empty($ctx['is_unit_scoped'])) {
                AiAccessPolicy::assertUnitScope($ctx, $sesi->unit_id ? (int)$sesi->unit_id : null);
            }
            $allowedCols = ['nama_sesi', 'hari_rutinan', 'waktu_mulai', 'waktu_selesai', 'komplek_target'];
            $before = $sesi->getAttributes($allowedCols);
            $after = $before;
            $cleanFields = [];
            foreach ($allowedCols as $c) {
                if (array_key_exists($c, $fields) && $fields[$c] !== null) {
                    $val = trim((string)$fields[$c]);
                    if ($c === 'waktu_mulai' || $c === 'waktu_selesai') {
                        $val = self::normalizeTime($val);
                    }
                    $cleanFields[$c] = $val;
                    $after[$c] = $val;
                }
            }
            if (empty($cleanFields)) throw new \InvalidArgumentException('Tidak ada kolom sesi absensi yang diubah.');
            $proposal = AiApprovalService::createProposal(
                $ctx, 'update_operational_data', 'sesi_absensi', (int)$sesi->id,
                'Ubah Sesi Absensi: ' . $sesi->nama_sesi,
                $alasan, $before, $after,
                ['entity' => 'sesi_absensi', 'action' => 'update', 'record_id' => (int)$sesi->id, 'fields' => $cleanFields]
            );
        } else {
            // santri_operational
            $santri = Santri::findOne((int)($args['record_id'] ?? 0));
            if (!$santri || (int)$santri->status_aktif !== 1) {
                throw new \InvalidArgumentException('Santri aktif tidak ditemukan.');
            }
            if (!empty($ctx['is_unit_scoped'])) {
                AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
            }
            $allowedCols = ['komplek', 'kode_santri', 'status_mukim', 'dapur_id', 'tingkatan_quran'];
            $before = $santri->getAttributes($allowedCols);
            $after = $before;
            $cleanFields = [];
            foreach ($fields as $col => $val) {
                if (!in_array($col, $allowedCols, true)) {
                    throw new \yii\web\ForbiddenHttpException("Kolom '{$col}' pada santri tidak diperbolehkan diubah melalui AI.");
                }
                if ($val !== null) {
                    $cleanFields[$col] = ($col === 'dapur_id') ? (int)$val : trim((string)$val);
                    $after[$col] = $cleanFields[$col];
                }
            }
            if (empty($cleanFields)) throw new \InvalidArgumentException('Tidak ada kolom operasional santri yang diubah.');
            $proposal = AiApprovalService::createProposal(
                $ctx, 'update_operational_data', $targetTable, (int)$santri->id,
                'Ubah Data Operasional Santri: ' . $santri->nama_lengkap,
                $alasan, $before, $after,
                ['entity' => 'santri_operational', 'action' => 'update', 'record_id' => (int)$santri->id, 'fields' => $cleanFields]
            );
        }

        return [
            'ok' => true,
            'data' => [
                'status' => 'awaiting_user_approval',
                'pesan'  => 'Proposal perubahan data operasional siap ditinjau & disetujui oleh pengguna.',
                'before' => $proposal['before_data'],
                'after'  => $proposal['after_data'],
            ],
            'proposal' => $proposal,
        ];
    }

    /**
     * KHUSUS ADMIN (PROPOSAL ONLY — HANYA CREATE/TAMBAH, BUKAN DELETE, BUKAN KEUANGAN):
     * Mengajukan penambahan 1 data baru pada 10 entitas operasional non-keuangan tervalidasi.
     */
    protected static function toolProposeCreateOperationalData(array $ctx, array $args): array
    {
        $entity = strtolower(trim((string)($args['entity'] ?? '')));
        $fields = is_array($args['fields'] ?? null) ? $args['fields'] : [];
        $alasan = trim((string)($args['alasan'] ?? 'Penambahan data operasional baru via SIAKAD AI'));

        // Peta entitas non-keuangan yang diizinkan untuk CREATE
        $allowedCreateEntities = [
            'santri'         => 'santri',
            'guru'           => 'guru',
            'kelas'          => 'kelas',
            'mata_pelajaran' => 'mata_pelajaran',
            'kamar'          => 'kamar',
            'agenda'         => 'agenda',
            'periode_libur'  => 'periode_libur',
            'sesi_absensi'   => 'sesi_absensi',
            'santri_sakit'   => 'santri_sakit',
            'santri_pulang'  => 'santri_pulang',
        ];

        if (!isset($allowedCreateEntities[$entity])) {
            throw new \yii\web\ForbiddenHttpException(
                "Penambahan pada entitas '{$entity}' ditolak. AI hanya boleh menambahkan data operasional non-keuangan ("
                . implode(', ', array_keys($allowedCreateEntities))
                . "). Modul keuangan, akun/user/role, dan struktur database dilarang keras."
            );
        }

        $targetTable = $allowedCreateEntities[$entity];
        if (AiAccessPolicy::isWriteForbiddenOnTable($targetTable)) {
            throw new \yii\web\ForbiddenHttpException("Tabel '{$targetTable}' dilarang diubah oleh kebijakan keamanan AI.");
        }

        $before = ['Status' => 'Data baru (belum tersimpan di database)'];
        $cleanFields = [];
        $afterPreview = [];
        $title = '';

        switch ($entity) {
            case 'santri':
                if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->canAddStudent()) {
                    throw new \yii\web\ForbiddenHttpException('Batas kuota santri aktif pada paket langganan lembaga Anda telah tercapai. Silakan upgrade paket untuk menambah santri baru.');
                }
                foreach (['nis', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir'] as $req) {
                    if (empty($fields[$req])) {
                        throw new \InvalidArgumentException("Untuk menambah santri baru wajib mengisi: nis, nama_lengkap, jenis_kelamin (L/P), tempat_lahir, dan tanggal_lahir (YYYY-MM-DD). Field '{$req}' masih kosong.");
                    }
                }
                // Tolak field keuangan / kredensial jika diselipkan
                foreach (['saldo_uang_saku', 'pin_transaksi', 'user_id', 'password', 'password_hash'] as $bad) {
                    if (array_key_exists($bad, $fields)) {
                        throw new \yii\web\ForbiddenHttpException("Kolom '{$bad}' pada santri tidak boleh diisi melalui AI.");
                    }
                }
                $nis = trim((string)$fields['nis']);
                if (Santri::find()->where(['nis' => $nis])->exists()) {
                    throw new \InvalidArgumentException("NIS '{$nis}' sudah terdaftar di database.");
                }
                $jk = strtoupper(trim((string)$fields['jenis_kelamin']));
                if (!in_array($jk, ['L', 'P'], true)) {
                    throw new \InvalidArgumentException("jenis_kelamin santri harus 'L' (Putra) atau 'P' (Putri).");
                }
                $tglLahir = trim((string)$fields['tanggal_lahir']);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLahir)) {
                    throw new \InvalidArgumentException("Format tanggal_lahir harus YYYY-MM-DD (contoh: 2012-05-14).");
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                } elseif ($unitId !== null && !UnitPendidikan::findOne($unitId)) {
                    throw new \InvalidArgumentException("Unit pendidikan ID #{$unitId} tidak ditemukan.");
                }

                $komplek = !empty($fields['komplek']) ? trim((string)$fields['komplek']) : null;
                if ($komplek !== null && !array_key_exists($komplek, Santri::getKomplekOptions())) {
                    throw new \InvalidArgumentException('Komplek harus salah satu dari: ' . implode(', ', array_keys(Santri::getKomplekOptions())) . '.');
                }
                $kodeSantri = !empty($fields['kode_santri']) ? strtoupper(trim((string)$fields['kode_santri'])) : null;
                if ($kodeSantri !== null && !array_key_exists($kodeSantri, Santri::getKodeSantriOptions())) {
                    throw new \InvalidArgumentException('Kode santri harus salah satu dari: ' . implode(', ', array_keys(Santri::getKodeSantriOptions())) . '.');
                }
                $statusMukim = !empty($fields['status_mukim']) ? trim((string)$fields['status_mukim']) : 'Mukim';
                if (!in_array($statusMukim, ['Mukim', 'Non-Mukim'], true)) {
                    throw new \InvalidArgumentException("status_mukim harus 'Mukim' atau 'Non-Mukim'.");
                }

                $kelasId = !empty($fields['kelas_id']) ? (int)$fields['kelas_id'] : null;
                if ($kelasId !== null) {
                    $kls = Kelas::findOne($kelasId);
                    if (!$kls) throw new \InvalidArgumentException("Kelas ID #{$kelasId} tidak ditemukan.");
                    if (!empty($ctx['is_unit_scoped'])) AiAccessPolicy::assertUnitScope($ctx, (int)$kls->unit_id);
                }
                $kamarId = !empty($fields['kamar_id']) ? (int)$fields['kamar_id'] : null;
                $kamarNama = null;
                if ($kamarId !== null) {
                    $kmr = Kamar::findOne($kamarId);
                    if (!$kmr || (int)$kmr->status_aktif !== 1) throw new \InvalidArgumentException("Kamar ID #{$kamarId} tidak ditemukan atau tidak aktif.");
                    $terisi = (int)Santri::find()->where(['kamar_id' => $kmr->id, 'status_aktif' => 1])->count();
                    if ((int)$kmr->kapasitas > 0 && $terisi >= (int)$kmr->kapasitas) {
                        throw new \InvalidArgumentException("Kamar {$kmr->nama_kamar} sudah penuh ({$terisi}/{$kmr->kapasitas}).");
                    }
                    $kamarNama = $kmr->nama_kamar;
                    if ($komplek === null && !empty($kmr->gedung_komplek)) {
                        $komplek = $kmr->gedung_komplek;
                    }
                }

                $cleanFields = [
                    'nis'             => $nis,
                    'nama_lengkap'    => trim((string)$fields['nama_lengkap']),
                    'jenis_kelamin'   => $jk,
                    'tempat_lahir'    => trim((string)$fields['tempat_lahir']),
                    'tanggal_lahir'   => $tglLahir,
                    'unit_id'         => $unitId,
                    'kelas_id'        => $kelasId,
                    'kamar_id'        => $kamarId,
                    'komplek'         => $komplek,
                    'kode_santri'     => $kodeSantri,
                    'status_mukim'    => $statusMukim,
                    'alamat_lengkap'  => !empty($fields['alamat_lengkap']) ? trim((string)$fields['alamat_lengkap']) : null,
                    'nama_ayah'       => !empty($fields['nama_ayah']) ? trim((string)$fields['nama_ayah']) : null,
                    'nama_ibu'        => !empty($fields['nama_ibu']) ? trim((string)$fields['nama_ibu']) : null,
                    'no_telepon_wali' => !empty($fields['no_telepon_wali']) ? trim((string)$fields['no_telepon_wali']) : null,
                    'tingkatan_quran' => !empty($fields['tingkatan_quran']) ? trim((string)$fields['tingkatan_quran']) : null,
                ];
                $unitObj = $unitId ? UnitPendidikan::findOne($unitId) : null;
                $afterPreview = [
                    'NIS'           => $cleanFields['nis'],
                    'Nama Lengkap'  => $cleanFields['nama_lengkap'],
                    'Jenis Kelamin' => $jk === 'L' ? 'Laki-laki (Putra)' : 'Perempuan (Putri)',
                    'TTL'           => $cleanFields['tempat_lahir'] . ', ' . $tglLahir,
                    'Unit'          => $unitObj ? $unitObj->nama_unit : '-',
                    'Komplek'       => $komplek ?: '-',
                    'Kode Santri'   => $kodeSantri ?: '-',
                    'Kamar'         => $kamarNama ?: '-',
                    'Status Mukim'  => $statusMukim,
                ];
                $title = 'Tambah Santri Baru: ' . $cleanFields['nama_lengkap'] . ' (' . $nis . ')';
                break;

            case 'guru':
                foreach (['nama_lengkap', 'jenis_kelamin'] as $req) {
                    if (empty($fields[$req])) {
                        throw new \InvalidArgumentException("Untuk menambah guru baru wajib mengisi: nama_lengkap, jenis_kelamin (L/P), dan unit_id.");
                    }
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!$unitId) {
                    throw new \InvalidArgumentException('unit_id wajib diisi untuk menambahkan data guru baru.');
                }
                AiAccessPolicy::assertUnitScope($ctx, $unitId);
                $unitObj = UnitPendidikan::findOne($unitId);
                if (!$unitObj) throw new \InvalidArgumentException("Unit pendidikan ID #{$unitId} tidak ditemukan.");

                $jk = strtoupper(trim((string)$fields['jenis_kelamin']));
                if (!in_array($jk, ['L', 'P'], true)) {
                    throw new \InvalidArgumentException("jenis_kelamin guru harus 'L' atau 'P'.");
                }
                $nip = !empty($fields['nip']) ? trim((string)$fields['nip']) : null;
                if ($nip !== null && Guru::find()->where(['nip' => $nip])->exists()) {
                    throw new \InvalidArgumentException("NIP '{$nip}' sudah terdaftar pada guru lain.");
                }
                $cleanFields = [
                    'unit_id'             => $unitId,
                    'nama_lengkap'        => trim((string)$fields['nama_lengkap']),
                    'jenis_kelamin'       => $jk,
                    'nip'                 => $nip,
                    'pendidikan_terakhir' => !empty($fields['pendidikan_terakhir']) ? trim((string)$fields['pendidikan_terakhir']) : null,
                    'no_telepon'          => !empty($fields['no_telepon']) ? trim((string)$fields['no_telepon']) : null,
                    'alamat'              => !empty($fields['alamat']) ? trim((string)$fields['alamat']) : null,
                ];
                $afterPreview = [
                    'Nama Guru/Ustaz' => $cleanFields['nama_lengkap'],
                    'NIP'             => $nip ?: '-',
                    'Jenis Kelamin'   => $jk === 'L' ? 'Laki-laki' : 'Perempuan',
                    'Unit Pendidikan' => $unitObj->nama_unit,
                    'Pendidikan'      => $cleanFields['pendidikan_terakhir'] ?: '-',
                ];
                $title = 'Tambah Guru Baru: ' . $cleanFields['nama_lengkap'];
                break;

            case 'kelas':
                if (empty($fields['nama_kelas']) || empty($fields['guru_id'])) {
                    throw new \InvalidArgumentException('Untuk menambah kelas baru wajib mengisi: nama_kelas, unit_id, dan guru_id (Wali Kelas).');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!$unitId) throw new \InvalidArgumentException('unit_id wajib diisi untuk membuat kelas baru.');
                AiAccessPolicy::assertUnitScope($ctx, $unitId);
                $unitObj = UnitPendidikan::findOne($unitId);
                if (!$unitObj) throw new \InvalidArgumentException("Unit pendidikan ID #{$unitId} tidak ditemukan.");

                $wali = Guru::findOne((int)$fields['guru_id']);
                if (!$wali) throw new \InvalidArgumentException('Guru Wali Kelas (guru_id) tidak ditemukan.');
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $wali->unit_id ? (int)$wali->unit_id : null);
                }

                $taId = !empty($fields['tahun_akademik_id']) ? (int)$fields['tahun_akademik_id'] : null;
                if (!$taId) {
                    $ta = TahunAkademik::find()->where(['status_aktif' => 1])->orderBy(['id' => SORT_DESC])->one()
                        ?: TahunAkademik::find()->orderBy(['id' => SORT_DESC])->one();
                    $taId = $ta ? (int)$ta->id : 0;
                }
                if (!$taId) throw new \InvalidArgumentException('Tahun akademik aktif tidak ditemukan.');

                $kapasitas = max(1, min(200, (int)($fields['kapasitas'] ?? 30)));
                $cleanFields = [
                    'unit_id'           => $unitId,
                    'tahun_akademik_id' => $taId,
                    'guru_id'           => (int)$wali->id,
                    'nama_kelas'        => trim((string)$fields['nama_kelas']),
                    'kapasitas'         => $kapasitas,
                ];
                $afterPreview = [
                    'Nama Kelas'      => $cleanFields['nama_kelas'],
                    'Unit Pendidikan' => $unitObj->nama_unit,
                    'Wali Kelas'      => $wali->nama_lengkap,
                    'Kapasitas'       => $kapasitas . ' siswa',
                ];
                $title = 'Tambah Kelas Baru: ' . $cleanFields['nama_kelas'];
                break;

            case 'mata_pelajaran':
                if (empty($fields['kode_mapel']) || empty($fields['nama_mapel'])) {
                    throw new \InvalidArgumentException('Untuk menambah mata pelajaran wajib mengisi: kode_mapel, nama_mapel, dan unit_id.');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!$unitId) throw new \InvalidArgumentException('unit_id wajib diisi untuk membuat mata pelajaran baru.');
                AiAccessPolicy::assertUnitScope($ctx, $unitId);
                $unitObj = UnitPendidikan::findOne($unitId);
                if (!$unitObj) throw new \InvalidArgumentException("Unit pendidikan ID #{$unitId} tidak ditemukan.");

                $cleanFields = [
                    'unit_id'    => $unitId,
                    'kode_mapel' => strtoupper(trim((string)$fields['kode_mapel'])),
                    'nama_mapel' => trim((string)$fields['nama_mapel']),
                    'kelompok'   => !empty($fields['kelompok']) ? trim((string)$fields['kelompok']) : null,
                    'nama_kitab' => !empty($fields['nama_kitab']) ? trim((string)$fields['nama_kitab']) : null,
                    'kategori'   => !empty($fields['kategori']) ? trim((string)$fields['kategori']) : null,
                ];
                $afterPreview = [
                    'Kode Mapel'      => $cleanFields['kode_mapel'],
                    'Nama Mapel'      => $cleanFields['nama_mapel'],
                    'Unit Pendidikan' => $unitObj->nama_unit,
                    'Kelompok/Kitab'  => trim(($cleanFields['kelompok'] ?: '-') . ($cleanFields['nama_kitab'] ? ' / ' . $cleanFields['nama_kitab'] : '')),
                ];
                $title = 'Tambah Mata Pelajaran: ' . $cleanFields['nama_mapel'];
                break;

            case 'kamar':
                if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->hasFeature('asrama')) {
                    throw new \yii\web\ForbiddenHttpException('Fitur Asrama / Kamar tidak tersedia pada paket langganan lembaga Anda.');
                }
                $pesantrenUnitId = User::resolvePesantrenUnitId();
                $isPesantrenUnitAdmin = !empty($ctx['unit_id']) && (int)$ctx['unit_id'] === $pesantrenUnitId;
                if (empty($ctx['is_super_admin']) && !$isPesantrenUnitAdmin) {
                    throw new \yii\web\ForbiddenHttpException('Akses ditolak: Hanya Super Admin, Pengasuh, atau Admin Unit Pesantren/Madin yang berwenang menambah data kamar asrama.');
                }
                if (empty($fields['nama_kamar']) || empty($fields['gedung_komplek'])) {
                    throw new \InvalidArgumentException('Untuk menambah kamar baru wajib mengisi: nama_kamar, gedung_komplek (Mahmudah/Rohmatullah/Abdan), dan jenis_kelamin (L/P).');
                }
                $komplek = trim((string)$fields['gedung_komplek']);
                $validKompleks = array_keys(Santri::getKomplekOptions());
                $matchedKomplek = null;
                foreach ($validKompleks as $vk) {
                    if (strcasecmp($vk, $komplek) === 0) {
                        $matchedKomplek = $vk;
                        break;
                    }
                }
                if ($matchedKomplek === null) {
                    throw new \InvalidArgumentException('gedung_komplek harus salah satu dari: ' . implode(', ', $validKompleks) . '.');
                }
                $jk = strtoupper(trim((string)($fields['jenis_kelamin'] ?? 'L')));
                if (!in_array($jk, ['L', 'P'], true)) {
                    throw new \InvalidArgumentException("jenis_kelamin kamar harus 'L' (Putra) atau 'P' (Putri).");
                }
                $kapasitas = max(1, min(100, (int)($fields['kapasitas'] ?? 10)));
                $cleanFields = [
                    'nama_kamar'     => trim((string)$fields['nama_kamar']),
                    'gedung_komplek' => $matchedKomplek,
                    'jenis_kelamin'  => $jk,
                    'kapasitas'      => $kapasitas,
                    'wali_kamar'     => !empty($fields['wali_kamar']) ? trim((string)$fields['wali_kamar']) : null,
                    'lantai'         => !empty($fields['lantai']) ? trim((string)$fields['lantai']) : null,
                    'keterangan'     => !empty($fields['keterangan']) ? trim((string)$fields['keterangan']) : null,
                ];
                $afterPreview = [
                    'Nama Kamar' => $cleanFields['nama_kamar'],
                    'Komplek'    => $matchedKomplek,
                    'Penghuni'   => $jk === 'L' ? 'Putra (L)' : 'Putri (P)',
                    'Kapasitas'  => $kapasitas . ' santri',
                    'Wali Kamar' => $cleanFields['wali_kamar'] ?: '-',
                ];
                $title = 'Tambah Kamar Baru: ' . $cleanFields['nama_kamar'] . ' (' . $matchedKomplek . ')';
                break;

            case 'agenda':
                if (empty($fields['nama_kegiatan']) || empty($fields['tanggal_mulai'])) {
                    throw new \InvalidArgumentException('Untuk menambah agenda wajib mengisi nama_kegiatan dan tanggal_mulai (YYYY-MM-DD).');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $validKat = array_keys(Agenda::optsKategori());
                $rawKat = trim((string)($fields['kategori'] ?? Agenda::KATEGORI_KEGIATAN));
                $matchedKat = null;
                foreach ($validKat as $vk) {
                    if (strcasecmp($vk, $rawKat) === 0) {
                        $matchedKat = $vk;
                        break;
                    }
                }
                if ($matchedKat === null) {
                    throw new \InvalidArgumentException('Kategori agenda harus salah satu dari: ' . implode(', ', $validKat) . '.');
                }
                $cleanFields = [
                    'nama_kegiatan'   => trim((string)$fields['nama_kegiatan']),
                    'tanggal_mulai'   => trim((string)$fields['tanggal_mulai']),
                    'tanggal_selesai' => trim((string)($fields['tanggal_selesai'] ?? $fields['tanggal_mulai'])),
                    'kategori'        => $matchedKat,
                    'keterangan'      => trim((string)($fields['keterangan'] ?? '')),
                    'unit_id'         => $unitId,
                ];
                $afterPreview = [
                    'Nama Kegiatan'   => $cleanFields['nama_kegiatan'],
                    'Tanggal Mulai'   => $cleanFields['tanggal_mulai'],
                    'Tanggal Selesai' => $cleanFields['tanggal_selesai'],
                    'Kategori'        => $matchedKat,
                    'Keterangan'      => $cleanFields['keterangan'] ?: '-',
                ];
                $title = 'Tambah Agenda Baru: ' . $cleanFields['nama_kegiatan'];
                break;

            case 'periode_libur':
                if (empty($fields['nama_libur']) || empty($fields['tanggal_mulai']) || empty($fields['tanggal_selesai'])) {
                    throw new \InvalidArgumentException('Untuk menambah periode libur wajib mengisi nama_libur, tanggal_mulai, dan tanggal_selesai (YYYY-MM-DD).');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $katLibur = strtolower(trim((string)($fields['kategori'] ?? PeriodeLibur::KATEGORI_SEMUA)));
                if (!in_array($katLibur, [PeriodeLibur::KATEGORI_SEKOLAH, PeriodeLibur::KATEGORI_MADIN_PONDOK, PeriodeLibur::KATEGORI_SEMUA], true)) {
                    throw new \InvalidArgumentException("Kategori periode libur harus 'sekolah', 'madin_pondok', atau 'semua'.");
                }
                $jenisAgenda = strtolower(trim((string)($fields['jenis_agenda'] ?? PeriodeLibur::JENIS_LIBUR)));
                $cleanFields = [
                    'nama_libur'      => trim((string)$fields['nama_libur']),
                    'kategori'        => $katLibur,
                    'jenis_agenda'    => $jenisAgenda,
                    'tanggal_mulai'   => trim((string)$fields['tanggal_mulai']),
                    'tanggal_selesai' => trim((string)$fields['tanggal_selesai']),
                    'keterangan'      => !empty($fields['keterangan']) ? trim((string)$fields['keterangan']) : null,
                    'unit_id'         => $unitId,
                ];
                if ($cleanFields['tanggal_selesai'] < $cleanFields['tanggal_mulai']) {
                    throw new \InvalidArgumentException('tanggal_selesai tidak boleh lebih awal dari tanggal_mulai.');
                }
                $afterPreview = [
                    'Nama Libur/Agenda' => $cleanFields['nama_libur'],
                    'Periode'           => $cleanFields['tanggal_mulai'] . ' s/d ' . $cleanFields['tanggal_selesai'],
                    'Cakupan'           => $katLibur,
                    'Jenis'             => $jenisAgenda,
                ];
                $title = 'Tambah Periode Libur: ' . $cleanFields['nama_libur'];
                break;

            case 'sesi_absensi':
                if (empty($fields['nama_sesi']) || empty($fields['kategori']) || empty($fields['waktu_mulai']) || empty($fields['waktu_selesai'])) {
                    throw new \InvalidArgumentException('Untuk menambah sesi absensi wajib mengisi: nama_sesi, kategori, waktu_mulai (HH:MM), dan waktu_selesai (HH:MM).');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $katSesi = trim((string)$fields['kategori']);
                $dapurId = !empty($fields['dapur_id']) ? (int)$fields['dapur_id'] : null;
                if (strcasecmp($katSesi, 'Makan') === 0) {
                    $katSesi = 'Makan';
                    if (!$dapurId || !Dapur::findOne($dapurId)) {
                        throw new \InvalidArgumentException('Sesi kategori Makan wajib menyertakan dapur_id yang valid.');
                    }
                }
                $mulai   = self::normalizeTime((string)$fields['waktu_mulai']);
                $selesai = self::normalizeTime((string)$fields['waktu_selesai']);
                if ($selesai <= $mulai) {
                    throw new \InvalidArgumentException('waktu_selesai sesi harus lebih besar dari waktu_mulai.');
                }
                $cleanFields = [
                    'nama_sesi'      => trim((string)$fields['nama_sesi']),
                    'kategori'       => $katSesi,
                    'waktu_mulai'    => $mulai,
                    'waktu_selesai'  => $selesai,
                    'hari_rutinan'   => !empty($fields['hari_rutinan']) ? trim((string)$fields['hari_rutinan']) : 'Setiap Hari',
                    'komplek_target' => !empty($fields['komplek_target']) ? trim((string)$fields['komplek_target']) : null,
                    'dapur_id'       => $dapurId,
                    'unit_id'        => $unitId,
                ];
                $afterPreview = [
                    'Nama Sesi'      => $cleanFields['nama_sesi'],
                    'Kategori'       => $katSesi,
                    'Waktu'          => substr($mulai, 0, 5) . ' - ' . substr($selesai, 0, 5) . ' WIB',
                    'Hari Rutinan'   => $cleanFields['hari_rutinan'],
                    'Komplek Target' => $cleanFields['komplek_target'] ?: 'Semua',
                ];
                $title = 'Tambah Sesi Absensi: ' . $cleanFields['nama_sesi'];
                break;

            case 'santri_sakit':
                if (empty($fields['santri_id']) || empty($fields['keluhan'])) {
                    throw new \InvalidArgumentException('Untuk mencatat santri sakit wajib mengisi santri_id dan keluhan.');
                }
                $santri = Santri::findOne((int)$fields['santri_id']);
                if (!$santri || (int)$santri->status_aktif !== 1) {
                    throw new \InvalidArgumentException('Santri aktif tidak ditemukan.');
                }
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
                }
                $tglMulai = !empty($fields['tanggal_mulai']) ? trim((string)$fields['tanggal_mulai']) : date('Y-m-d');
                $statusSakit = !empty($fields['status']) ? trim((string)$fields['status']) : SantriSakit::STATUS_ASRAMA;
                $cleanFields = [
                    'santri_id'     => (int)$santri->id,
                    'tanggal_mulai' => $tglMulai,
                    'keluhan'       => trim((string)$fields['keluhan']),
                    'status'        => $statusSakit,
                    'diagnosa'      => !empty($fields['diagnosa']) ? trim((string)$fields['diagnosa']) : null,
                    'suhu_tubuh'    => !empty($fields['suhu_tubuh']) ? trim((string)$fields['suhu_tubuh']) : null,
                    'obat_tindakan' => !empty($fields['obat_tindakan']) ? trim((string)$fields['obat_tindakan']) : null,
                    'keterangan'    => !empty($fields['keterangan']) ? trim((string)$fields['keterangan']) : null,
                ];
                $afterPreview = [
                    'Santri'        => $santri->nama_lengkap . ' (' . $santri->nis . ')',
                    'Tanggal Mulai' => $tglMulai,
                    'Keluhan'       => $cleanFields['keluhan'],
                    'Status Rawat'  => $statusSakit,
                ];
                $title = 'Catat Santri Sakit: ' . $santri->nama_lengkap;
                break;

            case 'santri_pulang':
                foreach (['santri_id', 'tanggal_pulang', 'tanggal_kembali_rencana', 'alasan'] as $req) {
                    if (empty($fields[$req])) {
                        throw new \InvalidArgumentException("Untuk mencatat izin pulang wajib mengisi: santri_id, tanggal_pulang, tanggal_kembali_rencana, dan alasan.");
                    }
                }
                $santri = Santri::findOne((int)$fields['santri_id']);
                if (!$santri || (int)$santri->status_aktif !== 1) {
                    throw new \InvalidArgumentException('Santri aktif tidak ditemukan.');
                }
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
                }
                $cleanFields = [
                    'santri_id'               => (int)$santri->id,
                    'tanggal_pulang'          => trim((string)$fields['tanggal_pulang']),
                    'tanggal_kembali_rencana' => trim((string)$fields['tanggal_kembali_rencana']),
                    'alasan'                  => trim((string)$fields['alasan']),
                    'jam_pulang'              => !empty($fields['jam_pulang']) ? trim((string)$fields['jam_pulang']) : date('H:i'),
                    'jam_kembali_rencana'     => !empty($fields['jam_kembali_rencana']) ? trim((string)$fields['jam_kembali_rencana']) : '17:00',
                    'nama_penjemput'          => !empty($fields['nama_penjemput']) ? trim((string)$fields['nama_penjemput']) : null,
                    'hubungan_penjemput'      => !empty($fields['hubungan_penjemput']) ? trim((string)$fields['hubungan_penjemput']) : null,
                    'no_telp_penjemput'       => !empty($fields['no_telp_penjemput']) ? trim((string)$fields['no_telp_penjemput']) : null,
                    'keterangan'              => !empty($fields['keterangan']) ? trim((string)$fields['keterangan']) : null,
                ];
                $afterPreview = [
                    'Santri'          => $santri->nama_lengkap . ' (' . $santri->nis . ')',
                    'Tanggal Pulang'  => $cleanFields['tanggal_pulang'],
                    'Rencana Kembali' => $cleanFields['tanggal_kembali_rencana'],
                    'Alasan'          => $cleanFields['alasan'],
                    'Penjemput'       => $cleanFields['nama_penjemput'] ?: '-',
                ];
                $title = 'Catat Izin Pulang: ' . $santri->nama_lengkap;
                break;
        }

        $proposal = AiApprovalService::createProposal(
            $ctx,
            'create_operational_data',
            $targetTable,
            null,
            $title,
            $alasan,
            $before,
            $afterPreview,
            [
                'entity' => $entity,
                'fields' => $cleanFields,
            ]
        );

        return [
            'ok' => true,
            'data' => [
                'status' => 'awaiting_user_approval',
                'pesan'  => 'Proposal penambahan data baru telah disiapkan dan menunggu klik tombol [Setujui Perubahan] dari pengguna.',
                'before' => $before,
                'after'  => $afterPreview,
            ],
            'proposal' => $proposal,
        ];
    }
}

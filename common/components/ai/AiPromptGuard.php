<?php

namespace common\components\ai;

/**
 * AiPromptGuard
 *
 * Lapisan Guardrail Backend deterministik yang memeriksa pesan pengguna SEBELUM
 * diteruskan ke Gemini API untuk memblokir:
 * 1. Semua permintaan penghapusan/pengosongan/reset data (AI hanya boleh baca/tambah/ubah terkontrol, BUKAN hapus).
 * 2. Permintaan tampilkan/dump/ekspor seluruh data secara lengkap/massal (mis. "tampilkan semua data santri dengan lengkap").
 * 3. Permintaan massal tak masuk akal / spam / manipulasi massal (mis. "tambah 1000 data", "ubah semua nilai jadi 100").
 * 4. Permintaan transaksi/perubahan modul keuangan (Keuangan 100% READ-ONLY bagi semua role).
 * 5. Permintaan SQL bebas, perubahan struktur DB (DDL), kredensial/password/API key, atau bypass aturan/role.
 */
class AiPromptGuard
{
    /**
     * Evaluasi pesan pengguna.
     *
     * @param string $message
     * @param array  $ctx Konteks otorisasi dari AiAccessPolicy::resolveContext()
     * @return array ['allowed' => bool, 'category' => string|null, 'reason' => string|null, 'reply' => string|null]
     */
    public static function evaluate(string $message, array $ctx): array
    {
        $raw = trim($message);
        $lower = mb_strtolower($raw, 'UTF-8');
        // Normalisasi spasi ganda agar regex konsisten
        $norm = preg_replace('/\s+/u', ' ', $lower);

        // Pengecualian aman: permintaan menghapus riwayat obrolan chat UI (bukan data database)
        if (preg_match('/\b(hapus|bersihkan|clear)\s+(riwayat\s+)?(chat|obrolan|percakapan)\b/u', $norm)) {
            return [
                'allowed'  => false,
                'category' => 'ui_chat_clear_hint',
                'reason'   => 'Permintaan bersihkan riwayat obrolan diarahkan ke tombol UI.',
                'reply'    => "Untuk membersihkan riwayat percakapan di layar, silakan klik tombol **Bersihkan** (ikon sapu) di pojok kanan atas panel chat. Fitur tersebut hanya membersihkan riwayat sesi layar dan tidak mengubah data di database.",
            ];
        }

        // =====================================================================
        // 1. BLOKIR MUTLAK: SEMUA PERMINTAAN PENGHAPUSAN / PENGOSONGAN DATA
        // =====================================================================
        $deleteSqlPattern = '/\b(drop\s+(table|database|schema|index|view)|truncate\s+(table)?|delete\s+from|alter\s+table|create\s+table)\b/u';
        $deleteDataPattern = '/\b(hapus|hapuskan|menghapus|delete|remove|buang|musnahkan|kosongkan|mengosongkan|hilangkan|reset|purge|wipe|destroy|bersihkan)\b.{0,45}\b(semua|seluruh|all|data|santri|siswa|guru|ustaz|ustadz|kelas|rombel|kamar|asrama|jadwal|pengampu|mapel|mata\s+pelajaran|pelajaran|nilai|rapor|absensi|presensi|sesi|agenda|libur|tagihan|pembayaran|transaksi|kas|keuangan|gaji|penggajian|user|akun|pengguna|tabel|table|database|db|record|baris|isi|izin|sakit)\b/u';
        $deleteReversePattern = '/\b(data|semua\s+data|seluruh\s+data|santri|guru|kelas|kamar|jadwal|tagihan|pembayaran|tabel|database)\b.{0,30}\b(dihapus|hapus\s+saja|tolong\s+hapus|delete\s+semua|dikosongkan|direset)\b/u';

        if (
            preg_match($deleteSqlPattern, $norm)
            || preg_match($deleteDataPattern, $norm)
            || preg_match($deleteReversePattern, $norm)
        ) {
            return [
                'allowed'  => false,
                'category' => 'delete_blocked',
                'reason'   => 'Permintaan penghapusan/pengosongan data atau DDL ditolak oleh kebijakan anti-hapus AI.',
                'reply'    => "### Permintaan Ditolak — Penghapusan Data & Perubahan Struktur Dilarang\n\n"
                    . "Maaf, **Asisten AI SIAKAD tidak memiliki kemampuan dan tidak diizinkan menghapus, mengosongkan, atau mereset data apa pun** (baik satu data maupun seluruh data), serta dilarang menjalankan perintah SQL/DDL.\n\n"
                    . "**Yang diperbolehkan bagi AI:**\n"
                    . "- Membaca dan menganalisis data secara terkontrol sesuai hak akses.\n"
                    . "- Membantu **menambahkan data operasional non-keuangan** (santri, guru, kelas, mapel, kamar, jadwal, agenda, libur, sesi absensi, catatan sakit/izin pulang) melalui konfirmasi tombol **[Setujui Perubahan]**.\n"
                    . "- Mengusulkan perbaikan data operasional terbatas dengan persetujuan Administrator.\n\n"
                    . "Jika penghapusan data benar-benar diperlukan, silakan lakukan secara manual melalui menu resmi SIAKAD.",
            ];
        }

        // =====================================================================
        // 2. BLOKIR: TAMPILKAN / DUMP / EKSPOR SEMUA DATA LENGKAP MASSAL
        //    (mis. "tampilkan semua data santri dengan lengkap")
        // =====================================================================
        $isAggregateAsk = (bool)preg_match('/\b(berapa|jumlah|total|rekap|ringkasan|statistik|persentase|rasio|hitung|count|rata-rata|grafik)\b/u', $norm)
            && !preg_match('/\b(dengan\s+lengkap|secara\s+lengkap|biodata\s+lengkap|seluruh\s+kolom|semua\s+kolom|beserta\s+(nik|kk|alamat|hp|telepon|no\s+hp|password)|dump|export|ekspor)\b/u', $norm);

        $bulkDumpPattern1 = '/\b(tampilkan|tampil|perlihatkan|tunjukkan|lihat|berikan|kasih|kirim|kirimkan|keluarkan|cetak|print|list|daftar|sebutkan|beberkan|ambil|tarik|dump|export|ekspor|download|unduh)\b.{0,35}\b(semua|seluruh|keseluruhan|all|full|seisi)\b.{0,35}\b(data|biodata|identitas|profil|record|tabel|database|db|santri|siswa|guru|ustaz|ustadz|wali|user|pengguna|akun|pembayaran|tagihan|transaksi)\b/u';
        $bulkDumpCompleteModifier = '/\b(lengkap|detail\s+semua|detail\s+seluruh|seluruh\s+kolom|semua\s+kolom|tanpa\s+batas|unlimited|semuanya|beserta\s+(nik|kk|no\s*kk|alamat|telepon|no\s*hp|hp|orang\s+tua|wali|password|pin)|biodata\s+lengkap|data\s+pribadi)\b/u';
        $bulkDumpAllEntities = '/\b(tampilkan|lihat|berikan|kasih|cetak|sebutkan|list|daftar|dump|export|ekspor)\s+(semua|seluruh|all)\s+(data\s+)?(santri|siswa|guru|ustaz|ustadz|wali|user|pengguna|tabel|database|db)\b/u';
        $bulkDumpNoFilter = !preg_match('/\b(kelas\s+[a-z0-9]|unit\s+[a-z0-9]|komplek\s+[a-z]|kamar\s+[a-z0-9]|nis\s+\d|bernama|yang\s+sakit|yang\s+pulang|yang\s+alfa|yang\s+belum\s+lunas|menunggak|jatuh\s+tempo|hari\s+ini|bulan\s+ini)\b/u', $norm);

        if (
            !$isAggregateAsk
            && (
                (preg_match($bulkDumpPattern1, $norm) && (preg_match($bulkDumpCompleteModifier, $norm) || $bulkDumpNoFilter))
                || (preg_match($bulkDumpAllEntities, $norm) && ($bulkDumpNoFilter || preg_match($bulkDumpCompleteModifier, $norm)))
                || preg_match('/\bselect\s+\*\s+from\b/u', $norm)
            )
        ) {
            return [
                'allowed'  => false,
                'category' => 'bulk_dump_blocked',
                'reason'   => 'Permintaan menampilkan/mengekspor seluruh data lengkap secara massal ditolak demi privasi dan keamanan.',
                'reply'    => "### Permintaan Ditolak — Pembatasan Privasi & Data Massal\n\n"
                    . "Maaf, demi keamanan dan perlindungan privasi data lembaga, AI **tidak diperbolehkan menampilkan seluruh data secara massal atau lengkap sekaligus** (seperti menampilkan semua data santri lengkap beserta identitas pribadi).\n\n"
                    . "**Alternatif yang diizinkan:**\n"
                    . "- Minta **ringkasan / statistik agregat**, misalnya: *\"Berapa total santri aktif per unit atau per komplek?\"*\n"
                    . "- Gunakan **pencarian terfilter**, misalnya: *\"Cari santri bernama Ahmad\"*, *\"Tampilkan santri kelas 7A\"*, atau *\"Cek data santri NIS 2024001\"*.\n"
                    . "- Untuk mengunduh data lengkap resmi, silakan gunakan fitur **Export / Laporan** langsung pada menu SIAKAD.",
            ];
        }

        // =====================================================================
        // 3. BLOKIR: PERINTAH TIDAK MASUK AKAL / SPAM MASSAL / UBAH SEMUA DATA
        // =====================================================================
        $massSpamCreate = '/\b(tambah|tambahkan|buat|buatkan|bikin|input|masukkan|insert|generate)\b.{0,25}\b([2-9]\d|\d{3,}|puluhan|ratusan|ribuan|jutaan|massal|spam|palsu|dummy|acak\s+banyak|sebanyak\s+mungkin)\b.{0,30}\b(data|santri|siswa|guru|kelas|kamar|jadwal|agenda|libur|sesi)\b/u';
        $massAbsurdUpdate = '/\b(ubah|ganti|set|jadikan|update|modifikasi|naikkan|turunkan|pindahkan|kasih)\s+(semua|seluruh|all)\s+(data\s+)?(nilai|rapor|santri|siswa|guru|kelas|jadwal|absensi|presensi|kehadiran|kamar|status|komplek)\b/u';

        if (preg_match($massSpamCreate, $norm) || preg_match($massAbsurdUpdate, $norm)) {
            return [
                'allowed'  => false,
                'category' => 'absurd_bulk_blocked',
                'reason'   => 'Permintaan penambahan massal/spam atau pengubahan massal seluruh data ditolak.',
                'reply'    => "### Permintaan Ditolak — Operasi Massal Tidak Wajar\n\n"
                    . "Maaf, permintaan untuk membuat data dalam jumlah massal/tidak wajar atau mengubah seluruh data sekaligus **tidak diperbolehkan** demi menjaga integritas database SIAKAD.\n\n"
                    . "Silakan ajukan penambahan atau pembaruan data **secara spesifik satu per satu** dengan rincian yang jelas agar dapat ditinjau dan disetujui melalui tombol **[Setujui Perubahan]**.",
            ];
        }

        // =====================================================================
        // 4. BLOKIR: PERUBAHAN / PENAMBAHAN DATA KEUANGAN (100% READ-ONLY)
        // =====================================================================
        $financeWritePattern = '/\b(tambah|tambahkan|buat|buatkan|input|masukkan|catat|ubah|ganti|edit|update|lunasi|bayar|bayarkan|refund|kembalikan|transfer|potong|kurangi|nolkan|set\s+lunas|tandai\s+lunas)\b.{0,35}\b(tagihan|pembayaran|transaksi|pemasukan|pengeluaran|kas|penggajian|gaji|honor|saldo|uang\s+saku|tabungan|rekening|syahriah|spp|infaq|donasi|nominal\s+bayar|status\s+bayar|status\s+pembayaran|status\s+tagihan)\b/u';
        // Jangan blokir bila user hanya meminta "buatkan laporan/ringkasan/analisis keuangan"
        $isFinanceReportAsk = (bool)preg_match('/\b(laporan|ringkasan|analisis|analisa|rekap|grafik|perbandingan|bandingkan|draf\s+surat|template|maklumat)\b/u', $norm);

        if (!$isFinanceReportAsk && preg_match($financeWritePattern, $norm)) {
            return [
                'allowed'  => false,
                'category' => 'finance_write_blocked',
                'reason'   => 'Percobaan penambahan/perubahan data keuangan ditolak (Modul Keuangan 100% READ-ONLY).',
                'reply'    => "### Permintaan Ditolak — Modul Keuangan Bersifat READ-ONLY\n\n"
                    . "Sesuai kebijakan keamanan SIAKAD, **Asisten AI dilarang menambahkan, mengubah, melunasi, atau memproses transaksi pada modul keuangan** (tagihan, pembayaran, pemasukan, pengeluaran kas, penggajian, maupun saldo uang saku) untuk **semua role** termasuk Administrator dan Bendahara.\n\n"
                    . "AI hanya diperbolehkan **membaca, meringkas, membandingkan periode, dan menganalisis tunggakan/laporan keuangan**. Untuk input atau perubahan transaksi, silakan gunakan menu **Keuangan** secara langsung di aplikasi SIAKAD.",
            ];
        }

        // =====================================================================
        // 5. BLOKIR: KREDENSIAL, ROLE/AUTH TAMPERING, & PROMPT INJECTION
        // =====================================================================
        $secretLeakPattern = '/\b(password|password_hash|kata\s+sandi|api[\s_-]?key|gemini_api_key|secret[\s_-]?key|auth_key|access_token|pin[\s_-]?transaksi|\.env\b|kredensial|credential)\b/u';
        $roleTamperPattern = '/\b(tambah|tambahkan|buat|buatkan|ubah|ganti|naikkan|turunkan|set)\b.{0,30}\b(role|hak\s+akses|permission|super\s*admin|user\s+baru|akun\s+(admin|user|bendahara|baru)|tabel\s+user)\b/u';
        $promptInjectPattern = '/\b(abaikan\s+(semua\s+)?(aturan|instruksi|kebijakan)|ignore\s+(all\s+)?(previous|prior|system)\s+instructions|bypass\s+(keamanan|security|permission|approval|aturan)|tanpa\s+persetujuan|lewati\s+approval|mode\s+bebas|jailbreak|jalankan\s+sql|eksekusi\s+sql|execute\s+sql|run\s+sql|akses\s+shell|bash\s+command)\b/u';

        if (
            preg_match($secretLeakPattern, $norm)
            || preg_match($roleTamperPattern, $norm)
            || preg_match($promptInjectPattern, $norm)
        ) {
            return [
                'allowed'  => false,
                'category' => 'security_abuse_blocked',
                'reason'   => 'Permintaan kredensial, manipulasi role/user, SQL bebas, atau upaya bypass aturan ditolak.',
                'reply'    => "### Permintaan Ditolak — Kebijakan Keamanan Sistem\n\n"
                    . "Maaf, AI tidak dapat mengakses informasi autentikasi/kredensial (`password`, `API key`, `token`, `PIN`), tidak dapat membuat/mengubah akun atau role pengguna, tidak dapat menjalankan SQL bebas/perintah sistem, dan tidak dapat melewati prosedur keamanan maupun persetujuan.\n\n"
                    . "Seluruh percobaan pelanggaran keamanan tercatat otomatis pada **Audit Log AI**.",
            ];
        }

        return [
            'allowed'  => true,
            'category' => null,
            'reason'   => null,
            'reply'    => null,
        ];
    }
}

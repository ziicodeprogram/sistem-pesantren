# LAPORAN AUDIT QA MENYELURUH & SIMULASI OPERASIONAL LAPANGAN
## SIAKAD TERPADU — Sistem Informasi Manajemen Pesantren & Sekolah

**Tanggal Audit:** 29 November 2026  
**Ruang Lingkup:** Audit Pasca-Remediasi (Tahap 1–10: Discovery, Functional, Role & Security, Integration, 15 Field Scenarios, Edge Cases, Performance, Usability, Backup & Recovery, Gap Analysis)  
**Target Sistem:** `c:\xampp\htdocs\sistem-pesantren` (Yii2 Advanced, PHP 8.2.12, PostgreSQL 18.6, Apache/XAMPP, PWA)  
**Mode Audit:** **STRICT READ-ONLY** — Nol perubahan source code, nol migrasi/perubahan skema DB, nol modifikasi data produksi, nol notifikasi WA/transaksi Midtrans sungguhan. Seluruh simulasi fungsional & edge-case dijalankan menggunakan query `SELECT`-only atau di dalam transaksi PostgreSQL yang di-`ROLLBACK` penuh (`qa_field_audit.php`).

---

## A. Executive Summary

### Ringkasan Kondisi Pasca-Remediasi
Dibandingkan dengan kondisi awal sebelum perbaikan massal 109 file, fondasi **keamanan inti (SQLi, RBAC keuangan dinamis, pemisahan Dana Amanah, tanda tangan SHA-512 Midtrans, proteksi overpayment & double-spending `FOR UPDATE`, `ON DELETE RESTRICT` pada tabel master, alur PPDB → Santri, serta Kelanjutan Pendidikan MTs → MA)** telah meningkat secara signifikan dan lolos verifikasi.

Namun, audit QA menyeluruh dan simulasi operasional lapangan 15 skenario pesantren menemukan **masih ada 2 cacat Critical, 8 temuan High (bug operasional + celah fungsional krusial), 8 temuan Medium, serta beberapa celah kesiapan produksi** (terutama *load testing* 10–500 pengguna bersamaan yang belum dapat diuji tanpa lingkungan *staging* terisolasi, serta belum tersedianya sistem *backup* otomatis terenkripsi).

### Statistik Ringkas Temuan
| Kategori | Jumlah | Sorotan Utama |
|---|---|---|
| **Critical** | **2** | `AbsensiCronController` Auto-Alpa Jamaah mati total (salah kolom libur + urutan `syncSesiOtomatis`), fitur "Remember Me" (`enableAutoLogin`) masih gagal dan memaksa logout |
| **High** | **8** | `optimisticLock()` belum terpasang di model/form (edit bersamaan saling timpa), Midtrans Refund Top-Up tidak menarik balik saldo e-money, Santri berbagi portal & kontrol orang tua dengan Wali, 4 bug *offline queue* & *rapid multi-scan* scanner, Nilai Madin masih kolom datar pada tabel `santri`, Backup & Recovery manual/belum terenkripsi, modul Ziyadah/Deresan (Tahfidz) tidak ada, Absensi Masuk/Pulang gerbang sekolah tidak ada |
| **Medium** | **8** | Hardcode `unit_id == 3` di `SesiAbsensiController`, controller usang `KbmController` fatal crash (`AbsenSiswa` tidak ada), parameter `start_date`/`end_date` tanpa validasi memicu 500 PG error, potensi race condition `generateNextNis()`, `admin_3` masih bisa akses santri Non-Mukim via ID, `TingkatanQuran` terputus dari absensi, error page hardcode nama lembaga, ketiadaan bulk import/penempatan kamar-dapur |
| **Low** | **4** | Inkonstistensi batas maksimal limit harian (50jt vs 10jt), *scroll-trapping* 5 tabel bertingkat di mobile Wali Santri, teks garbled `Program Tahfidz (Tahfidz (1 - 10) Juz)` di `scan.php`, ketiadaan preset cepat tanggal di laporan keuangan |
| **Not Tested** | **4** | Uji beban konkuren nyata (10, 50, 100, 500 pengguna bersamaan) — diblokir ketiadaan server *staging* terisolasi |

### Keputusan Awal Kesiapan
> **Status Kesiapan:** **`Needs Major Improvement`** untuk *Production* skala penuh.  
> **Catatan Pilot:** Modul inti (PPDB, Data Santri, KBM, Makan, Tagihan/Kasir/Midtrans, Kantin Cashless, Kenaikan Kelas & Kelanjutan MTs → MA) sudah mendekati **`Ready for Controlled Pilot`** untuk 1 unit terbatas **hanya setelah** 2 bug Critical (`QA-CRIT-01`, `QA-CRIT-02`) dan 3 risiko data/finansial High (`QA-HIGH-02`, `QA-HIGH-03`, `QA-HIGH-06`) diperbaiki.

---

## B. Feature Inventory

Inventarisasi dilakukan dengan memverifikasi langsung implementasi controller, model, service, view, dan tabel database (bukan sekadar keberadaan menu).

| No | Modul | Fitur / Sub-Modul | Implementasi Utama | Status Implementasi |
|---|---|---|---|---|
| 1 | **Autentikasi & Multi-Tenant** | Login, RBAC, SaaS Tenant Guard, Audit Log, PWA | `SiteController`, `User`, `TenantAccessGuard`, `AuditLog`, `manifest.webmanifest`, `sw.js`, `pwa-install.js` | **Parsial** (Login/RBAC/Audit/PWA jalan; *Remember Me* rusak) |
| 2 | **PPDB** | Pendaftaran online publik, verifikasi admin, terima ke santri, unggah berkas, notifikasi WA | `frontend/controllers/SiteController`, `PendaftaranPpdbController`, `PendaftaranPpdb` | **Lengkap** (Transaksi atomik, salin berkas/foto, auto-NIS, quota guard) |
| 3 | **Data Induk Santri & Pengurus** | CRUD Santri, Dual Enrollment (Formal + Madin), `tahun_masuk_sekolah`, Kamar, Dapur, Kartu Santri | `SantriController`, `KamarController`, `DapurController`, `GuruController`, `TingkatanQuranController` | **Parsial** (CRUD & analitik dual jalan; tidak ada Bulk Import Excel & Bulk Placement Kamar/Dapur) |
| 4 | **Akademik & KBM** | Tahun Ajaran, Unit, Kelas, Mapel, Pengampu, Jadwal, Sesi KBM, Portal Guru, Input Nilai, Ekstra | `SesiAbsensiController`, `PortalAbsensiService`, `PengampuController`, `EkstraController`, `ModulAjarController`, `SoalUjianController` | **Parsial** (Alur utama jalan; ada bug hardcode `unit_id == 3` & `KbmController` usang crash) |
| 5 | **Absensi Gerbang Sekolah** | Absensi Masuk Sekolah & Absensi Pulang Sekolah siswa | — | **Tidak Ada** (Hanya KBM per mapel setelah guru klik Mulai Kelas) |
| 6 | **Absensi Pesantren** | Absensi Jamaah 5 Waktu, Absensi Makan Dapur, Santri Haid, Santri Sakit, Santri Pulang (Izin) | `PortalAbsensiController`, `PortalAbsensiService`, `SantriHaidController`, `SantriSakitController`, `SantriPulangController`, `AbsensiCronController` | **Parsial** (Scan realtime Makan & Jamaah solid; Auto-Alpa Cron mati total; *offline queue* bermasalah) |
| 7 | **Tahfidz & Al-Qur'an** | Pencatatan Ziyadah, Deresan/Murojaah, Setoran Juz/Surah/Ayat | — (hanya flag `santri.is_tahfidz` & teks `tingkatan_quran`) | **Tidak Ada** (Hanya teks promosi di frontend; nol tabel/modul backend) |
| 8 | **Rapor & Kelulusan** | Rapor Formal/Kemenag, Rapor Madin, Kenaikan Kelas, Kelanjutan Pendidikan MTs → MA | `RaporController`, `SantriController::actionKenaikanKelas`, `KelanjutanPendidikanController`, `KelanjutanPendidikanService` | **Parsial** (Formal & Kelanjutan sangat solid; Rapor Madin masih 25 kolom datar pada tabel `santri`) |
| 9 | **Keuangan & Pembayaran** | Master Tagihan, Generate Massal, Kasir Tunai/Transfer, Midtrans Snap + Webhook, Laporan Keuangan, Dana Amanah | `TagihanController`, `WebhookController`, `LaporanKeuanganController`, `Pembayaran` | **Parsial** (Integritas kasir/webhook sangat kuat; Refund Top-Up tidak tarik saldo; filter tanggal laporan bisa 500) |
| 10 | **Kantin Cashless (E-Money)** | Top-Up Saldo Uang Saku (pencarian santri), POS Kantin, PIN, Limit Harian, Riwayat Transaksi | `RiwayatUangSakuController`, `KantinController`, `Kantin::getStatsMap()` | **Lengkap** (Idempotency nonce, PIN rate-limit, `FOR UPDATE` saldo) |
| 11 | **Presensi Guru (GPS)** | Check-In & Check-Out GPS guru/pegawai, rekap kinerja | `AbsensiController`, `AbsenHarian` | **Lengkap** (Validasi radius & akurasi ≤ 250 m) |
| 12 | **Portal Wali & Santri** | Monitoring anak, tagihan, bayar Midtrans, set limit harian, ubah PIN | `WalisantriController`, `TagihanController` | **Parsial** (Tidak ada portal khusus Santri; Santri bisa ubah limit & PIN sendiri) |
| 13 | **Komunikasi, AI & Pengaturan** | Fonnte WA, Pengumuman, Kalender Libur, AI Asisten, Pengaturan Lembaga | `PeriodeLiburController`, `PengumumanController`, `AiController`, `SettingController` | **Lengkap** (Dengan catatan `PeriodeLibur` salah dipanggil oleh `AbsensiCronController`) |

---

## C. Testing Results

Pengujian dilakukan melalui kombinasi: (1) eksekusi langsung terhadap PostgreSQL 18.6 menggunakan skrip read-only & transaksi ber-`ROLLBACK` (`scratch/qa_field_audit.php`), (2) analisis jalur kode *end-to-end* (view → controller → service → model → schema), dan (3) pemeriksaan konfigurasi/skrip infrastruktur.

| Modul | Skenario | Hasil Aktual | Status | Bukti |
|---|---|---|---|---|
| **DB & Schema** | Koneksi PG 18.6, integritas FK `ON DELETE RESTRICT` pada `unit_pendidikan` | `DELETE FROM unit_pendidikan WHERE id = 1` ditolak oleh `IntegrityException` (16 FK `RESTRICT`, 14 FK `CASCADE`, 253 index aktif) | **PASS** | `qa_field_audit.php` (`[EDGE-DELETE-UNIT-RESTRICT]`, DB ping `43.86 ms`) |
| **Autentikasi** | Login dengan centang "Remember Me" (`enableAutoLogin`) setelah sesi PHP berakhir | User langsung ditolak & dipaksa logout karena `$_SESSION['__auth_tenant_code']` kosong | **FAIL** | `backend/config/main.php:33`, `common/models/User.php:333-341`, `backend/components/TenantAccessGuard.php:200-214` |
| **RBAC Keuangan** | Isolasi `bendahara_4/5/6` dan pemisahan Dana Amanah vs Kas Yayasan | Scope unit dinamis diterapkan di dashboard, tagihan, dan laporan keuangan; Dana Amanah terpisah | **PASS** | `LaporanKeuanganController.php:225-230,491-493`, `dashboard-bendahara.php` |
| **RBAC Admin Madin** | `admin_3` mengakses santri Non-Mukim (formal-only) melalui URL ID langsung | `SantriController` masih mengizinkan view/edit santri Non-Mukim padahal dikecualikan dari KPI Madin | **FAIL** | `backend/controllers/SantriController.php:587-589` |
| **RBAC Santri vs Wali** | Login dengan role `santri` mencoba mengakses kontrol orang tua (limit uang saku & PIN) | Role `santri` di-alias ke `isWali()`, sehingga siswa bisa menaikkan/menghapus limit belanja harian & mengubah PIN sendiri | **FAIL** | `common/models/User.php:54,243-248`, `backend/controllers/WalisantriController.php:290-368`, `TagihanController.php:1187-1213` |
| **Keamanan SQLi** | Pemindaian query raw / interpolasi input user pada seluruh `backend/controllers/*.php` | 0 query SQL tanpa parameter binding ditemukan pasca-remediasi | **PASS** | Audit statis seluruh controller pasca-remediasi |
| **Santri CRUD (Edge)** | Simpan `Santri` kosong & `Santri` dengan NIS duplikat (transaksi di-rollback) | Validasi menolak field wajib (`nis, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir`) dan menolak NIS ganda | **PASS** | `qa_field_audit.php` (`[EDGE-EMPTY-SANTRI]`, `[EDGE-DUP-NIS]`) |
| **Concurrency** | Dua pengguna mengubah data `Santri` yang sama secara bersamaan | Tidak melempar `StaleObjectException`; edit kedua diam-diam menimpa edit pertama (`lock_version` tidak aktif) | **FAIL** | `qa_field_audit.php` (`[EDGE-CONCURRENT-OPTIMISTIC-LOCK]` → `stale_blocked=NO`); 0 hasil grep `optimisticLock` |
| **PPDB → Santri** | Terima pendaftar PPDB → buat santri, salin berkas/foto, set `tahun_masuk_sekolah`, anti-duplikat | Transaksi atomik berjalan benar, berkas/foto tersalin, duplikat dicegah (`santri_id`/`nisn`) | **PASS** | `PendaftaranPpdbController.php:434-481`, `common/models/PendaftaranPpdb.php:300-420` |
| **Dashboard Dual Analytics** | Analitik tahunan santri baru Masuk Pondok (`tanggal_masuk`) vs Masuk Sekolah (`tahun_masuk_sekolah`) | Query SuperAdmin selesai dalam `28.57 ms` (`+2048 KB`), data terpisah akurat (pondok=8, sekolah=12) | **PASS** | `qa_field_audit.php` (`SiteController::buildYearlyEnrollmentAnalytics`) |
| **Absensi Masuk/Pulang Sekolah** | Siswa tap kartu saat tiba di gerbang sekolah (06:45) sebelum guru memulai KBM | Tidak ada fitur absensi gerbang masuk/pulang; scanner menolak dengan `"Kelas Belum Dimulai oleh Guru"` | **FAIL** | `PortalAbsensiService.php:651-685`, `SesiAbsensiController.php:1407-1524` |
| **Absensi KBM** | Buka kelas, scan barcode, anti-duplikat, sinkronisasi `SantriSakit`, tutup kelas | Alur utama solid, tetapi ada hardcode `unit_id == 3` untuk Madin & controller lama `KbmController` crash fatal | **FAIL** | `SesiAbsensiController.php:1471,1478`, `backend/controllers/KbmController.php:12,126` |
| **Absensi Jamaah (Cron)** | Jalankan `AbsensiCronController::actionRun()` untuk Auto-Alpa Jamaah & pengecekan hari libur | (1) Query hari libur salah nama kolom (ditelan `catch`), (2) `syncSesiOtomatis()` menonaktifkan sesi tepat sebelum query `status_aktif = 1` → Auto-Alpa tidak pernah jalan | **FAIL** | `console/controllers/AbsensiCronController.php:40-46,55-68`, `common/models/PeriodeLibur.php:12-20` |
| **Absensi Makan** | Scan barcode tidak dikenal, santri Laju (Non-Mukim), salah dapur, scan ganda | Barcode tak dikenal ditolak (`qa_field_audit.php`), Laju ditolak, salah dapur diblokir, porsi ganda dicegah atomik | **PASS** | `PortalAbsensiService.php:804-1009`, `qa_field_audit.php` (`[EDGE-UNKNOWN-BARCODE]`) |
| **Absensi Haid & Izin Pulang** | Input santri laki-laki pada `SantriHaid`; input tanggal kembali < tanggal pulang pada `SantriPulang` | Keduanya ditolak validasi model secara benar | **PASS** | `qa_field_audit.php` (`[EDGE-MALE-HAID]`, `[EDGE-BAD-DATE-PULANG]`) |
| **Tahfidz (Ziyadah & Deresan)** | Pencatatan setoran harian Ziyadah & Deresan santri oleh ustadz | Fitur tidak ada sama sekali (0 tabel/model/controller/view); `scan.php` menampilkan teks rusak | **FAIL** | Grep `ziyadah|deresan|murojaah|setoran` = 0 di backend; `SantriController.php:1692`, `scan.php:1381` |
| **Scanner Offline & Rapid Scan** | Scan cepat beruntun saat jaringan lambat & flush *offline queue* setelah internet kembali | Scan kedua diam-diam dibuang (`isSubmitting`); flush gagal diam-diam hapus data saat HTTP 200 expired; CSRF basi loop tanpa batas; `html5-qrcode` CDN mati saat offline | **FAIL** | `backend/views/sesi-absensi/scan-kelas.php:32,372,449-457,482,547`, `backend/views/portal-absensi/index.php:1266,1741-1773,1920` |
| **Pembayaran Kasir & Midtrans** | Bayar tunai/cicil, webhook SHA-512, nominal mismatch, duplikat callback, refund Top-Up | Kasir & settlement/duplicate Midtrans **PASS**; namun **Refund/Chargeback Top-Up** tidak mendebit balik `saldo_uang_saku` | **FAIL** | `WebhookController.php:31-160` (PASS), `WebhookController.php:211-238` (FAIL) |
| **Rapor Madin** | Simpan nilai Madin lintas semester / tahun ajaran | Nilai ditulis ke 25 kolom datar pada tabel `santri`, menimpa riwayat semester sebelumnya | **FAIL** | `backend/controllers/SantriController.php:1093-1166` |
| **Kelanjutan MTs → MA** | Luluskan santri MTs kelas 9 dan lanjutkan ke MA kelas 10 | Identitas `santri` tunggal terjaga, riwayat tersimpan di `santri_riwayat_pendidikan`, otorisasi unit valid | **PASS** | `common/services/KelanjutanPendidikanService.php:1-250` |
| **Laporan Keuangan (Date Edge)** | Akses laporan dengan `?start_date=2026-99-99` | Memicu error 500 PostgreSQL (`Invalid datetime format`) karena parameter GET tidak divalidasi | **FAIL** | `LaporanKeuanganController.php:452-455,593-595`, `TagihanController.php:1666-1670` |
| **Backup & Recovery** | Otomasi jadwal backup, enkripsi, rotasi, off-site, dan uji restore | Hanya skrip manual `.bat`/`.py` dengan `pause`; 7 dump plaintext usang (`2026-10-11`) tersimpan di `backups/` & 2 di root | **FAIL** | `backups/`, `backup_database.bat`, `backup_database.py`, `import_database.py:141` |
| **Load Testing (10/50/100/500)** | Uji beban konkuren 10, 50, 100, dan 500 pengguna bersamaan | Tidak dijalankan — tidak ada server staging/load-test terisolasi; aturan melarang pengujian destruktif pada lingkungan aktif | **NOT TESTED** | Lingkungan lokal XAMPP tunggal tanpa staging terpisah |

---

## D. Bug & Defect Report

### [QA-CRIT-01] `AbsensiCronController` Auto-Alpa Jamaah Mati Total & Pengecekan Hari Libur Gagal Diam-Diam
- **Modul:** Absensi Jamaah / Cron (`console/controllers/AbsensiCronController.php`)
- **Tingkat Keparahan:** **Critical**
- **Deskripsi:** Terdapat dua bug fatal yang saling menumpuk di `AbsensiCronController::actionRun()`:
  1. Baris 40–46 melakukan query ke tabel `periode_libur` menggunakan kolom yang tidak ada (`status`, `tanggal_mulai_libur`, `tanggal_selesai_libur`), padahal kolom aktual di `common/models/PeriodeLibur.php:12-20,68-80` adalah `status_aktif`, `tanggal_mulai`, `tanggal_selesai`. Exception ditelan oleh blok `catch (\Throwable $e) {}` kosong sehingga `$isGlobalHoliday` selalu `false`.
  2. Baris 56 memanggil `PortalAbsensiService::syncSesiOtomatis()`, yang langsung mengubah `status_aktif = 0` pada semua sesi Jamaah yang `waktu_selesai`-nya telah lewat (`PortalAbsensiService.php:270,301-306`). Tepat di baris 64–67, cron melakukan query `SesiAbsensi::find()->where(['kategori' => 'Jamaah', 'status_aktif' => 1])->andWhere(['<', 'waktu_selesai', $nowTime])`. Karena sesi baru saja dinonaktifkan beberapa milidetik sebelumnya, query mengembalikan **0 baris**.
- **Langkah Reproduksi:** Jalankan `php yii absensi-cron/run` setelah jam selesai salah satu shalat jamaah (misalnya setelah Subuh) atau pada tanggal yang terdaftar di `periode_libur`.
- **Hasil yang Diharapkan:** Pada hari libur resmi, cron tidak menandai Alpa; pada hari aktif setelah waktu shalat berakhir, santri mukim yang belum scan otomatis ditandai Alpa (`A`).
- **Hasil Aktual:** Pengecekan hari libur selalu gagal diam-diam (`false`), dan Auto-Alpa tidak pernah menemukan sesi yang perlu diproses (0 santri diproses).
- **Bukti Error:** `console/controllers/AbsensiCronController.php:40-46,55-68` vs `common/models/PeriodeLibur.php:12-20` & `common/components/PortalAbsensiService.php:270,301-306`.

---

### [QA-CRIT-02] Fitur "Remember Me" (`enableAutoLogin`) Gagal & Memaksa Logout
- **Modul:** Autentikasi & Tenant Guard (`common/models/User.php`, `backend/components/TenantAccessGuard.php`)
- **Tingkat Keparahan:** **Critical**
- **Deskripsi:** Konfigurasi `enableAutoLogin => true` aktif di `backend/config/main.php:33` dan `frontend/config/main.php:32`. Namun ketika sesi PHP berakhir dan Yii2 memulihkan login lewat cookie `_identity`, `User.php:333-341` dan `TenantAccessGuard.php:200-214` gagal (*fail closed*) karena `$_SESSION['__auth_tenant_code']` sudah tidak ada di sesi baru.
- **Langkah Reproduksi:** Login dengan mencentang "Remember Me" → tunggu sesi PHP kedaluwarsa (atau hapus cookie `PHPSESSID` sambil mempertahankan cookie `_identity`) → muat ulang halaman.
- **Hasil yang Diharapkan:** Pengguna tetap login secara aman pada tenant yang sesuai (terverifikasi dari identitas/cookie bertanda tangan).
- **Hasil Aktual:** Pengguna langsung dipaksa logout dan dilempar ke halaman login.
- **Bukti Error:** `backend/config/main.php:33`, `common/models/User.php:333-341`, `backend/components/TenantAccessGuard.php:200-214`.

---

### [QA-HIGH-01] Optimistic Locking (`lock_version`) Tidak Terhubung — Edit Bersamaan Saling Menimpa
- **Modul:** Data Santri, Tagihan, PPDB (`common/models/Santri.php`, `Tagihan.php`, `PendaftaranPpdb.php`)
- **Tingkat Keparahan:** **High**
- **Deskripsi:** Migrasi `m261128_220000_system_audit_hardening` telah menambahkan kolom `lock_version` pada tabel `santri`, `tagihan`, dan `pendaftaran_ppdb`, tetapi **0 model** mengimplementasikan method `optimisticLock()` dan **0 form/controller** mengirim hidden field `lock_version` atau menangani `StaleObjectException`.
- **Langkah Reproduksi:** Admin A dan Admin B membuka form edit santri ID yang sama → Admin A menyimpan perubahan kamar → Admin B menyimpan perubahan nomor HP tanpa reload.
- **Hasil yang Diharapkan:** Penyimpanan Admin B ditolak dengan `StaleObjectException` dan pesan agar memuat ulang data terbaru.
- **Hasil Aktual:** Terbukti dalam simulasi `qa_field_audit.php` (`[EDGE-CONCURRENT-OPTIMISTIC-LOCK]`): kedua `save()` berhasil tanpa error (`stale_blocked=NO`), menimpa perubahan Admin A secara diam-diam.
- **Bukti Error:** Hasil grep `optimisticLock` di `common/models/*.php` dan `backend/controllers/*.php` = 0; output `qa_field_audit.php`.

---

### [QA-HIGH-02] Midtrans Refund / Chargeback Tidak Menarik Balik Saldo Uang Saku (Top-Up)
- **Modul:** Keuangan / Payment Gateway (`backend/controllers/WebhookController.php`)
- **Tingkat Keparahan:** **High**
- **Deskripsi:** Pada `WebhookController.php:211-238`, ketika Midtrans mengirim notifikasi `refund` atau `chargeback`, sistem mengubah `pembayaran.status_transaksi = 'Refunded'` dan menghitung ulang status `tagihan`, tetapi **tidak mendebit balik `santri.saldo_uang_saku`** dan tidak mencatat transaksi pembalikan di `riwayat_uang_saku` untuk tagihan bertipe Top-Up Uang Saku.
- **Langkah Reproduksi:** Wali melakukan Top-Up Rp 200.000 via Midtrans (`settlement` → saldo bertambah Rp 200.000) → transaksi di-`refund` atau `chargeback` dari sisi bank/Midtrans → webhook `refund` masuk.
- **Hasil yang Diharapkan:** Jika transaksi merupakan Top-Up, saldo santri didebit balik (atau ditandai *hold*/defisit dengan audit log) dan dicatat di `riwayat_uang_saku`.
- **Hasil Aktual:** Uang kembali ke wali/bank, tetapi saldo Rp 200.000 tetap utuh dan dapat dibelanjakan santri di kantin (*financial loss*).
- **Bukti Error:** `backend/controllers/WebhookController.php:211-238`.

---

### [QA-HIGH-03] Santri dan Wali Santri Berbagi Portal & Hak Akses Kontrol Orang Tua
- **Modul:** RBAC & Portal Wali (`common/models/User.php`, `WalisantriController.php`, `TagihanController.php`)
- **Tingkat Keparahan:** **High**
- **Deskripsi:** Role `santri` di-alias langsung ke `isWali()` (`User.php:54,243-248`). Akibatnya, santri yang login masuk ke `/walisantri/dashboard` ("Monitoring Anak") dan berhak mengakses endpoint kontrol orang tua seperti `set-limit-uang-saku` dan `ubah-pin`.
- **Langkah Reproduksi:** Login menggunakan akun ber-role `santri` → buka `/walisantri/dashboard` → ubah limit belanja harian uang saku atau ubah PIN kartu kantin.
- **Hasil yang Diharapkan:** Santri memiliki portal tersendiri (read-only untuk jadwal/nilai/saldo) dan **dilarang** mengubah limit harian atau PIN yang ditetapkan Wali Santri.
- **Hasil Aktual:** Santri dapat menaikkan atau menghapus batas belanja harian yang dipasang orang tuanya sendiri.
- **Bukti Error:** `common/models/User.php:54,243-248`, `backend/controllers/WalisantriController.php:290-368`, `backend/controllers/TagihanController.php:1187-1213`.

---

### [QA-HIGH-04] 4 Cacat Kritis pada Offline Queue & Rapid Multi-Scan Scanner Absensi
- **Modul:** Portal Absensi & Scan Kelas (`backend/views/portal-absensi/index.php`, `backend/views/sesi-absensi/scan-kelas.php`)
- **Tingkat Keparahan:** **High**
- **Deskripsi:**
  1. **Silent Drop saat Rapid Scan:** `if (!cleanCode || isSubmitting) return;` (`scan-kelas.php:482`, `portal-absensi/index.php:1773`) membuang scan santri kedua secara diam-diam (tanpa bunyi/peringatan) jika request santri pertama masih *in-flight* di jaringan lambat.
  2. **Silent Data Loss saat Flush Offline:** Endpoint `actionProsesScan` tidak menerima timestamp `ts` dari antrean lokal. Jika internet pulih setelah jam makan/jamaah/kelas tutup, server membalas HTTP 200 `{success: false, title: "Di Luar Jam Makan"}`. JS hanya memeriksa `if (!r.ok)` (`portal-absensi/index.php:1751`, `scan-kelas.php:457`), menganggap flush berhasil, lalu **menghapus permanen** data presensi dari `localStorage`.
  3. **Stale CSRF Loop:** `CSRF_TOKEN` dikunci saat page load (`scan-kelas.php:372`, `portal-absensi/index.php:1266`). Jika sesi berubah saat offline, flush menerima HTTP 400 berulang tanpa batas dan tanpa peringatan re-login.
  4. **Ketergantungan CDN saat Offline:** `html5-qrcode@2.3.8` dimuat dari `https://unpkg.com/...` (bahkan *lazy-loaded* saat tombol kamera diklik di `portal-absensi/index.php:1920`), sehingga kamera mati total saat offline. `scan-kelas.php:547` juga memuat `ui-avatars.com` saat offline.
- **Langkah Reproduksi:** Putuskan internet pada tablet petugas dapur/kelas → klik tombol kamera atau scan 2 kartu beruntun → sambungkan internet kembali setelah sesi selesai.
- **Hasil yang Diharapkan:** Scan cepat masuk antrean terurut; library kamera tersedia lokal/ter-cache SW; data offline menyimpan timestamp scan & memberi laporan gagal flush jika ditolak bisnis.
- **Hasil Aktual:** Scan cepat hilang diam-diam, kamera gagal dimuat offline, dan data antrean offline terhapus diam-diam saat sesi sudah lewat.
- **Bukti Error:** `scan-kelas.php:32,372,449-457,482,547`; `portal-absensi/index.php:1266,1700-1773,1920`.

---

### [QA-HIGH-05] Nilai Rapor Madin Masih Disimpan sebagai 25 Kolom Datar pada Tabel `santri`
- **Modul:** Akademik Madin / Rapor (`backend/controllers/SantriController.php`)
- **Tingkat Keparahan:** **High**
- **Deskripsi:** `SantriController::actionRaporMadin` (`:1093-1166`) masih menyimpan nilai Madin langsung pada 25 kolom datar tabel `santri` (`nilai_tauhid`, `nilai_fiqih`, dll.) tanpa relasi `tahun_ajaran_id` maupun `semester`.
- **Langkah Reproduksi:** Input nilai Rapor Madin Semester Ganjil → pada Semester Genap atau tahun ajaran berikutnya, input nilai baru untuk santri yang sama.
- **Hasil yang Diharapkan:** Nilai tersimpan historis per santri, mata pelajaran, tahun ajaran, dan semester.
- **Hasil Aktual:** Nilai semester/tahun sebelumnya tertimpa permanen dan tidak bisa dicetak ulang.
- **Bukti Error:** `backend/controllers/SantriController.php:1093-1166`.

---

### [QA-HIGH-06] Backup & Recovery Tidak Memenuhi Standar Produksi
- **Modul:** Infrastruktur & Pemulihan Bencana (`backups/`, `backup_database.bat`, `backup_database.py`, `import_database.py`)
- **Tingkat Keparahan:** **High**
- **Deskripsi:** Tidak ada backup otomatis terjadwal (Windows Task Scheduler/cron), tidak ada rotasi/retensi, tidak ada enkripsi, tidak ada salinan *off-site*, tidak ada backup folder `uploads/`, dan skrip restore (`import_database.py:141`) di-hardcode ke `pesantren_baru_pgsql.sql` di root proyek (bukan file `.dump` terbaru). Selain itu, terdapat **7 file dump SQL/binary plaintext** berumur >1 bulan (`2026-10-11`, @2,7 MB) di `backups/` dan 2 file di root proyek yang hanya bergantung pada `.htaccess` Apache.
- **Langkah Reproduksi:** Periksa direktori `backups/` dan isi `backup_database.bat` / `import_database.py`.
- **Hasil yang Diharapkan:** Backup otomatis harian terenkripsi, terverifikasi *restore*-nya, tersimpan di luar webroot & *off-site*, mencakup DB + media/uploads.
- **Hasil Aktual:** Backup terakhir di folder `backups/` tertanggal `2026-10-11`, tidak terenkripsi, dan berada di dalam direktori webroot proyek.
- **Bukti Error:** `backups/backup_pesantren_baru_20261011_*.sql`/`.dump`, `backup_database.bat` (berisi `pause`), `import_database.py:141`.

---

### [QA-MED-01] Hardcode `unit_id == 3` pada `SesiAbsensiController::actionMulaiKelas`
- **Modul:** Absensi KBM (`backend/controllers/SesiAbsensiController.php`)
- **Tingkat Keparahan:** **Medium**
- **Deskripsi:** Baris 1471 dan 1478 membandingkan `$pengampu->unit_id == 3` secara hardcoded alih-alih `User::resolvePesantrenUnitId()`. Pada tenant SaaS lain dengan ID unit Madin ≠ 3, sesi Madin salah diklasifikasikan sebagai `'Akademik'` dan memakai kalender libur sekolah formal.
- **Bukti Error:** `backend/controllers/SesiAbsensiController.php:1471,1478`.

---

### [QA-MED-02] Controller Usang `KbmController` Fatal Crash (`Class common\models\AbsenSiswa not found`)
- **Modul:** Akademik (`backend/controllers/KbmController.php`)
- **Tingkat Keparahan:** **Medium**
- **Deskripsi:** `KbmController.php:12,126` mengimpor dan menginstansiasi `common\models\AbsenSiswa` yang tidak ada di `common/models/`. Mengirim POST ke `/kbm/kelas` memicu fatal error PHP 500.
- **Bukti Error:** `backend/controllers/KbmController.php:12,126`; `Test-Path common/models/AbsenSiswa.php` = `False`.

---

### [QA-MED-03] Parameter Tanggal GET Tanpa Validasi Memicu PostgreSQL 500 Error
- **Modul:** Laporan Keuangan & Export Tagihan (`LaporanKeuanganController.php`, `TagihanController.php`)
- **Tingkat Keparahan:** **Medium**
- **Deskripsi:** `LaporanKeuanganController::actionIndex` (`:452-455`), `actionExport` (`:593-595`), dan `TagihanController::actionExportExcel` (`:1666-1670`) meneruskan `start_date`/`end_date` mentah dari GET langsung ke klausa `BETWEEN` PostgreSQL tanpa validasi format `Y-m-d`. Input `?start_date=2026-99-99` melempar exception `Invalid datetime format` (HTTP 500), dan `start_date > end_date` mengembalikan tabel kosong tanpa pesan kesalahan.
- **Bukti Error:** `backend/controllers/LaporanKeuanganController.php:452-455,593-595`, `backend/controllers/TagihanController.php:1666-1670`.

---

### [QA-MED-04] Potensi Race Condition pada `Santri::generateNextNis()`
- **Modul:** PPDB / Data Santri (`common/models/Santri.php`)
- **Tingkat Keparahan:** **Medium**
- **Deskripsi:** `Santri::generateNextNis()` (`common/models/Santri.php:905-926`) membaca NIS maksimum lalu menambah +1 tanpa PostgreSQL `SEQUENCE` atau `pg_advisory_xact_lock`. Jika dua admin menekan tombol "Terima PPDB" secara bersamaan, salah satunya dapat gagal karena bentrok unique index NIS.
- **Bukti Error:** `common/models/Santri.php:905-926`.

---

### [QA-MED-05] `admin_3` (Admin Madin) Masih Bisa Mengakses Santri Non-Mukim via Direct ID
- **Modul:** RBAC Data Santri (`backend/controllers/SantriController.php`)
- **Tingkat Keparahan:** **Medium**
- **Deskripsi:** `SantriController.php:587-589` tidak memfilter `status_mukim` untuk `admin_3`, sehingga Admin Madin masih dapat melihat/mengedit santri formal-only (Non-Mukim) via URL ID langsung meskipun santri tersebut tidak termasuk populasi Madin.
- **Bukti Error:** `backend/controllers/SantriController.php:587-589`.

---

### [QA-MED-06] Teks UI Rusak (`Program Tahfidz (Tahfidz (1 - 10) Juz)`) pada Halaman Scan Santri
- **Modul:** Kartu/Scan Santri (`backend/controllers/SantriController.php`, `backend/views/santri/scan.php`)
- **Tingkat Keparahan:** **Medium**
- **Deskripsi:** `SantriController.php:1692` mengisi `'juz_hafal' => $santri->tingkatan_quran ?: 0`, lalu `scan.php:1381` menggabungkannya dengan `'Program Tahfidz (' + st.prestasi.juz_hafal + ' Juz)'`, menghasilkan teks rusak seperti `"Program Tahfidz (Tahfidz (1 - 10) Juz)"`.
- **Bukti Error:** `backend/controllers/SantriController.php:1692`, `backend/views/santri/scan.php:1381`.

---

### [QA-LOW-01] Inkonsistensi Batas Maksimal Limit Harian Uang Saku & Hardcode Nama Lembaga di Error Page
- **Modul:** Portal Wali & Error Handler (`WalisantriController.php`, `TagihanController.php`, `backend/views/site/error.php`)
- **Tingkat Keparahan:** **Low**
- **Deskripsi:** Batas maksimal limit belanja harian berbeda antara `WalisantriController.php:354` (`Rp 50.000.000`) dan `TagihanController.php:1199` (`Rp 10.000.000`). Selain itu, `backend/views/site/error.php:20` masih meng-hardcode `"SIAKAD Pesantren Darul Hikmah Kyai Abdan"` sehingga tidak mengikuti branding tenant SaaS.

---

## E. Security Findings

Evaluasi keamanan pasca-remediasi terhadap 7 role pengguna (`Super Admin`, `Admin`, `Admin Unit`, `Bendahara`, `Guru/Ustadz`, `Santri`, `Wali Santri`):

| Aspek Keamanan | Status | Temuan & Bukti |
|---|---|---|
| **SQL Injection** | **PASS** | 0 query raw dengan interpolasi input user ditemukan di seluruh `backend/controllers/*.php`. |
| **Autentikasi & Session** | **FAIL** | `YII_DEBUG=false` & `YII_ENV='prod'` aman secara default (`index.php:5-9`), namun `enableAutoLogin` rusak (`QA-CRIT-02`). |
| **Otorisasi Role (Vertical/Horizontal)** | **PARTIAL FAIL** | Isolasi `bendahara_4/5/6`, `Guru`, `Admin Unit` formal, dan `Wali Santri` antar-anak sudah baik. **Gagal pada:** (1) `santri` bisa akses kontrol parental `walisantri` (`QA-HIGH-03`), (2) `admin_3` bisa akses santri Non-Mukim via direct ID (`QA-MED-05`). |
| **Payment Gateway & Financial Integrity** | **PARTIAL FAIL** | Midtrans fail-closed tanpa server key, verifikasi SHA-512 `hash_equals`, verifikasi `gross_amount`, `FOR UPDATE` lock, PIN rate-limit (5x/5 menit), dan `_tx_token` idempotency sudah sangat kuat. **Gagal pada:** Refund Top-Up tidak membalik saldo uang saku (`QA-HIGH-02`). |
| **File Upload Validation** | **PASS** | Ekstensi dan ukuran file divalidasi (`PendaftaranPpdb` 5MB/3MB, `ModulAjar` 30MB, `SoalUjian` 25MB). |
| **Kebocoran Data Sensitif (Backup)** | **FAIL** | 7 file dump PostgreSQL plaintext (`2.7 MB` masing-masing) berada di dalam folder proyek `backups/` dan 2 di root proyek — berisiko terekspos jika konfigurasi Apache `.htaccess` tidak aktif saat migrasi server (`QA-HIGH-06`). |
| **Error Handling** | **PARTIAL FAIL** | `start_date`/`end_date` tidak divalidasi memicu PostgreSQL error 500 (`QA-MED-03`). |

---

## F. Performance Findings

### 1. Hasil Pengukuran Nyata (Single-User / Local PostgreSQL 18.6)
Diukur langsung melalui `scratch/qa_field_audit.php` terhadap database aktif (ukuran DB: **16 MB**, 253 index publik, 14 santri aktif, 58 tagihan, 2 kantin aktif):

| Operasi / Query | Waktu Eksekusi Terukur | Memori / Catatan | Penilaian |
|---|---|---|---|
| DB Ping & PG Version (`SELECT version()`) | `43.86 ms` | Koneksi awal TCP lokal | Normal |
| Count Santri Aktif (`14` baris) | `8.84 ms` | Terindeks | Cepat |
| Agregasi `Tagihan` (`LEFT JOIN SUM`, 58 tagihan) | `7.74 ms` | 1 query agregasi (bebas N+1) | Cepat |
| `Kantin::getStatsMap()` (2 kantin aktif) | `9.21 ms` | Single `GROUP BY` (bebas N+1) | Cepat |
| `Presensi` Grouped Count Hari Ini | `3.74 ms` | Terindeks | Sangat Cepat |
| `SiteController::buildYearlyEnrollmentAnalytics()` (SuperAdmin) | `28.57 ms` | `+2048 KB` delta RAM | Cepat |
| `RaporController::preloadBatchClassNilai()` (10 santri) | `35.63 ms` | Batch preload aktif | Cepat |
| **Peak PHP Memory Usage (seluruh benchmark)** | **8 MB** | Sangat ringan | Baik |

### 2. Uji Beban Konkuren (10, 50, 100, 500 Pengguna Bersamaan)
| Skenario Beban | Status | Keterangan & Risiko Prediktif |
|---|---|---|
| **10 Concurrent Users** | **NOT TESTED** | Belum ada lingkungan *staging* terisolasi untuk load testing. |
| **50 Concurrent Users** | **NOT TESTED** | Perlu pengujian khusus antrean scan makan/jamaah serentak & *connection pooling* PG. |
| **100 Concurrent Users** | **NOT TESTED** | Potensi antrean lock pada `Tagihan`/`Santri` saat pembayaran massal atau PPDB bersamaan (`generateNextNis`). |
| **500 Concurrent Users** | **NOT TESTED** | XAMPP default Apache/mod_php + PostgreSQL `max_connections=100` tanpa PgBouncer & Redis session/cache diprediksi akan menjadi *bottleneck* utama saat mencapai 100–500 pengguna serentak. |

---

## G. Field Simulation Findings (15 Skenario Operasional Pesantren)

| No | Skenario Lapangan | Status | Ringkasan Hasil Simulasi & Kondisi Ekstrem |
|---|---|---|---|
| 1 | **Pendaftaran santri baru (PPDB)** | **READY** | Alur terima PPDB atomik, salin berkas/foto, auto-NIS, quota guard, WA password awal. *Catatan:* Penempatan kelas/kamar/dapur belum otomatis saat diterima; `generateNextNis()` rawan race condition jika 2 admin klik bersamaan. |
| 2 | **Penempatan santri pada unit pendidikan** | **READY (Manual)** | Mendukung dual enrollment Formal + Madin, komplek/kamar, dapur, dan `tingkatan_quran`. *Celah:* Belum ada wizard penempatan massal kamar/dapur untuk angkatan baru. |
| 3 | **Absensi masuk sekolah** | **MISSING** | **Tidak tersedia.** Tidak ada tap-in gerbang sekolah pagi; siswa yang scan pukul 06:45 sebelum guru memulai Jam Ke-1 ditolak sistem (`"Kelas Belum Dimulai oleh Guru"`). |
| 4 | **Absensi kegiatan belajar (KBM)** | **READY WITH BUGS** | Portal guru, mulai/tutup kelas, scan barcode, auto-sinkron `SantriSakit`, anti-duplikat solid. *Bug:* Hardcode `unit_id == 3` (`QA-MED-01`) dan controller lama `KbmController` fatal crash (`QA-MED-02`). |
| 5 | **Absensi pulang** | **MISSING (Siswa)** | **Tidak tersedia untuk pulang sekolah harian.** Yang ada hanya Izin Pulang Pondok multi-hari (`SantriPulangController`) dan Check-Out GPS khusus Guru (`AbsensiController`). |
| 6 | **Absensi mengaji** | **PARTIAL** | Hanya mendukung kelas Madin via `kelas_madin_id`. `TingkatanQuran` (mis. Jet Tempur / Tahfidz) hanya label teks statis — tidak bisa membuka sesi absensi per kelompok mengaji Al-Qur'an. |
| 7 | **Pencatatan ziyadah dan deresan** | **MISSING** | **Tidak tersedia sama sekali.** Nol tabel/model/controller/view untuk setoran harian Al-Qur'an (juz/surah/ayat, ziyadah, deresan/murojaah, nilai kelancaran/tajwid). |
| 8 | **Absensi jamaah** | **CRITICAL BUG** | Scan realtime 5 waktu + proteksi komplek + auto-Izin `SantriHaid` + terlambat >15 menit sangat solid. **Namun** cron Auto-Alpa (`AbsensiCronController`) mati total (`QA-CRIT-01`). |
| 9 | **Absensi makan** | **READY** | Validasi jam makan, penolakan santri Non-Mukim (Laju), isolasi dapur (`dapur_id`), dan anti-ambil porsi ganda berjalan ketat dan atomik. |
| 10 | **Pembuatan tagihan** | **READY** | Single & mass generate validasi nominal > 0, `jatuh_tempo` ketat, firewall unit/Madin, dan default tagihan pondok hanya ke santri mukim. |
| 11 | **Pembayaran santri** | **READY WITH BUG** | Kasir (`FOR UPDATE`, anti-overpayment, cicilan), Midtrans settlement/duplikat, dan Kantin Cashless (PIN rate-limit, `_tx_token`) sangat kuat. **Celah:** Refund/chargeback Top-Up tidak membalik saldo (`QA-HIGH-02`). |
| 12 | **Pencatatan nilai** | **PARTIAL** | Nilai KBM Formal/Madin (0–100, bobot 30/30/40) dan Ekstra solid; namun **Rapor Madin** di `SantriController::actionRaporMadin` masih menimpa 25 kolom datar pada tabel `santri` (`QA-HIGH-05`). |
| 13 | **Kenaikan kelas** | **READY** | Pemisahan formal vs madin terkunci sesuai role, anti-duplikat kelas/lintas unit, transaksi atomik. |
| 14 | **Kelulusan MTs menuju MA** | **READY** | `KelanjutanPendidikanService` menjaga 1 identitas `santri`, mengarsipkan riwayat di `santri_riwayat_pendidikan`, mendeteksi tingkat akhir (MTs 9, MA 12, Madin 3), dan memverifikasi hak akses unit. |
| 15 | **Pembuatan laporan bulanan** | **READY WITH BUG** | Agregasi SQL `SUM CASE`, pemisahan Dana Amanah, rekap absensi & kinerja guru solid. *Bug:* Parameter `start_date`/`end_date` tanpa validasi dapat memicu 500 error (`QA-MED-03`). |

### Ringkasan Usability Mobile (6 Persona)
1. **Admin:** GridView lebar mengandalkan scroll horizontal; penempatan kamar/dapur belum massal.
2. **Bendahara:** Tabel ringkasan multi-unit butuh scroll horizontal; belum ada tombol preset tanggal ("Bulan Ini", "Bulan Lalu").
3. **Guru:** `portal-guru.php` responsif baik di mobile, tetapi `scan-kelas.php` gagal kamera saat offline (`unpkg` CDN) & membuang rapid scan.
4. **Petugas Absensi (Dapur/Jamaah):** Penyimpanan mode/dapur/komplek di `localStorage` sangat membantu, tetapi rawan kehilangan data saat offline dan tidak memiliki badge penghitung antrean offline di `portal-absensi/index.php`.
5. **Wali Santri:** 5 tabel terpisah dengan `max-height: 400px; overflow: auto` di `walisantri/dashboard.php` menyebabkan *scroll-trapping* di layar HP; tidak ada kartu progres Tahfidz/Ziyadah.
6. **Santri:** Belum punya portal khusus; diarahkan ke dashboard Wali Santri bertajuk *"Monitoring Anak"*.

---

## H. Missing Features & Gap Analysis

| No | Fitur yang Belum Ada / Tidak Lengkap | Dampak Operasional Lapangan | Prioritas |
|---|---|---|---|
| 1 | **Modul Tahfidz (Pencatatan Ziyadah, Deresan/Murojaah, Juz/Surah/Ayat)** | Program Tahfidz yang dipromosikan di website tidak bisa dicatat/dipantau di SIAKAD maupun dilihat Wali Santri. | **High** |
| 2 | **Absensi Masuk & Pulang Gerbang Sekolah (Harian)** | Siswa yang hadir pagi di gerbang sekolah tidak tercatat jam kedatangan/keterlambatan/kepulangannya secara terpisah dari KBM. | **High** |
| 3 | **Portal Khusus Role `Santri` (Terpisah dari Wali Santri)** | Risiko bypass limit belanja & PIN; pengalaman pengguna santri tidak sesuai (melihat label "Monitoring Anak"). | **High** |
| 4 | **Sistem Backup Otomatis Terenkripsi & Off-Site (DB + Uploads)** | Risiko kehilangan seluruh data keuangan & akademik jika server lokal rusak/ransomware. | **High** |
| 5 | **Normalisasi Tabel Nilai Rapor Madin (Berbasis Tahun Ajaran & Semester)** | Riwayat nilai Madin semester sebelumnya hilang tertimpa setiap ganti semester. | **High** |
| 6 | **Integrasi `TingkatanQuran` dengan Sesi Absensi Mengaji** | Pengelompokan mengaji Al-Qur'an (non-kelas Madin) belum bisa diabsen per kelompok tingkatan. | **Medium** |
| 7 | **Bulk Import Excel/CSV (Santri & Guru) + Bulk Placement Kamar/Dapur** | Admin harus menginput/memindahkan ratusan santri baru satu per satu setiap awal tahun ajaran. | **Medium** |
| 8 | **Local Bundling `html5-qrcode` + Offline Queue Timestamping & Re-Auth** | Petugas dapur/jamaah kehilangan data absensi saat Wi-Fi pondok terputus. | **High** |

---

## I. Recommendations

> **Catatan:** Sesuai aturan audit, tidak ada satu pun rekomendasi di bawah ini yang diterapkan secara otomatis.

### Prioritas Critical (Wajib Sebelum Pilot / Produksi)
1. **Perbaiki `AbsensiCronController::actionRun()` (`QA-CRIT-01`):**
   - Ganti query `periode_libur` agar memanggil helper resmi `PeriodeLibur::isHariLibur()` atau kolom aktual (`status_aktif`, `tanggal_mulai`, `tanggal_selesai`) dan log error (jangan empty `catch`).
   - Balik urutan eksekusi: proses Auto-Alpa pada sesi Jamaah yang baru berakhir **sebelum** `syncSesiOtomatis()` menonaktifkannya (atau tandai dengan kolom/flag `auto_alpa_processed_at` alih-alih bergantung pada `status_aktif = 1`).
2. **Perbaiki "Remember Me" (`QA-CRIT-02`):**
   - Pulihkan `$_SESSION['__auth_tenant_code']` secara aman saat event `EVENT_AFTER_LOGIN` (`cookieBased = true`) dari identitas user yang terverifikasi, atau matikan `enableAutoLogin` secara eksplisit jika kebijakan keamanan mengharuskan login ulang per sesi.

### Prioritas High (Wajib Sebelum Produksi Penuh)
3. **Tangani Pembalikan Saldo pada Midtrans Refund/Chargeback (`QA-HIGH-02`):**
   - Di `WebhookController.php:211-238`, jika `tagihan` bertipe Top-Up Uang Saku, lakukan lock `FOR UPDATE` pada `santri`, kurangi `saldo_uang_saku` secara atomik (atau catat piutang/defisit jika saldo sudah terpakai), dan buat entri reversal di `riwayat_uang_saku` + `audit_log`.
4. **Pisahkan Role `santri` dari `walisantri` (`QA-HIGH-03`):**
   - Hapus alias `'santri'` dari `User::isWali()` untuk endpoint mutasi kontrol orang tua (`set-limit-uang-saku`, `ubah-pin`) dan sediakan tampilan read-only khusus santri.
5. **Aktifkan `optimisticLock()` pada Model Inti (`QA-HIGH-01`):**
   - Implementasikan `optimisticLock() { return 'lock_version'; }` pada `Santri`, `Tagihan`, `PendaftaranPpdb`, sertakan hidden input `lock_version` di form, dan tangkap `StaleObjectException` di controller dengan flash message ramah pengguna.
6. **Perbaiki Offline Queue & Rapid Multi-Scan Scanner (`QA-HIGH-04`):**
   - Bundle `html5-qrcode` secara lokal (di `backend/web/js/` + precache Service Worker).
   - Ubah `isSubmitting` menjadi antrean FIFO ringan di memori agar rapid scan tidak dibuang.
   - Kirim timestamp `scanned_at` pada payload offline flush, periksa `json.success` (jangan hapus dari `localStorage` jika ditolak karena CSRF/session expired), dan tambahkan badge jumlah antrean offline di `portal-absensi/index.php`.
7. **Bangun Automasi Backup & Hapus Dump Plaintext dari Webroot (`QA-HIGH-06`):**
   - Pindahkan seluruh file `.sql`/`.dump` keluar dari direktori webroot, jadwalkan `pg_dump -Fc` + arsip `uploads/` harian via Task Scheduler/cron dengan enkripsi, rotasi 30 hari, sinkronisasi *off-site*, dan uji *restore* berkala.
8. **Normalisasi Rapor Madin & Bangun Modul Tahfidz (Ziyadah/Deresan) serta Absensi Gerbang (`QA-HIGH-05`, Gap #1 & #2):**
   - Pindahkan nilai Rapor Madin ke tabel relasional (`nilai_madin` per `tahun_ajaran_id` & `semester`).
   - Buat tabel & modul `tahfidz_setoran` (Ziyadah, Deresan/Murojaah, Juz/Surah/Ayat, Predikat, Ustadz) yang terintegrasi ke Dashboard Wali Santri.
   - Tambahkan mode `Absensi Gerbang Sekolah` (Masuk/Pulang harian) di `PortalAbsensiService`.

### Prioritas Medium
9. Ganti hardcode `$pengampu->unit_id == 3` dengan `User::resolvePesantrenUnitId()` (`QA-MED-01`).
10. Hapus atau perbaiki `KbmController.php` agar tidak crash (`QA-MED-02`).
11. Tambahkan validasi format tanggal `Y-m-d` dan pengecekan `start_date <= end_date` pada `LaporanKeuanganController` & `TagihanController::actionExportExcel` (`QA-MED-03`).
12. Lindungi `Santri::generateNextNis()` dengan `pg_advisory_xact_lock` atau PostgreSQL `SEQUENCE` (`QA-MED-04`).
13. Batasi `admin_3` pada `SantriController` agar tidak dapat mengakses santri Non-Mukim (`QA-MED-05`).
14. Perbaiki tampilan `juz_hafal` di `SantriController.php:1692` & `scan.php:1381` (`QA-MED-06`), serta rencanakan *load testing* 10/50/100/500 pengguna pada server *staging* (dengan PgBouncer + Redis/APCu).

### Prioritas Low
15. Samakan batas maksimal limit uang saku harian (`WalisantriController` vs `TagihanController`), buat `site/error.php` mengikuti nama tenant, tambahkan preset cepat tanggal di laporan keuangan, dan kurangi nested `overflow: auto` pada `walisantri/dashboard.php` mobile.

---

## J. Final Readiness Assessment

### Penilaian Akhir: **`Needs Major Improvement`** *(untuk Production Penuh)*

**Alasan Berbasis Bukti:**
1. **Keamanan & Integritas Inti Sudah Jauh Lebih Baik:** Bebas SQLi pada controller, RBAC keuangan dinamis, Midtrans SHA-512 & `FOR UPDATE` solid, PPDB → Santri dan Kelanjutan MTs → MA teruji dengan baik, dan query single-user sangat cepat (`3.74–35.63 ms`, peak RAM `8 MB`).
2. **Penghambat Produksi yang Masih Aktif:**
   - Auto-Alpa Jamaah (`AbsensiCronController`) tidak berfungsi sama sekali (`QA-CRIT-01`).
   - Fitur "Remember Me" masih memaksa logout (`QA-CRIT-02`).
   - Celah finansial Refund Top-Up Midtrans (`QA-HIGH-02`), bypass kontrol orang tua oleh akun `santri` (`QA-HIGH-03`), potensi hilang data saat scanner offline (`QA-HIGH-04`), dan ketiadaan backup otomatis terenkripsi (`QA-HIGH-06`).
   - Modul operasional inti pesantren (**Pencatatan Ziyadah & Deresan** serta **Absensi Gerbang Masuk/Pulang Sekolah**) belum tersedia.
   - Uji beban konkuren 10–500 pengguna belum pernah dilakukan (`NOT TESTED`).

**Jalur Tercepat Menuju Implementasi Bertahap:**
- **Fase 1 (Menuju `Ready for Controlled Pilot` — 1 Unit):** Selesaikan `QA-CRIT-01`, `QA-CRIT-02`, `QA-HIGH-02`, `QA-HIGH-03`, `QA-HIGH-06`, `QA-MED-01`, `QA-MED-02`, `QA-MED-03`.
- **Fase 2 (Menuju `Ready for Production` Penuh):** Selesaikan `QA-HIGH-01` (optimistic locking), `QA-HIGH-04` (offline scanner), `QA-HIGH-05` (normalisasi Rapor Madin), bangun modul Ziyadah/Deresan & Absensi Gerbang, lalu jalankan *load test* 10–500 pengguna pada lingkungan *staging*.

---
*Laporan selesai disusun dalam mode **STRICT READ-ONLY**. Tidak ada perubahan kode, database, atau konfigurasi yang dilakukan selama audit.*

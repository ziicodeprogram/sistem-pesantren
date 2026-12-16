# Laporan Audit Keamanan Aplikasi (Security Code Review)
**Sistem Informasi Akademik & Manajemen Pesantren (SIAKAD — Yii2 Advanced / PHP 8.2 / PostgreSQL 18)**

- **Tanggal Audit:** 25 November 2026
- **Mode Audit:** Read-Only Static & Architectural Security Code Review (Zero Modification)
- **Standar Acuan:** OWASP Top 10 (2021) & CWE Top 25
- **Ruang Lingkup:** Seluruh codebase (`backend/`, `frontend/`, `common/`, `console/`, `config/`, `.htaccess`, `vagrant/`, `docker-compose.yml`, `composer.json`/`composer.lock`, serta skrip utilitas root)

---

## 1. Ringkasan Eksekutif

Aplikasi ini telah memiliki fondasi pertahanan yang cukup baik di beberapa area kritis (parameterisasi query SQL secara konsisten, verifikasi signature SHA-512 pada webhook Midtrans, penguncian baris saldo pada Bank Mini & Kantin, penggunaan `proc_open` berbasis array pada provisioning tenant, serta filter multi-tenant dasar).

Namun, hasil audit menyeluruh menemukan **28 celah keamanan terverifikasi** — termasuk **2 temuan Critical** dan **10 temuan High** — yang harus segera ditangani sebelum aplikasi digunakan di lingkungan produksi. Dua risiko terbesar berasal dari:
1. **Ketidaksesuaian tipe data kembalian (return-type mismatch)** pada `SecurityHelper::validateUpload()` yang secara sistemik melumpuhkan seluruh validasi unggah berkas di 7 controller (membuka celah Stored XSS lintas origin dan potensi RCE pada konfigurasi server tertentu).
2. **Endpoint pendaftaran publik bawaan Yii2 (`frontend/site/signup`)** yang masih aktif dengan status default `ACTIVE` dan role default `walisantri`, dikombinasikan dengan pencocokan NIS longgar di `Santri::findByUser()`, sehingga memungkinkan pengambilalihan akun walisantri/santri mana pun tanpa autentikasi.

### Ringkasan Jumlah Temuan

| Tingkat Keparahan | Jumlah | Ringkasan Kategori Utama |
| :--- | :---: | :--- |
| **Critical** | **2** | Bypass total validasi file upload (7 controller); Pengambilalihan akun Walisantri tanpa autentikasi via public signup |
| **High** | **10** | Race condition double-credit pembayaran kasir; Fail-open multi-tenant; Salah pakai `resolvePesantrenUnitId()` lintas unit; Eskalasi horizontal Guru; Bypass kepemilikan write Presensi/Nilai; Fail-open & transfer sepihak Kelanjutan Pendidikan; IDOR PPDB; Stored/Reflected XSS di Admin PPDB, Scanner, Frontend CMS (7 halaman), & Backend views |
| **Medium** | **11** | Mass Assignment model; PIN default plaintext `'123456'` & kriptografi MD5 lemah; Ganti password tanpa verifikasi password lama; Bypass batas penarikan dana; Mutasi Midtrans via GET (tanpa CSRF); Filter unit Pembayaran rusak; IDOR Pengumuman; Celah scope & prompt injection AI; Bypass kuota SaaS; Berkas privat di webroot & Nginx/artefak root; Kebocoran PII/medis `cari-barcode` |
| **Low** | **5** | CSP `Report-Only` + `unsafe-inline`/`unsafe-eval` & `X-Forwarded-Proto`; CDN tanpa SRI & versi mengambang; Account enumeration & missing rate-limit password reset; Kebocoran agregat dashboard/chat & interpolasi JS minor; Skrip utilitas & config EOL/test |
| **Info** | **2** | Kontrol keamanan yang sudah terverifikasi baik (Clean Controls); Status dependensi & kesiapan `.env` produksi |
| **Total** | **30** | **(28 Temuan Keamanan + 2 Catatan Informasi)** |

---

## 2. Detail Temuan Keamanan

---

### CRITICAL FINDINGS

---

#### [CRIT-01] Bypass Total Validasi File Upload Akibat Ketidaksesuaian Tipe Kembalian `SecurityHelper::validateUpload()` (CWE-434 / OWASP A04, A03)

- **Tingkat Keparahan:** **Critical**
- **Lokasi File & Baris Kode:**
  - Definisi: `common/components/SecurityHelper.php:151-187`
  - Pemanggil terdampak (7 controller):
    1. `frontend/controllers/SiteController.php:602, 607, 612, 634-639, 716` (`actionDaftarUlang` & `actionDownloadBerkasPpdb` — portal publik berbasis token)
    2. `backend/controllers/SantriController.php:213, 222, 248, 333, 342, 376, 1525` (`actionCreate`, `actionUpdate`, `actionDownloadBerkas`)
    3. `backend/controllers/PengaturanFrontendController.php:239-244, 353-356` (`actionSimpan`, `actionSimpanBerita`)
    4. `backend/controllers/PengajuanProposalController.php:145, 152, 160, 239` (`actionCreate` — dapat diakses semua staf non-wali termasuk `guru`, `kasir`, `dapur`, `keamanan`, `editor_web`)
    5. `backend/controllers/PendaftaranPpdbController.php:240, 245, 309, 314, 473` (`actionCreate`, `actionUpdate`, `actionDownloadBerkas`)
    6. `backend/controllers/PengumumanController.php:227, 238, 278, 289` (`actionCreate`, `actionUpdate`)
    7. `backend/controllers/GuruController.php:96-99, 143-146` *(dampak terbalik: selalu menolak semua unggahan foto guru karena mengecek `$err !== null` terhadap nilai array)*
- **Deskripsi Masalah:**
  `SecurityHelper::validateUpload()` hanya menerima 4 parameter dan **selalu mengembalikan associative `array`** (`['valid' => bool, 'error' => ?string, 'ext' => string]`). Di PHP, setiap array tidak kosong selalu dievaluasi sebagai `true` (`(bool)$array === true` dan `!$array === false`).
  Enam controller di atas memanggil fungsi ini seolah-olah mengembalikan `bool` dan menerima parameter ke-5 `&$errMsg`:
  - `if (!SecurityHelper::validateUpload($file, ..., $errMsg))` **selalu bernilai `false`** → berkas tidak valid tidak pernah ditolak.
  - `if (SecurityHelper::validateUpload($file, ..., $errMsg))` **selalu bernilai `true`** → berkas selalu diterima.
  Selanjutnya berkas disimpan menggunakan ekstensi asli dari klien (`$file->extension`) dan pada beberapa endpoint langsung ditulis/disalin ke direktori webroot (`backend/web/uploads/santri/`, `frontend/web/uploads/cms/`, `backend/web/uploads/proposal/`) serta disajikan secara `inline => true` melalui PHP `sendFile()`.
- **Potensi Dampak:**
  - **Same-Origin Stored XSS:** Endpoint download berkas (`actionDownloadBerkas`, `actionDownloadBerkasPpdb`, `PengajuanProposalController::actionDownload`) menyajikan file melalui PHP dengan `['inline' => true]`, melewati perlindungan `.htaccess` dan mengembalikan `Content-Type` sesuai konten (seperti HTML/SVG). Karena CSP saat ini masih `Report-Only`, pendaftar PPDB maupun staf berhak rendah dapat mengeksekusi skrip di sesi Admin/Pengasuh saat berkas dibuka.
  - **Potensi Remote Code Execution (RCE):** File berekstensi `.php` dapat ditulis ke webroot `uploads/`. Meskipun `uploads/.htaccess` meredam eksekusi di Apache dengan `AllowOverride All`, pada deployment Nginx (`vagrant/nginx/app.conf`), PHP built-in server, atau Apache dengan `AllowOverride None`, berkas tersebut dapat dieksekusi langsung sebagai kode PHP.
- **Rekomendasi Perbaikan:**
  1. Perbaiki seluruh 7 controller pemanggil agar memeriksa `$res = SecurityHelper::validateUpload(...)` dengan pola konsisten (seperti yang sudah benar di `ModulAjarController.php:265-281` dan `SiteController.php:723-734`):
     ```php
     $res = SecurityHelper::validateUpload($file, $allowedExts, $allowedMimes, 5 * 1024 * 1024);
     if (empty($res['valid'])) {
         // tolak upload dan tampilkan $res['error']
     }
     $ext = $res['ext']; // gunakan ekstensi hasil validasi, bukan $file->extension mentah
     ```
  2. Pada semua endpoint `sendFile()`, izinkan `inline => true` **hanya** untuk MIME aman terverifikasi (`application/pdf`, `image/jpeg`, `image/png`, `image/webp`); selain itu paksa `inline => false` (`Content-Disposition: attachment`) dan tambahkan header `Content-Security-Policy: default-src 'none'; sandbox` serta `X-Content-Type-Options: nosniff`.
  3. Hapus duplikasi penyalinan berkas privat ke webroot publik pada `PengajuanProposalController.php:160`.

---

#### [CRIT-02] Pengambilalihan Akun Walisantri/Santri Tanpa Autentikasi melalui `frontend/site/signup` + Normalisasi NIS (CWE-287 / OWASP A07, A01)

- **Tingkat Keparahan:** **Critical**
- **Lokasi File & Baris Kode:**
  - `frontend/controllers/SiteController.php:38-44, 345-356` (`actionSignup` terbuka untuk guest `'?'` tanpa rate limit)
  - `frontend/models/SignupForm.php:22-60` (tidak mengatur `status = STATUS_INACTIVE`, menyimpan user sebelum kirim email)
  - `common/models/User.php:99, 243-248` (`status` default `STATUS_ACTIVE = 10`; `isWali()` menganggap `role = '2'` sebagai Walisantri)
  - `pesantren_baru_pgsql.sql:847-849` (default kolom `"role" = '2'`, `"status" = 10`)
  - `common/models/Santri.php:759-805` (`findByUser()` mencocokkan `username` terhadap `nis`/`nisn` dengan menghapus `.`, `-`, spasi, dan `_`)
  - `backend/controllers/WalisantriController.php:17-36, 45, 154, 197`
- **Deskripsi Masalah:**
  Rute pendaftaran publik bawaan template Yii2 (`frontend/web/index.php?r=site/signup`) masih aktif dan terbuka tanpa autentikasi maupun rate limiting. Akun yang dibuat melalui `SignupForm`:
  1. Otomatis mendapat `status = 10` (`STATUS_ACTIVE`) dan `role = '2'` (Walisantri), sehingga langsung dapat login ke backend tanpa verifikasi email.
  2. `Santri::findByUser()` tidak hanya memeriksa `santri.user_id`, melainkan juga mencocokkan `$user->username` ke kolom `santri.nis` (dan `nisn`) setelah menghapus tanda baca (`.`, `-`, spasi, `_`) dan mengubahnya menjadi huruf kecil. Akibatnya, sekalipun seorang santri sudah memiliki akun dengan username sesuai NIS-nya, pihak luar tetap dapat mendaftarkan varian tanda baca/huruf dari NIS tersebut untuk melewati constraint `unique` pada `user.username` dan tetap terpetakan ke data santri target.
- **Potensi Dampak:**
  Pihak eksternal tanpa autentikasi dapat mengambil alih akses portal Walisantri milik **santri mana pun** yang NIS/NISN-nya diketahui atau ditebak — memperoleh akses baca penuh atas biodata PII, presensi, nilai, riwayat tagihan/tunggakan, cetak surat izin pulang, serta hak ubah limit harian uang saku (`walisantri/set-limit-uang-saku`).
- **Rekomendasi Perbaikan:**
  1. Nonaktifkan atau hapus `actionSignup()` pada `frontend/controllers/SiteController.php` jika pembuatan akun santri/wali memang dikelola penuh oleh admin (PPDB/Admin Unit).
  2. Jika registrasi publik suatu saat dibutuhkan, paksa `$user->status = User::STATUS_INACTIVE`, berikan role khusus non-istimewa (mis. `'guest'`), dan terapkan `SecurityHelper::checkRateLimit()`.
  3. Ubah `Santri::findByUser()` agar **hanya** menautkan akun melalui relasi eksplisit `santri.user_id = $user->id` (dengan validasi `$user->isWali()`), dan hapus fallback pencocokan `username` berbasis penghapusan tanda baca terhadap `nis`/`nisn`.

---

### HIGH FINDINGS

---

#### [HIGH-01] Race Condition (TOCTOU) Pembayaran Ganda & Double-Credit Saldo Uang Saku di Kasir (CWE-362 / OWASP A04)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/TagihanController.php:1159-1225` (`actionBayarKasir()`)
  - `backend/controllers/PembayaranController.php:146-213` (`actionCreate()`)
- **Deskripsi Masalah:**
  Kedua endpoint pembayaran kasir membaca status tagihan (`$tagihan->status_tagihan`) dan menghitung sisa tagihan (`$tagihan->getSisaTagihan()`) **tanpa mengunci baris `tagihan` terlebih dahulu (`SELECT ... FOR UPDATE`)**. Penguncian pada baris `santri` baru dilakukan *setelah* record `pembayaran` berstatus `Success` di-insert ke database.
- **Potensi Dampak:**
  Pada permintaan bersamaan (misalnya double-click atau request paralel), dua transaksi dapat sama-sama melihat tagihan belum lunas dengan sisa yang identik, lalu keduanya menyisipkan log pembayaran `Success` dan mengkreditkan `santri.saldo_uang_saku` **dua kali lipat** untuk satu tagihan Top-Up, atau mencatat kelebihan bayar pada tagihan rutin.
- **Rekomendasi Perbaikan:**
  Mulai transaksi database di awal, kunci baris `tagihan` dengan `SELECT ... FROM tagihan WHERE id = :id FOR UPDATE` (urutkan ID secara menaik untuk pembayaran banyak tagihan sekaligus agar bebas deadlock), lalu hitung ulang sisa tagihan di dalam transaksi setelah lock diperoleh sebelum menyisipkan `pembayaran` dan menambah saldo.

---

#### [HIGH-02] Fail-Open Isolasi Multi-Tenant SaaS & Binding Sesi Auto-Login (CWE-284 / OWASP A01)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `common/components/tenant/TenantManager.php:204-223, 343-407`
  - `backend/components/TenantAccessGuard.php:145-147, 171-196`
  - `common/models/User.php:330-344`
  - `backend/config/main.php:33` (`enableAutoLogin => true`)
- **Deskripsi Masalah:**
  1. Ketika host yang diakses adalah domain platform utama (`cendekia.id`, `app.cendekia.id`), subdomain tidak terdaftar, atau IP langsung, `TenantManager::resolveTenant()` mengembalikan `null`, sementara koneksi DB tetap terhubung ke database default `sistem_pesantren`. Pada kondisi `!$activeTenant`, `TenantAccessGuard::beforeAction()` langsung meloloskan semua controller tenant (`return parent::beforeAction($action)`), `User::findIdentity()` melewati pengecekan `__auth_tenant_code`, dan seluruh fungsi entitlement (`hasFeature()`, `canAddStudent()`, `canAddUser()`, `canAddUnit()`) mengembalikan `true` (fail-open).
  2. Pada `TenantAccessGuard.php:192-195`, jika sesi baru terbangun melalui cookie Remember-Me (`_identity-backend`) sehingga `__auth_tenant_code` di sesi kosong, guard justru langsung menempelkan kode `$activeTenant` saat ini ke sesi alih-alih menolak sesi tak terikat.
- **Potensi Dampak:**
  Bypass penangguhan/terminasi tenant (`SUSPENDED`/`TERMINATED`), bypass pembatasan fitur & kuota paket SaaS, serta potensi kebocoran akses lintas tenant apabila cookie Remember-Me dipakai lintas host/tenant.
- **Rekomendasi Perbaikan:**
  1. Terapkan prinsip *fail-closed* di `TenantAccessGuard::beforeAction()`: jika `!$activeTenant` dan `$controllerId` bukan `['saas', 'saas-auth']` (atau `site/error`), lempar `NotFoundHttpException`/`ForbiddenHttpException`.
  2. Pisahkan database pusat SaaS dari database operasional tenant default, dan ikat token/cookie auto-login ke `tenant_code` (atau nonaktifkan `enableAutoLogin` untuk panel backend admin).

---

#### [HIGH-03] Cross-Unit Authorization Bypass Akibat Kesalahan Pemanggilan `User::resolvePesantrenUnitId()` (CWE-863 / OWASP A01)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - Definisi helper: `common/models/User.php:290-310` (`resolvePesantrenUnitId()` selalu mengembalikan ID unit Pesantren/Madin, default `3`)
  - `backend/controllers/SesiAbsensiController.php:158, 347, 421, 842, 1188, 1381, 2077, 2135`
  - `backend/controllers/PeriodeLiburController.php:81, 193, 232, 317, 706`
- **Deskripsi Masalah:**
  Pada 8 titik di `SesiAbsensiController` dan 5 titik di `PeriodeLiburController`, kode memanggil `$user->resolvePesantrenUnitId()` untuk mendapatkan ID unit milik Admin Unit yang sedang login (seharusnya memanggil `$user->getMappedUnitId()`). Karena `resolvePesantrenUnitId()` selalu mengembalikan `3`, setiap Admin Unit Formal (mis. `admin_1` MTs atau `admin_2` MA) diperlakukan oleh sistem sebagai Admin Unit 3 (Pesantren/Madin).
- **Potensi Dampak:**
  Admin Unit Formal dapat melihat, mengubah, menghapus, memulai kelas, memasukkan nilai, mengubah catatan wali/prestasi/kepribadian santri mukim lintas unit, serta mengelola sesi absensi makan/jamaah/pesantren dan periode libur milik unit Madin/Pondok.
- **Rekomendasi Perbaikan:**
  Ganti seluruh pemanggilan `$user->resolvePesantrenUnitId()` yang digunakan untuk mengambil unit user menjadi `$user->getMappedUnitId()`, lalu bandingkan `$userUnitId === User::resolvePesantrenUnitId()` hanya saat memeriksa apakah user tersebut merupakan Admin Pesantren/Madin (mengikuti pola benar di `PeriodeLiburSearch.php:56-60`).

---

#### [HIGH-04] Eskalasi Hak Akses Horizontal Guru Akibat Urutan Kondisi `if ($unitId > 0) ... elseif ($user->isGuru())` (CWE-639 / OWASP A01)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `common/models/User.php:470-472` (`getMappedUnitId()` mengembalikan `unit_id > 0` bagi guru yang memiliki `unit_id`)
  - `backend/controllers/NilaiController.php:130-140, 150-160`
  - `backend/models/NilaiSearch.php:42-46`
  - `backend/controllers/EvaluasiDiriController.php:164-176` (`actionUpdate` L124 juga menimpa `guru_id`)
  - `backend/models/EvaluasiDiriSearch.php:42-46`
  - `backend/controllers/PengampuController.php:213-225, 237-248`
  - `backend/controllers/PresensiController.php:171-183`
- **Deskripsi Masalah:**
  Pengecekan otorisasi pada seluruh controller dan search model di atas memeriksa `if ($unitId > 0)` **sebelum** `elseif ($user->isGuru())`. Untuk akun `guru` yang kolom `unit_id`-nya terisi, cabang pertama selalu tereksekusi sehingga pembatasan kepemilikan `guru_id` tidak pernah dijalankan.
- **Potensi Dampak:**
  Seorang guru dapat melihat, mengubah, atau menghapus **nilai mata pelajaran milik guru lain**, menimpa atau menghapus **evaluasi diri guru lain**, serta mengakses dan memodifikasi data presensi/sesi mengajar milik guru lain di dalam unit yang sama.
- **Rekomendasi Perbaikan:**
  Selalu evaluasi `if ($user->isGuru())` **terlebih dahulu** sebelum `elseif ($user->isUnitAdmin() && $unitId > 0)`, dan pastikan blok `else` bersifat *fail-closed* (`throw new ForbiddenHttpException` / `$query->where('0=1')`).

---

#### [HIGH-05] Hilangnya Validasi Kepemilikan Objek/Unit pada Endpoint Mutasi `PresensiController` & `SesiAbsensiController::actionInputNilai()` (CWE-639 / OWASP A01)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/PresensiController.php:94-109, 118-129, 171-184`
  - `backend/controllers/SesiAbsensiController.php:2092-2121`
- **Deskripsi Masalah:**
  1. `PresensiController::actionCreate()` dan `actionUpdate()` (dapat diakses oleh `guru`, `petugas_asrama`, dan `admin_unit`) menyimpan `sesi_id` dan `santri_id` dari POST tanpa memverifikasi apakah sesi dan santri tersebut berada dalam cakupan unit/kelas pengajar yang bersangkutan; `findModel()` juga tidak memiliki blok `else` yang *fail-closed*.
  2. Pada `SesiAbsensiController::actionInputNilai()`, loop pemrosesan `POST['Nilai']` menyisipkan/memperbarui nilai untuk setiap kunci `$santri_id` yang dikirim klien tanpa memverifikasi apakah `$santri_id` benar-benar anggota kelas `$daftarSantri` milik `$pengampu` tersebut.
- **Potensi Dampak:**
  Guru atau staf dapat memanipulasi catatan kehadiran santri pada sesi/unit lain, serta memasukkan atau menimpa nilai akademik milik santri dari kelas/unit lain.
- **Rekomendasi Perbaikan:**
  - Validasi kepemilikan/unit `SesiAbsensi` dan `Santri` sebelum `save()` di `PresensiController`, serta tambahkan `else { throw new ForbiddenHttpException(...); }` di `findModel()`.
  - Bangun allowlist `$allowedSantriIds` dari `$daftarSantri` di `actionInputNilai()` (seperti pola yang sudah ada di `EkstraController.php:226-235`) dan abaikan setiap `$santri_id` di luar daftar kelas tersebut.

---

#### [HIGH-06] Fail-Open Scope Unit & Transfer Santri Antar-Unit Tanpa Persetujuan Unit Tujuan di `KelanjutanPendidikan` (CWE-863 / OWASP A01)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `common/services/KelanjutanPendidikanService.php:57, 63-73, 213-216, 304-358, 419-422`
  - `backend/controllers/KelanjutanPendidikanController.php:71, 105-122, 349, 367-373`
- **Deskripsi Masalah:**
  1. `resolveUserUnitScope()` mengembalikan `null` apabila `$user->getMappedUnitId()` bernilai `<= 0` (misalnya akun `kepala` / `kepala_madrasah` / `kepala_unit` yang `unit_id`-nya kosong sehingga `getMappedUnitId()` mengembalikan `-1`). Nilai `null` di seluruh modul `KelanjutanPendidikan` diartikan sebagai akses global Super Admin (fail-open).
  2. Pada `prosesKelanjutan()`, flag `$butuhKonfirmasi = !empty($input['butuh_verifikasi'])` sepenuhnya dikendalikan oleh input klien. Apabila Admin Unit Asal mengirim POST tanpa `butuh_verifikasi`, `finalizeInternalTransfer()` langsung memindahkan santri ke unit dan kelas tujuan (`santri.unit_id`, `santri.kelas_id`, `kelas_santri`) serta membuat record PPDB berstatus `'Diterima'` tanpa persetujuan Admin Unit Tujuan.
- **Potensi Dampak:**
  Akun kepala unit tanpa `unit_id` mendapat akses penuh lintas seluruh unit, dan Admin Unit Asal dapat memindahkan santri secara sepihak ke kelas aktif unit lain tanpa verifikasi unit penerima.
- **Rekomendasi Perbaikan:**
  1. Jadikan `resolveUserUnitScope()` *fail-closed*: lempar `ForbiddenHttpException` bila pengguna non-SuperAdmin menghasilkan scope `null` atau `<= 0`.
  2. Untuk aktor non-SuperAdmin (`$actorUnitScope !== null`), selalu paksa `$butuhKonfirmasi = true` ketika `$unitTujuanId !== $actorUnitScope` agar perpindahan antar-unit wajib dikonfirmasi oleh unit tujuan atau Super Admin.

---

#### [HIGH-07] Cross-Unit IDOR & Eskalasi Hak Akses `kepala_unit` di `PendaftaranPpdbController` (CWE-639 / OWASP A01)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/PendaftaranPpdbController.php:35, 79, 200-262, 264-335, 487, 546-553`
  - `common/models/User.php:240` (`isKepala()` mencakup `'kepala_unit'`)
- **Deskripsi Masalah:**
  1. `PendaftaranPpdbController` memasukkan `$user->isKepala()` ke dalam `$isSuperAdmin`, sehingga akun `kepala_unit` memperoleh akses global untuk melihat, mengedit, menghapus, menerima (`actionTerima`), mengunduh berkas, dan mengekspor CSV pendaftar PPDB seluruh unit.
  2. `actionCreate()` dan `actionUpdate()` tidak mengunci atribut `pilihan_unit_id` milik Admin Unit setelah `$model->load(Yii::$app->request->post())`.
- **Potensi Dampak:**
  Admin unit atau `kepala_unit` dapat membaca berkas pribadi (KK, Akta, Rapor) pendaftar unit lain, memasukkan pendaftar ke unit lain, atau memindahkan pendaftar antar unit tanpa otorisasi.
- **Rekomendasi Perbaikan:**
  Batasi akses global hanya untuk `$user->isSuperAdmin() || $user->isPengasuh()`, terapkan isolasi unit *fail-closed* bagi `kepala_unit`, dan paksa `$model->pilihan_unit_id = $idUnit` setelah `load()` pada `actionCreate()` dan `actionUpdate()`.

---

#### [HIGH-08] Stored JavaScript Injection / Stored XSS di Dashboard Admin PPDB dari Form Publik (CWE-79 / OWASP A03)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/PendaftaranPpdbController.php:187-191`
  - `backend/views/pendaftaran-ppdb/index.php:953-956` (serta baris `793`)
- **Deskripsi Masalah:**
  Data demografi dari formulir PPDB publik tanpa autentikasi (`asal_sekolah`, `kecamatan`, `kota_kabupaten`, `provinsi`) diserialisasi menggunakan `json_encode(...)` standar (tanpa flag `JSON_HEX_APOS | JSON_HEX_TAG`) lalu disisipkan langsung ke dalam literal string bertanda petik tunggal di dalam blok `<script>`:
  ```js
  createDonut('chartSekolah', '<?= $topSekolah ?>', paletSekolah);
  ```
  Karena `json_encode()` tidak meng-escape karakter tanda petik tunggal (`'`) maupun `</script>`, input publik yang mengandung tanda petik tunggal dapat memecah string JS.
- **Potensi Dampak:**
  **Unauthenticated-to-Admin Stored XSS:** Pengunjung publik yang mengisi formulir PPDB dapat mengeksekusi JavaScript arbitrer di browser Super Admin / Admin Unit saat membuka halaman Dashboard PPDB, yang berisiko pencurian sesi atau eksekusi aksi administratif atas nama admin.
- **Rekomendasi Perbaikan:**
  Gunakan `\yii\helpers\Json::htmlEncode(...)` dan kirimkan langsung sebagai objek/literal JS (tanpa dibungkus tanda petik tunggal) atau simpan di atribut `data-*` yang telah di-encode dengan `Html::encode()` lalu parse di JS.

---

#### [HIGH-09] Reflected XSS dalam Konteks `<script>` pada Terminal Scanner Absensi Standby (CWE-79 / OWASP A03)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/SesiAbsensiController.php:866` (`actionScanStandby($lokasi = 'Terminal Utama')`)
  - `backend/views/sesi-absensi/scan-standby.php:105`
- **Deskripsi Masalah:**
  Parameter query `$lokasi` dari URL langsung disisipkan tanpa encoding JavaScript ke dalam literal string bertanda petik tunggal:
  ```js
  const lokasiTerminal = '<?= $lokasi ?>';
  ```
- **Potensi Dampak:**
  Eksekusi JavaScript arbitrer (Reflected XSS) di sesi staf/admin terautentikasi yang membuka tautan scanner yang telah dimodifikasi.
- **Rekomendasi Perbaikan:**
  Ubah baris 105 menjadi `const lokasiTerminal = <?= \yii\helpers\Json::htmlEncode($lokasi) ?>;` dan validasi `$lokasi` terhadap daftar lokasi resmi atau allowlist karakter ketat di controller.

---

#### [HIGH-10] Stored XSS pada 7 Halaman Publik Frontend (Hero CMS) & Kolom `'format' => 'raw'` di View Backend (CWE-79 / OWASP A03)

- **Tingkat Keparahan:** **High**
- **Lokasi File & Baris Kode:**
  - **Frontend publik (7 halaman hero CMS tanpa `HtmlPurifier`, kontras dengan `index.php:544` & `ppdb.php:97`):**
    - `frontend/views/site/biaya.php:65`
    - `frontend/views/site/contact.php:50`
    - `frontend/views/site/galeri.php:398`
    - `frontend/views/site/pendidikan.php:52`
    - `frontend/views/site/pesantren.php:52`
    - `frontend/views/site/profil.php:52`
    - `frontend/views/site/semua-berita.php:170`
    - `frontend/views/site/tenant-landing.php:83`
    - Penyimpanan mentah: `backend/controllers/PengaturanFrontendController.php:262`
  - **Backend views (output data DB/user langsung ke HTML tanpa `Html::encode()`):**
    - `backend/views/tagihan/index.php:272-279` (`nama_lengkap`, `nis`)
    - `backend/views/pembayaran/index.php:232-266` (`order_id`, `nama_lengkap`, `jenis_tagihan`, `metode_pembayaran`)
    - `backend/views/site/dashboard-bendahara.php:360, 437-438` (`nama`, `nama_lengkap`, `jenis_tagihan`)
    - `backend/views/santri/index.php:179-184, 254-259` (`prestasi`, `nama_unit`)
    - `backend/views/santri/view.php:296-297, 339-340, 374-385` (`no_telepon_wali`, `ibu_no_telepon`, `nama_unit`, `nama_kelas`)
    - `backend/views/pengeluaran/index.php:80-103` & `backend/views/penggajian/index.php:98-119`
    - `backend/views/kelas/view.php:48-78`, `mata-pelajaran/index.php:218-223`, `mata-pelajaran/view.php:43-47, 71-75`, `guru/view.php:72-84`, `user/view.php:75-80`, `modul-ajar/view.php:39`, `site/index.php:871`
    - `backend/views/absensi/check-in.php:59` (`$guru->foto` tanpa encoding)
    - `backend/views/santri/cetak-rapor.php:66, 122, 155`, `rapor/cetak-rapor-madin.php:482, 518, 554`, `rapor/cetak-masal.php:202`
    - `backend/views/sesi-absensi/index.php:337-346`, `sesi-absensi/view.php:112-123`, `jadwal-rutin/view.php:33-43`, `presensi/index.php:56-66`
    - `backend/views/mata-pelajaran/_form.php:82`, `sesi-absensi/_form.php:215`, `tahun-akademik/_form.php:42`, `guru/_form.php:100`
- **Deskripsi Masalah:**
  Nilai string yang berasal dari database (termasuk kolom seperti `nama_lengkap`, `prestasi`, dan `no_telepon_wali` yang dapat berasal dari form PPDB publik, maupun field CMS dari akun `editor_web`) dicetak langsung ke HTML tanpa `Html::encode()` atau `HtmlPurifier::process()`.
- **Potensi Dampak:**
  Stored XSS yang dapat memengaruhi pengunjung website publik maupun akun admin/bendahara/pengasuh di panel backend.
- **Rekomendasi Perbaikan:**
  - Bungkus seluruh 7 judul hero frontend dengan `HtmlPurifier::process(..., ['HTML.Allowed' => 'span[class],br,strong,em'])` dan lakukan sanitasi saat penyimpanan di `PengaturanFrontendController.php:262`.
  - Terapkan `Html::encode()` pada setiap nilai model di dalam closure `'format' => 'raw'` dan tag `<?= ... ?>` di seluruh view backend terdampak.

---

### MEDIUM FINDINGS

---

#### [MED-01] Mass Assignment Atribut Sensitif pada Model ActiveRecord (CWE-915 / OWASP A04, A01)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `common/models/Guru.php:108, 116, 119` + `backend/controllers/GuruController.php:88, 135, 153` (`user_id`, `foto`, `status_aktif` dapat diisi lewat POST default)
  - `common/models/Tagihan.php:686, 691-693` + `backend/controllers/TagihanController.php:275, 308` (`status_tagihan` dapat langsung diset `'Lunas'` lewat form create/update)
  - `common/models/PendaftaranPpdb.php:74-75` + `backend/controllers/PendaftaranPpdbController.php:276, 327-328` (`santri_id` dapat diubah pada update backend dan langsung memicu `masukkanKeDatabaseSantri()`)
  - `common/models/User.php:99` (`['status', 'default', 'value' => self::STATUS_ACTIVE]` tanpa pembatasan `'on'` scenario)
  - `common/models/saas/SaasTenant.php:58, 65-66`, `SaasDomain.php:792, 796`, `SaasAdmin.php:765, 769`
- **Deskripsi Masalah:**
  Atribut internal/sensitif masih berstatus *safe* pada skenario default saat controller memanggil `$model->load(Yii::$app->request->post())`.
- **Potensi Dampak:**
  - Admin unit dapat menautkan profil `Guru` ke `user_id` sembarang atau menimpa nama file `Guru[foto]` (memicu penghapusan foto guru lain saat upload berikutnya via `safeUnlink()`).
  - Staf dengan akses edit tagihan dapat melunaskan tagihan secara sepihak (`status_tagihan=Lunas`) tanpa jejak transaksi di tabel `pembayaran`.
  - Pengubahan `santri_id` pada update PPDB dapat menimpa berkas milik santri lain lintas unit.
- **Rekomendasi Perbaikan:**
  Gunakan Yii2 `scenarios()` eksplisit untuk memisahkan atribut yang boleh diisi formulir vs atribut yang dikelola sistem (keluarkan `user_id` & `foto` dari default `Guru`, keluarkan `status_tagihan` dari form `Tagihan`, kunci `santri_id` & `token_daftar_ulang` pada `PendaftaranPpdbController::actionUpdate()`, dan batasi rule `default` pada `User::$status` ke skenario admin).

---

#### [MED-02] PIN Transaksi Default Plaintext (`'123456'`), Fallback Plaintext, Kode Validasi MD5 Lemah & Kebocoran PII ke QR Pihak Ketiga (CWE-256 / CWE-327 / OWASP A02)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/SantriController.php:185` (`$model->pin_transaksi = '123456';`)
  - `common/models/Santri.php:595-599`, `backend/controllers/BankMiniController.php:73-75`, `backend/controllers/RiwayatUangSakuController.php:32-34` (fallback perbandingan plaintext jika bukan hash bcrypt)
  - `backend/views/walisantri/cetak-izin-pulang.php:24-26` (`substr(md5($santri->id . $santri->nis . 'SIAKAD_DARUL_HIKMAH'), 0, 7)` + pengiriman PII ke `api.qrserver.com`)
  - `common/components/ai/AiApprovalService.php:41-52` (hash integritas payload memakai SHA-256 tanpa secret key HMAC)
- **Deskripsi Masalah:**
  Setiap santri baru otomatis diberi PIN transaksi `'123456'` dalam bentuk teks biasa di database. Sementara itu, kode validasi surat izin pulang menggunakan potongan 7 karakter MD5 dengan salt statis di source code dan tidak mengikat tanggal maupun status lunas, serta mengirimkan nama, NIS, dan status keuangan santri ke domain pihak ketiga (`api.qrserver.com`).
- **Potensi Dampak:**
  Penyalahgunaan saldo uang saku santri baru menggunakan PIN default `'123456'`; paparan PIN jika database bocor; pemalsuan kode validasi surat izin pulang; serta kebocoran PII santri ke server QR eksternal.
- **Rekomendasi Perbaikan:**
  1. Generate PIN acak atau wajibkan aktivasi PIN melalui `Santri::setPin()` (bcrypt), migrasi seluruh PIN plaintext eksisting ke bcrypt, lalu hapus fallback plaintext.
  2. Ganti kode validasi surat izin dengan `hash_hmac('sha256', ..., $secretKey)` yang mengikat `(santri_id, nis, tanggal, status)` dan generate QR secara lokal (library PHP/JS lokal).
  3. Ubah `AiApprovalService::computeHash()` menggunakan `hash_hmac('sha256', $canonical, $serverSecret)`.

---

#### [MED-03] Perubahan Password Profil Tanpa Verifikasi Password Saat Ini (CWE-620 / OWASP A07)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/SiteController.php:698-715`
  - `backend/views/site/profile.php:101-105`
- **Deskripsi Masalah:**
  Validasi `current_password` hanya dijalankan apabila kunci `'current_password'` ada di `$_POST` (`if (array_key_exists('current_password', $post))`), dan tampilan `profile.php` sendiri tidak menyediakan kolom input `current_password`.
- **Potensi Dampak:**
  Jika sesi pengguna terbajak atau perangkat ditinggalkan dalam kondisi login, penyerang dapat langsung mengganti password akun secara permanen tanpa mengetahui password lama.
- **Rekomendasi Perbaikan:**
  Wajibkan pengecekan `current_password` secara mutlak setiap kali `$newPassword !== ''` (hapus `array_key_exists`) dan tambahkan field `current_password` di `backend/views/site/profile.php`.

---

#### [MED-04] Bypass Batas Penarikan Dana Akibat Ketidaksesuaian Jendela Tanggal di `LaporanKeuanganController::actionTarikDana()` (CWE-840 / OWASP A04)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/LaporanKeuanganController.php:256-257, 284-286, 301-303, 322-342`
- **Deskripsi Masalah:**
  Batas maksimal penarikan (`$masukBank - $keluar`) dihitung berdasarkan rentang tanggal filter POST (`start_date_filter` – `end_date_filter`), namun record penarikan di `distribusi_dana` selalu dicatat dengan `tanggal => date('Y-m-d')`.
- **Potensi Dampak:**
  Apabila periode historis (yang tidak mencakup hari ini) dipilih saat penarikan, penarikan yang baru dicatat hari ini tidak mengurangi `$keluar` pada rentang periode tersebut sehingga memungkinkan penarikan berulang melampaui saldo bank aktual.
- **Rekomendasi Perbaikan:**
  Hitung batas penarikan secara kumulatif sepanjang waktu (`total penerimaan bank historis - total distribusi_dana historis`), atau wajibkan validasi format tanggal `YYYY-MM-DD` yang mencakup tanggal pencatatan transaksi.

---

#### [MED-05] Mutasi Transaksi Midtrans via Metode `GET` Tanpa Proteksi CSRF (CWE-352 / OWASP A01, A04)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/TagihanController.php:50-61, 378-509, 514-640, 646-774` (`actionBayar`, `actionCheckout`, `actionCekStatus`)
- **Deskripsi Masalah:**
  Ketiga action tersebut tidak terdaftar di `VerbFilter` sebagai `POST`, menerima input lewat `GET`, dan melakukan mutasi database serta memanggil API eksternal Midtrans (`\Midtrans\Transaction::cancel()`, pembuatan transaksi baru, serta sinkronisasi status pembayaran & saldo).
- **Potensi Dampak:**
  Karena proteksi CSRF Yii2 tidak memvalidasi permintaan `GET`, tautan berbahaya maupun prefetch browser dapat membatalkan pesanan pembayaran aktif atau memicu transaksi/panggilan gateway Midtrans secara tidak sah.
- **Rekomendasi Perbaikan:**
  Tambahkan `'bayar' => ['POST']`, `'checkout' => ['POST']`, dan `'cek-status' => ['POST']` pada `VerbFilter`, hapus pengambilan parameter mutasi dari `GET`, dan ubah tombol terkait di view menjadi form/link `data-method="post"`.

---

#### [MED-06] Isolasi Unit Rusak & Filter `LIKE` Case-Sensitive PostgreSQL di `PembayaranSearch` / `pembayaran/index` (CWE-863 / OWASP A01)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `common/models/PembayaranSearch.php:43-76`
  - `backend/controllers/PembayaranController.php:90-99, 433-443`
  - `backend/views/pembayaran/index.php:20-79`
- **Deskripsi Masalah:**
  1. `PembayaranSearch::search()` tidak memiliki isolasi unit sama sekali; penyaringan justru diletakkan di view `pembayaran/index.php` menggunakan operator PostgreSQL case-sensitive `not like` terhadap kata kapital (`'TOP'`, `'SAKU'`, `'PONDOK'`), padahal tagihan top-up dibuat dengan format huruf campuran (`'Top-Up Uang Saku'`).
  2. Pengecekan role di view melewatkan `'superadmin'`, `'bendahara'`, `'admin_madin'`, dan `'bendahara_madin'`.
  3. `PembayaranController::findModel()` meloloskan akses jika relasi `$model->tagihan` bernilai `null`.
- **Potensi Dampak:**
  Riwayat pembayaran Top-Up Uang Saku (ranah Pondok/E-Money) bocor ke tampilan Admin/Bendahara Unit Formal, sementara beberapa role sah mengalami ketidakkonsistenan cakupan data.
- **Rekomendasi Perbaikan:**
  Pindahkan seluruh isolasi unit & role ke `PembayaranSearch::search()` memakai helper `User` (`isSuperAdmin()`, `isBendaharaPusat()`, `getMappedUnitId()`) dan operator case-insensitive `ilike`/`not ilike` (seperti `TagihanSearch.php:55-91`), serta buat `findModel()` *fail-closed* saat `$model->tagihan === null`.

---

#### [MED-07] IDOR Pengumuman Internal & Modifikasi Pengumuman Global oleh Admin Unit (CWE-639 / OWASP A01)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/PengumumanController.php:24-28, 200-205, 261, 314, 334-340`
- **Deskripsi Masalah:**
  1. `actionView($id)` terbuka bagi semua user login (`@`) tanpa memeriksa `target_role` maupun `unit_id` pengumuman (berbeda dengan `actionPortal()` yang memfilternya dengan benar).
  2. `actionUpdate()` dan `actionDelete()` mengizinkan pengeditan/penghapusan ketika `$model->unit_id === null` (pengumuman global milik Super Admin / Pengasuh).
- **Potensi Dampak:**
  Walisantri dapat membaca pengumuman khusus Guru/unit lain melalui enumerasi ID, dan Admin Unit dapat mengubah atau menghapus pengumuman global yayasan.
- **Rekomendasi Perbaikan:**
  Terapkan verifikasi `target_role` dan `unit_id` di `actionView()`, serta blokir Admin Unit dari mengubah/menghapus pengumuman dengan `$model->unit_id === null` (mengikuti pola `AgendaController.php:290-297`).

---

#### [MED-08] Celah Scope Unit & Permukaan Indirect Prompt Injection pada Asisten AI (CWE-863 / OWASP A01, LLM01)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `common/components/ai/AiToolRegistry.php:670-721, 1296, 1779, 1834-1872`
  - `common/components/ai/AiApprovalService.php:444-493, 889-907`
  - `common/components/GeminiService.php:538, 694-696`
- **Deskripsi Masalah:**
  *(Arsitektur inti AI sudah aman dengan Two-Phase Commit, larangan DELETE/keuangan, dan allowlist tabel.)* Namun masih terdapat 3 celah spesifik:
  1. `toolCheckScheduleConflict()` tidak memvalidasi scope unit pada `guru_id` dan melewatkan filter `p.unit_id` saat `guru_id` dikirim, sehingga jadwal mengajar lintas unit dapat terbaca oleh Admin Unit.
  2. `create_operational_data` untuk entitas `kamar` tidak membatasi hanya untuk Super Admin / Admin Madin & fitur `asrama`; `update_schedule` dan pembuatan `kelas` juga belum mengecek apakah `guru_id` termasuk dalam unit admin pemohon.
  3. `GeminiService.php:538` menyisipkan `$ctx['username']` tanpa `sanitizePromptValue()`, dan hasil query DB di `functionResponse` (`:694-696`) belum dibatasi/dibersihkan terhadap instruksi tak tepercaya (*indirect prompt injection*).
- **Potensi Dampak:**
  Kebocoran jadwal lintas unit, pengajuan pembuatan kamar asrama oleh unit formal, serta potensi manipulasi respons AI oleh data teks bebas dari database (seperti nama/catatan dari formulir publik PPDB).
- **Rekomendasi Perbaikan:**
  Terapkan filter `unit_id` secara mutlak di `toolCheckScheduleConflict()` & `detectPengampuConflicts()`, batasi entitas `kamar` ke Super Admin/Pengasuh/Admin Madin dengan cek `hasFeature('asrama')`, verifikasi scope `guru_id`, serta sanitasi/batasi data teks bebas sebelum dikirim ke `GeminiService`.

---

#### [MED-09] Bypass Kuota Paket SaaS untuk Penambahan User & Santri (CWE-840 / OWASP A04)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/UserController.php:67-107, 184-239` (`actionCreate`, `actionGenerateSantri`)
  - `backend/controllers/KantinController.php:163-209` (`actionCreate` saat membuat user kasir)
  - `common/components/ai/AiApprovalService.php:787-831` (`execCreateOperationalData` kasus `'santri'`)
- **Deskripsi Masalah:**
  Endpoint-endpoint pembuatan akun user dan santri di atas tidak memanggil `Yii::$app->tenantManager->canAddUser()` maupun `canAddStudent()` (berbeda dengan `SantriController.php:157` dan `UnitPendidikanController.php:84`).
- **Potensi Dampak:**
  Tenant pada paket SaaS berbatas kuota dapat melampaui batas maksimum akun user maupun batas santri aktif melalui generator akun santri, pembuatan kantin, atau fitur penambahan santri via Asisten AI.
- **Rekomendasi Perbaikan:**
  Tambahkan pengecekan `canAddUser()` (termasuk batas kapasitas sisa di `actionGenerateSantri`) dan `canAddStudent()` (di `AiToolRegistry` dan `AiApprovalService`).

---

#### [MED-10] Berkas Privat di Webroot Publik, Blocklist `.htaccess` Tidak Lengkap, serta Risiko Deployment Nginx & Artefak Sensitif Root (CWE-552 / OWASP A05)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/ModulAjarController.php:261, 360` (menyimpan modul ajar termasuk draft ke `@backend/web/uploads/modul-ajar/`)
  - `backend/controllers/PengajuanProposalController.php:155-160` (menyalin proposal privat ke `@backend/web/uploads/proposal/`)
  - `backend/web/uploads/.htaccess:15` (belum mencakup `modul-ajar` & direktori legacy `santri-sakit`)
  - `vagrant/nginx/app.conf:27-33, 66-72` (Nginx mengabaikan `.htaccess`, tidak memblokir eksekusi `.php` di `/uploads/`, dan tidak memblokir akses langsung folder berkas privat)
  - Direktori root proyek: memuat `backups/` (7 dump SQL/binary ~10 MB), `pesantren_baru.sql`, `pesantren_baru_pgsql.sql`, `data_santri.xlsx`, `file mentah data/`, `120` file di `scratch/`, serta skrip root `scratch_*.php`/`test_*.php`/`requirements.php`
- **Deskripsi Masalah:**
  Keamanan berkas privat dan artefak root saat ini bergantung sepenuhnya pada Apache `.htaccess`. Jika aplikasi dideploy menggunakan Nginx (seperti template `vagrant/nginx/app.conf`) atau Apache dengan `AllowOverride None`, seluruh berkas sensitif di webroot dan direktori root berisiko dapat diunduh atau dieksekusi langsung.
- **Rekomendasi Perbaikan:**
  1. Pindahkan penyimpanan `ModulAjar` ke `@privateStorage` dan hapus penyalinan ke webroot di `PengajuanProposalController`.
  2. Tambahkan `modul-ajar|santri-sakit` ke `backend/web/uploads/.htaccess` dan tambahkan blok `location ~* ^/uploads/.*\.php$ { deny all; }` serta blokir folder privat pada konfigurasi Nginx produksi.
  3. Di lingkungan produksi, arahkan `DocumentRoot` khusus ke `backend/web` dan `frontend/web` saja, serta keluarkan `backups/`, `scratch/`, `file mentah data/`, `*.sql`, `*.xlsx`, dan `requirements.php` dari direktori aplikasi produksi.

---

#### [MED-11] Kebocoran Data Lintas Unit & Kurangnya Redaksi PII/Keuangan/Medis pada `SantriController::actionCariBarcode()` (CWE-200 / OWASP A01)

- **Tingkat Keparahan:** **Medium**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/SantriController.php:76-98, 913-958, 1280-1488`
- **Deskripsi Masalah:**
  1. `actionCariBarcode()` hanya memfilter `unit_id` untuk `isUnitAdmin()`, sehingga `guru` dapat mencari santri dari unit lain menggunakan NIS/NISN/barcode.
  2. Role `petugas_asrama` / `piket_asrama` diizinkan mengakses endpoint ini, tetapi tidak dimasukkan ke dalam daftar `$isRedactedRole` (baris 957).
- **Potensi Dampak:**
  `petugas_asrama` memperoleh data mentah tanpa redaksi berupa NIK, Nomor KK, saldo & histori keuangan, tunggakan SPP, serta data medis/haid santri; sementara `guru` dapat mengakses alamat dan nomor kontak wali santri lintas unit.
- **Rekomendasi Perbaikan:**
  Terapkan validasi `canGuruAccessSantri()` untuk role `guru`, dan masukkan `$user->isPetugasAsrama()` ke dalam `$isRedactedRole` agar hanya field operasional asrama yang dikembalikan.

---

### LOW FINDINGS

---

#### [LOW-01] CSP Masih Mode `Report-Only` dengan `'unsafe-inline'`/`'unsafe-eval'` & Kepercayaan Tanpa Batas pada Header `X-Forwarded-Proto` (CWE-693 / OWASP A05)

- **Tingkat Keparahan:** **Low**
- **Lokasi File & Baris Kode:**
  - `common/config/web-security.php:7-9, 34-45`
- **Deskripsi Masalah:**
  1. Header CSP dikirim sebagai `Content-Security-Policy-Report-Only` (tidak memblokir XSS) dan mengizinkan `'unsafe-inline' 'unsafe-eval'` pada `script-src`.
  2. Deteksi HTTPS untuk flag `secure` pada cookie dan header HSTS langsung mempercayai header klien `HTTP_X_FORWARDED_PROTO` tanpa memvalidasi apakah request berasal dari reverse proxy terpercaya (`Request::$trustedHosts`).
- **Potensi Dampak:**
  Perlindungan lapis kedua terhadap XSS belum aktif, dan spoofing header proxy dapat memengaruhi penentuan flag `secure`/HSTS.
- **Rekomendasi Perbaikan:**
  Migrasikan inline script ke file eksternal atau gunakan CSP `nonce`, aktifkan `Content-Security-Policy` (enforcing), serta konfigurasikan `Request::$trustedHosts` sebelum mempercayai `X-Forwarded-Proto`.

---

#### [LOW-02] Pemuatan Library JavaScript CDN Eksternal Tanpa Subresource Integrity (SRI) & Versi Mengambang (CWE-829 / OWASP A08)

- **Tingkat Keparahan:** **Low**
- **Lokasi File & Baris Kode:**
  - `backend/views/layouts/main.php:33` (`sweetalert2@11` — versi major mengambang)
  - `backend/views/layouts/saas-platform.php:40` (`sweetalert2@11`)
  - `backend/views/sesi-absensi/scan-standby.php:15` (`https://unpkg.com/html5-qrcode` — tanpa pin versi)
  - `backend/views/sesi-absensi/scan.php:10`, `backend/views/ai-assistant/index.php:39-42`, `backend/views/santri/_form.php:18`, `frontend/views/site/ppdb.php:14`, dll.
- **Deskripsi Masalah:**
  Seluruh skrip eksternal dari `cdn.jsdelivr.net`, `cdnjs.cloudflare.com`, dan `unpkg.com` dimuat tanpa atribut `integrity="sha384-..."` dan `crossorigin="anonymous"`, serta sebagian tidak mengunci versi patch eksak.
- **Potensi Dampak:**
  Risiko serangan *supply-chain* apabila CDN eksternal atau paket upstream (khususnya tag mengambang `unpkg.com/html5-qrcode`) dikompromikan.
- **Rekomendasi Perbaikan:**
  Kunci seluruh versi paket ke versi eksak (atau host lokal di `@web/js/vendor/`) dan sertakan hash `integrity` SRI serta `crossorigin="anonymous"`.

---

#### [LOW-03] Account Enumeration & Ketiadaan Rate Limiting pada Fitur Reset Password (CWE-204 / CWE-307 / OWASP A07)

- **Tingkat Keparahan:** **Low**
- **Lokasi File & Baris Kode:**
  - `frontend/models/PasswordResetRequestForm.php:26-30`
  - `frontend/controllers/SiteController.php:363-379`
- **Deskripsi Masalah:**
  Validasi `exist` mengembalikan pesan eksplisit `'There is no user with this email address.'`, dan `actionRequestPasswordReset()` tidak menerapkan rate limiting.
- **Potensi Dampak:**
  Penyerang dapat mengenumerasi alamat email aktif yang terdaftar dan melakukan spam email reset password.
- **Rekomendasi Perbaikan:**
  Kembalikan pesan sukses generik yang identik baik email terdaftar maupun tidak, dan terapkan `SecurityHelper::checkRateLimit()` berbasis IP dan email.

---

#### [LOW-04] Kebocoran Agregat Lintas Unit di Dashboard, Gap Filter Role di Chat, Interpolasi JS Minor & Sufiks MD5 Token PPDB (CWE-200 / CWE-79 / CWE-327)

- **Tingkat Keparahan:** **Low**
- **Lokasi File & Baris Kode:**
  - `backend/controllers/SiteController.php:160-167, 194, 214-218, 229-233, 286-295, 438-448` (beberapa statistik agregat di dashboard utama belum difilter `unit_id` bagi Admin Unit)
  - `backend/controllers/ChatController.php:124, 196, 245, 288-306` (pengecualian role wali melewatkan nilai legacy `''` dan `'2'`; `actionSendMessage` tidak memvalidasi apakah `receiver_id` staf aktif; `is_read` dimutasi pada `GET`)
  - `backend/views/ai-assistant/index.php:1171` (`const userAvatar = '<?= $avatarUrl ?>'`), `backend/views/tagihan/bayar.php:87` & `checkout.php:97` (`'<?= $snapToken ?>'`), `backend/views/santri/scan.php:1389` (`pg.tahun` belum memakai `escapeHtml()`)
  - `common/models/PendaftaranPpdb.php:176` (sufiks `substr(md5(...), 0, 8)` pada token daftar ulang; prefix `random_bytes(16)` sudah kuat, tetapi sufiks MD5 tidak diperlukan)
- **Potensi Dampak:**
  Admin unit melihat beberapa angka agregat global pesantren; potensi pengiriman pesan chat ke ID tidak valid; risiko minor injeksi JS jika nilai variabel mengandung tanda petik.
- **Rekomendasi Perbaikan:**
  Lengkapi filter unit di `SiteController::actionIndex()`, gunakan `User::isWali()` dan validasi penerima aktif di `ChatController` (serta pindahkan mark-as-read ke `POST`), pakai `Json::htmlEncode()` & `escapeHtml()` di view terkait, dan ganti token PPDB menjadi `bin2hex(random_bytes(24))`.

---

#### [LOW-05] Skrip Utilitas & Konfigurasi Lama/EOL serta Entrypoint Test Masih Ada di Workspace (CWE-1104 / OWASP A05, A06)

- **Tingkat Keparahan:** **Low**
- **Lokasi File & Baris Kode:**
  - `import_database.py:95-104` (mencoba menulis password DB plaintext ke `common/config/main-local.php`)
  - `backup_database.py:28-57, 83` (membaca kredensial dari `main-local.php` alih-alih `.env` dan menyimpan dump SQL plaintext di dalam webroot `backups/`)
  - `docker-compose.yml:26` (`mysql:5.7` — sudah End-of-Life sejak Oktober 2023)
  - `vagrant/nginx/app.conf:31, 70` (`php7.4-fpm.sock` — PHP 7.4 sudah End-of-Life sejak November 2022)
  - `backend/web/index-test.php:8-9`, `frontend/web/index-test.php:8-9` (`YII_DEBUG = true`)
  - `common/config/codeception-local.php:12` (static test `cookieValidationKey`)
- **Potensi Dampak:**
  Risiko konfigurasi tidak aman atau penggunaan runtime tanpa patch keamanan jika template Docker/Vagrant/skrip utilitas dipakai langsung saat deployment produksi.
- **Rekomendasi Perbaikan:**
  Perbarui skrip backup/import agar membaca `.env` dan menyimpan backup di luar webroot; hapus `index-test.php` & `codeception-local.php` dari artefak rilis produksi; perbarui definisi container/Nginx ke versi aktif yang didukung (PostgreSQL 16/18 & PHP 8.2/8.3).

---

### INFORMATIONAL NOTES

---

#### [INFO-01] Area & Kontrol Keamanan yang Terverifikasi Baik (Clean Controls)

Berdasarkan penelusuran kode menyeluruh, area berikut telah menerapkan praktik keamanan yang baik:
- **SQL Injection:** Seluruh query pada controller dan `*Search` model yang diaudit menggunakan *prepared statements* / parameter binding Yii2 (`:param`), casting integer eksplisit, atau allowlist ketat. Tidak ditemukan celah SQL Injection yang dapat dieksploitasi.
- **Command Injection & Deserialization:** Tidak ditemukan penggunaan `exec`, `shell_exec`, `system`, `passthru`, `eval`, atau `unserialize` pada controller web. `TenantProvisioner.php:317-337` menggunakan `proc_open()` dengan argumen berbentuk array (tanpa shell interpolation) serta validasi nama DB dengan regex ketat `/^cendekia_t_[a-z0-9_]{3,50}$/`.
- **SSRF:** `WilayahController` & `WilayahHelper` memvalidasi input numerik ketat, membatasi panjang, menerapkan rate limit, mematikan redirect (`CURLOPT_FOLLOWLOCATION => false`), dan mengaktifkan verifikasi TLS.
- **Path Traversal:** Endpoint baca/hapus file secara konsisten menggunakan `SecurityHelper::resolveSafeExistingFile()`, `resolveDocumentFile()`, dan `safeUnlink()` (`basename()` + verifikasi prefix `realpath()`).
- **Midtrans Webhook & E-Money Core:** `WebhookController.php` & `MidtransSubscriptionAdapter.php` memverifikasi signature SHA-512 secara timing-safe (`hash_equals`), mencocokkan `gross_amount`, memeriksa `fraud_status === 'accept'`, dan menggunakan transaksi + `FOR UPDATE`. `BankMiniController` dan `RiwayatUangSakuController` menerapkan rate-limit PIN (5 percobaan / 5 menit) serta penguncian saldo atomik.
- **Service Worker PWA:** `backend/web/sw.js` menerapkan kebijakan *Zero Sensitive Caching* (hanya meng-cache aset UI statis dan menolak meng-cache respons HTML/PHP, API, serta `/uploads/`).

#### [INFO-02] Status Dependensi (`composer.lock`) & Kesiapan `.env` Produksi

- Versi paket utama terpasang cukup mutakhir: `yiisoft/yii2 2.0.54`, `ezyang/htmlpurifier v4.19.0`, `symfony/mailer v7.4.3`, `midtrans/midtrans-php 2.6.2`, `twbs/bootstrap v5.3.8`, `bower-asset/jquery 3.7.1`, berjalan di `PHP 8.2.12`.
- Namun konfigurasi `.env` lokal saat ini masih memuat beberapa nilai non-produksi yang wajib diganti saat *go-live*: `DB_PASS` masih pendek (6 karakter), `MIDTRANS_IS_PRODUCTION=false`, `MAILER_USE_FILE_TRANSPORT=true`, dan `backend/config/params.php` masih menggunakan placeholder `admin@example.com`. Pastikan juga file `.env` dan semua API key (`GEMINI_API_KEY`, `MIDTRANS_SERVER_KEY`, `FONNTE_TOKEN`) dirotasi sebelum produksi.

---

## 3. Prioritas Perbaikan (Remediation Roadmap)

Urutan pengerjaan yang paling krusial untuk menekan risiko tertinggi terlebih dahulu:

### Prioritas 1 — Segera / Hari Ini (Blocker Produksi — Critical & High Kritis)
1. **Perbaiki `CRIT-01`** — Sesuaikan pemanggilan `SecurityHelper::validateUpload()` di seluruh 7 controller agar memeriksa `$res['valid']` & memakai `$res['ext']`, serta amankan header `sendFile()` (`inline => false` atau whitelist MIME + `CSP: sandbox`).
2. **Perbaiki `CRIT-02`** — Nonaktifkan `frontend/site/signup` (atau kunci status nonaktif + role non-wali) dan ketatkan `Santri::findByUser()` hanya pada relasi eksplisit `santri.user_id`.
3. **Perbaiki `HIGH-08` & `HIGH-09`** — Ganti interpolasi JS mentah di `pendaftaran-ppdb/index.php` dan `sesi-absensi/scan-standby.php` menggunakan `Json::htmlEncode()`.
4. **Perbaiki `HIGH-01`** — Tambahkan `SELECT ... FOR UPDATE` pada baris `tagihan` di dalam transaksi pada `TagihanController::actionBayarKasir()` dan `PembayaranController::actionCreate()`.

### Prioritas 2 — Jangka Pendek / Minggu Ini (Otorisasi, Isolasi & XSS)
5. **Perbaiki `HIGH-03`, `HIGH-04`, `HIGH-05`** — Ganti `resolvePesantrenUnitId()` menjadi `getMappedUnitId()` di `SesiAbsensiController` & `PeriodeLiburController`; dahulukan cek `$user->isGuru()` sebelum `$unitId > 0`; tambahkan validasi kepemilikan objek pada `PresensiController` & allowlist santri di `actionInputNilai()`.
6. **Perbaiki `HIGH-06` & `HIGH-07`** — Jadikan `KelanjutanPendidikanService::resolveUserUnitScope()` fail-closed + paksa konfirmasi unit tujuan untuk transfer antar-unit; perbaiki isolasi unit & `kepala_unit` di `PendaftaranPpdbController`.
7. **Perbaiki `HIGH-02`** — Jadikan `TenantAccessGuard` *fail-closed* bila `$activeTenant === null` dan perkuat ikatan tenant pada auto-login.
8. **Perbaiki `HIGH-10`** — Terapkan `HtmlPurifier` pada 7 halaman hero CMS frontend dan `Html::encode()` pada seluruh kolom `'format' => 'raw'` di view backend.

### Prioritas 3 — Penguatan Bisnis, Kriptografi & Konfigurasi (Medium)
9. **Perbaiki `MED-01` & `MED-02`** — Perketat scenario Mass Assignment (`Guru`, `Tagihan`, `PendaftaranPpdb`, `User`, `Saas*`); hapus PIN default plaintext `'123456'`, migrasi ke bcrypt, dan ganti kode validasi MD5 + QR pihak ketiga dengan HMAC-SHA256 & generator QR lokal.
10. **Perbaiki `MED-03`, `MED-04`, `MED-05`, `MED-06`, `MED-07`** — Wajibkan `current_password` di profil; perbaiki perhitungan saldo kumulatif `actionTarikDana()`; paksa `POST` + CSRF pada `bayar`/`checkout`/`cek-status`; pindahkan isolasi `PembayaranSearch` dengan `ilike`; tutup IDOR `PengumumanController`.
11. **Perbaiki `MED-08`, `MED-09`, `MED-10`, `MED-11`** — Tutup celah scope & sanitasi prompt AI; tambahkan cek kuota SaaS di pembuatan user/santri; pindahkan `modul-ajar`/proposal dari webroot + lengkapi aturan Nginx/`.htaccess`; perketat redaksi & scope `actionCariBarcode()`.

### Prioritas 4 — Hardening Produksi (Low & Info)
12. **Perbaiki `LOW-01` s/d `LOW-05` & `INFO-02`** — Aktifkan CSP enforcing + `trustedHosts`, tambahkan SRI & pin versi CDN, tutup enumerasi reset password + rate limit, rapikan agregat dashboard/chat/JS minor, bersihkan artefak root/test sebelum rilis, dan rotasi kredensial `.env` produksi.

---
*Catatan: Laporan ini disusun dalam mode **READ-ONLY**. Belum ada satu pun file kode aplikasi yang diubah. Silakan berikan konfirmasi jika Anda ingin saya mulai menerapkan perbaikan sesuai urutan prioritas di atas (atau memilih item tertentu terlebih dahulu).*

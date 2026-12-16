# COMPREHENSIVE SYSTEM AUDIT & REAL-WORLD QA REPORT
**Sistem Informasi Akademik & Manajemen Pesantren (`sistem-pesantren`)**

- **Tanggal Audit:** 28 November 2026
- **Lingkungan yang Diperiksa:** `c:\xampp\htdocs\sistem-pesantren` (PHP `8.2.12`, Yii2 Advanced `~2.0.45`, PostgreSQL `18.6`)
- **Mode Audit:** **STRICT READ-ONLY** (Analisis kode sumber menyeluruh pada `backend/`, `frontend/`, `common/`, `console/` + inspeksi metadata & integritas database PostgreSQL menggunakan query **`SELECT` saja**).
- **Perubahan Kode / Database:** **NIHIL (0 file sumber diubah, 0 migrasi dijalankan, 0 data diubah).**
- **Catatan Metodologi:** Setiap temuan dibedakan secara eksplisit antara **(a) Terverifikasi langsung di kode sumber / skema SQL / data live (`SELECT`)** dan **(b) `NOT TESTED` (pengujian beban/transaksi destruktif yang tidak dijalankan demi keamanan data).**

---

## INVENTARISASI SISTEM (TAHAP 1)

### 1. Stack Teknologi & Arsitektur
- **Backend Framework:** Yii 2 Advanced Template (`yiisoft/yii2 ~2.0.45`, `yiisoft/yii2-bootstrap5 ~2.0.2`, `hail812/yii2-adminlte3 ^1.1`, `yiisoft/yii2-symfonymailer ~2.0.3`, `midtrans/midtrans-php ^2.6`) — `composer.json:16-23`.
- **Runtime & Database:** PHP `8.2.12`, PostgreSQL `18.6` (`common/config/main-local.php:14`), dengan 76 tabel pada schema `public` (terdiri dari ~62 tabel aplikasi/SaaS, 12 tabel legacy WordPress `wp_*`, dan 2 tabel legacy `siswa` & `absen_siswa`).
- **Struktur Aplikasi:**
  - `backend/` (**53 controller**): Portal admin yayasan, admin unit, guru, bendahara, kasir, keamanan, petugas asrama/dapur, pengasuh (VIP), editor web, wali santri, serta panel SaaS super-operator (`SaasController`, `SaasAuthController`).
  - `frontend/` (**2 controller**: `SiteController`, `WilayahController`): Portal publik, landing page multi-tenant, profil lembaga, berita/CMS (integrasi tabel `wp_*` / REST WP), pendaftaran PPDB online, daftar ulang via token WA.
  - `common/`: Model AR bersama, komponen lintas-modul (`TenantManager`, `TenantProvisioner`, `SecurityHelper`, `WhatsappHelper`, `WilayahHelper`, `GeminiService`, `PortalAbsensiService`, `AiToolRegistry`, `AiApprovalService`, `AiAccessPolicy`, `MidtransSubscriptionAdapter`), serta layanan bisnis (`KelanjutanPendidikanService`).
  - `console/`: 31 riwayat migrasi (`migration`), namun **0 console controller** (`console/controllers/` hanya berisi `.gitkeep`) — artinya **belum ada cron job CLI** untuk otomatisasi sistem.

### 2. Inventaris Modul & Controller (55 Controller Total)
| Domain | Controller | Kematangan |
|---|---|---|
| **Core & Dashboard** | `SiteController` (backend & frontend), `UserController`, `UnitPendidikanController`, `TahunAkademikController`, `WilayahController` (backend & frontend) | Selesai sebagian (bug KPI `admin_3`, bug role `wali_santri`, bug multi-tenant frontend) |
| **Kesiswaan & PPDB** | `SantriController`, `PendaftaranPpdbController`, `KelanjutanPendidikanController` | Selesai sebagian (crash `wali_kelas_id` & `waliKelas`, berkas PPDB tidak tersalin ke `@privateStorage`) |
| **Akademik & Kurikulum** | `GuruController`, `KelasController`, `MataPelajaranController`, `PengampuController`, `KbmController`, `JadwalRutinController`, `ModulAjarController`, `SoalUjianController`, `EkstraController`, `EvaluasiDiriController` | Campuran; beberapa tabel kosong/placeholder (`jadwal_mengajar=0`, `jadwal_rutin=0`, `modul_ajar=0`, `soal_ujian=0`, `evaluasi_diri=0`) |
| **Absensi & Rapor** | `SesiAbsensiController`, `PortalAbsensiController`, `PresensiController`, `AbsensiController`, `LokasiAbsenController`, `NilaiController`, `RaporController` | Kritis: duplikasi `presensi` live (27 pasang), nilai lintas tahun bercampur, crash `Prestasi`/`CatatanWali` |
| **Kepesantrenan & Kamtib** | `KamarController`, `DapurController`, `TingkatanQuranController`, `SantriPulangController`, `SantriSakitController`, `SantriHaidController`, `PelanggaranSantriController`, `PenjengukanSantriController`, `PeriodeLiburController` | Kritis: `SantriSakit` crash SQL `target_komplek`, `PeriodeLibur` 403 lockout petugas, schema drift `dapur`/`tingkatan_quran` |
| **Keuangan, POS & Payroll** | `TagihanController`, `PembayaranController`, `WebhookController`, `RiwayatUangSakuController`, `BankMiniController`, `KantinController`, `PenggajianController`, `PengeluaranController`, `PemasukanEksternalController`, `LaporanKeuanganController`, `PengajuanProposalController` | Kritis: kebocoran data global Unit 4/5/6, korupsi FK `kantin_id`, PG crash filter bulan, N+1 24.000 query, double-count gaji |
| **Portal Wali, AI & Komunikasi** | `WalisantriController`, `AiAssistantController`, `ChatController`, `PesanPengaduanController`, `PengumumanController`, `AgendaController`, `PengaturanFrontendController` | Kritis: single-child lock wali, chat macet >100 pesan, AI write bypass `pengasuh`, `ILIKE '%MA%'` leak |
| **SaaS Multi-Tenant** | `SaasController`, `SaasAuthController` | Kritis: `tenant_schema_template.sql` tertinggal dari migrasi terbaru, upload tidak terisolasi per tenant |

### 3. Inventaris Role Pengguna (`common/models/User.php:44-56`)
Terdapat **38 nilai role eksplisit** + pola dinamis `admin_<id>` dan `bendahara_<id>`:
- **Pusat / Pimpinan:** `1`, `admin`, `superadmin`, `pengasuh`, `kepala`, `kepala_madrasah`, `kepala_unit`
- **Admin Unit:** `admin_1`..`admin_6`, `admin_madin`, `admin_pondok`
- **Keuangan:** `bendahara_pusat`, `bendahara`, `bendahara_1`..`bendahara_6`, `bendahara_madin`, `bendahara_pondok`, `kasir`
- **Akademik & Operasional:** `guru`, `keamanan`, `petugas_keamanan`, `kamtib`, `petugas_asrama`, `dapur`, `piket_asrama`, `uks`, `kesehatan`, `editor_web`
- **Orang Tua / Santri:** `walisantri`, `wali`, `santri`, `2`

### 4. Integrasi Eksternal
1. **Midtrans Payment Gateway** (`midtrans/midtrans-php`, Snap + Webhook SHA-512 di `TagihanController`, `WebhookController`, `MidtransSubscriptionAdapter`).
2. **Fonnte WhatsApp Gateway** (`common/components/WhatsappHelper.php`, cURL TLS strict, timeout 5s/15s).
3. **Google Gemini AI API** (`common/components/GeminiService.php`, tool-calling terstruktur dengan approval 2-fase).
4. **WordPress REST API / DB `wp_*`** (`frontend/controllers/SiteController.php` — hardcoded `http://localhost/wp-pesantren/wp-json/wp/v2`).
5. **Emsifa Wilayah Indonesia API** (`common/components/WilayahHelper.php`).
6. **CDN Pihak Ketiga:** `unpkg.com` (`html5-qrcode@2.3.8`), `cdn.jsdelivr.net` (`Chart.js`, `Select2`), `cdnjs.cloudflare.com`, `fonts.googleapis.com`, `api.qrserver.com`, `ui-avatars.com`.

---

## A. EXECUTIVE SUMMARY

### Kondisi Keseluruhan Sistem
Aplikasi ini memiliki cakupan fitur yang sangat luas dan ambisius untuk ekosistem pesantren & sekolah terpadu (akademik formal, madrasah diniyah, asrama, dapur, kamtib, e-money cashless kantin, Midtrans SPP, AI asisten, hingga arsitektur SaaS multi-tenant). Pada beberapa titik keamanan dasar—seperti verifikasi signature SHA-512 Midtrans, penggunaan `FOR UPDATE` pada pemotongan saldo, hashing bcrypt untuk PIN santri, `CHECK (saldo_uang_saku >= 0)`, dan Service Worker PWA yang tidak meng-cache halaman HTML terautentikasi—fondasi arsitekturnya sudah mengarah ke standar yang baik.

**Namun demikian, hasil audit membuktikan sistem BELUM SIAP untuk digunakan di lapangan (produksi maupun pilot penuh).** Ditemukan **24 cacat berstatus CRITICAL** dan **27 cacat berstatus HIGH** yang mencakup **error crash HTTP 500 yang pasti terjadi pada alur harian**, **duplikasi data presensi yang sudah terjadi di database live (27 pasang duplikat)**, **korupsi akuntansi & kebocoran data keuangan antar-unit**, **pencampuran nilai rapor antar tahun ajaran**, **kehilangan data massal akibat `ON DELETE CASCADE`**, serta **hambatan performa O(N)/O(N²) yang akan melumpuhkan server pada skala 500 santri**.

### Ringkasan Temuan Berdasarkan Tingkat Keparahan
| Tingkat Keparahan | Jumlah Temuan | Contoh Dampak Nyata di Lapangan |
|---|---:|---|
| **CRITICAL** | **24** | Crash SQL pada simpan Santri Sakit, Guru buka profil/rapor santri, scan barcode santri, login `admin_madin`, filter bulan Kantin; 27 duplikat presensi live; omzet Kantin Rp 0 (korupsi `kantin_id`); kebocoran total keuangan global ke Unit 4/5/6; nilai rapor antar tahun tercampur; `ON DELETE CASCADE` hapus massal; 24.000+ query OOM di halaman Tagihan; kebocoran tenant di frontend; file sensitif & SQL dump di root repo. |
| **HIGH** | **27** | Double-payment/double-topup lintas order Midtrans; `actionCekStatus` rusak untuk cicilan; QR struk 405; `pengasuh` bypass write lewat AI; AI `ILIKE '%MA%'` bocor lintas unit; chat macet setelah 100 pesan; `PeriodeLibur` 403 lockout petugas; berkas PPDB tidak tersalin (404); GPS guru mudah dipalsukan & Madin Malam terkunci; tidak ada antrean offline scanner; tidak ada bulk import santri/guru. |
| **MEDIUM** | **22** | Tidak ada optimistic locking (edit bersamaan saling timpa); jadwal `Pengampu` update tidak sinkron ke `SesiAbsensi`; `TahunAkademik` boleh aktif ganda; token daftar ulang tanpa masa berlaku; `SantriHaid` mencemari sesi Jamaah Putra; `Remember Me` rusak; N+1 query tersebar di banyak view. |
| **LOW** | **7** | Label navbar `"Pengguna"` untuk `walisantri`, placeholder password `"Minimal 6 Karakter"` padahal aturan 8 karakter, branding Darul Hikmah hardcoded di manifest/surat/WA untuk skenario multi-tenant. |
| **TOTAL** | **80** | **Temuan terverifikasi langsung pada kode, konfigurasi, dan database.** |

### 5 Risiko Terbesar Jika Digunakan Sekarang
1. **Lumpuhnya Operasional Harian Karena Crash Pasti (HTTP 500):** Petugas UKS mencatat santri sakit mukim → crash (`target_komplek`); Guru membuka detail/rapor santri → crash (`wali_kelas_id`); Scanner cek santri → crash (`waliKelas`); Kasir memfilter bulan di dashboard kantin → crash (PostgreSQL `LIKE` pada `timestamp`); Admin membuat akun Wali Santri → selalu ditolak (`wali_santri` vs `walisantri`); `admin_madin` membuka halaman apapun → crash (`findOne('')`).
2. **Kerusakan Integritas Keuangan & E-Money:** Setiap santri baru diberi PIN acak yang tidak pernah ditampilkan sementara UI menyebut `123456` (santri langsung terblokir di kantin); POS menyimpan `user.id` ke `kantin_id` (omzet kantin Rp 0); double-billing massal SPP; dana titipan uang saku dihitung sebagai kekayaan bersih yayasan & bisa ditarik ganda; gaji guru dihitung dua kali di Dashboard Pengasuh; bendahara Unit 4/5/6 melihat total kas global yayasan.
3. **Kehilangan Data Permanen Sekali Klik (`ON DELETE CASCADE`):** Menghapus 1 `Guru` wali kelas menghapus seluruh `Kelas`, `Pengampu`, `Nilai`, dan `Presensi` kelas tersebut secara diam-diam di level database; menghapus 1 `UnitPendidikan` menyapu seluruh data unit.
4. **Kerusakan Rapor & Presensi Multi-Tahun:** Rapor tidak memfilter `tahun_akademik_id`, sehingga tahun depan nilai kelas 7 & kelas 8 bercampur dan merusak peringkat kelas; `tandai-manual` menimpa presensi hari sebelumnya; tidak ada `UNIQUE` di `presensi(sesi_id, santri_id)` (sudah terbukti ada 27 duplikat di DB live).
5. **Server Kehabisan Memori / Timeout di Skala 500 Santri:** Halaman `tagihan/index` mengeksekusi `2N` query pada seluruh tabel tanpa paginasi (24.000+ query pada 12.000 tagihan), `rapor/cetak-masal` bersifat $O(N^2)$, dan auto-close sesi memanggil API WhatsApp secara sinkron di dalam loop (berpotensi memblokir PHP worker hingga >3 menit).

---

## B. FEATURE AUDIT MATRIX

| Modul | Fitur | Status | Bukti Pengujian | Masalah |
|---|---|---|---|---|
| **Auth & Session** | Login, Logout, Hashing Password, Cookie Flags | **PARTIAL** | Verifikasi `SiteController.php:581-679`, `backend/config/main.php:22-62`, `User.php:333-341` | `enableAutoLogin` ("Remember Me") rusak karena `User::findIdentity()` & `TenantAccessGuard.php:196` mewajibkan session `__auth_tenant_code` yang hilang saat session PHP kedaluwarsa. |
| **Auth & RBAC** | Manajemen User & Role (`UserController`) | **FAIL** | Verifikasi `UserController.php:118-281`, `views/user/_form.php:89`, `User.php:44-56` | Membuat akun Wali Santri **selalu gagal** (`wali_santri` vs `walisantri`); bisa menurunkan/menonaktifkan SuperAdmin terakhir; tidak ada UI nonaktifkan user (`status`); `actionGenerateSantri` membuang seluruh password acak tanpa ekspor. |
| **Auth & RBAC** | Sidebar & Navigasi Role | **FAIL** | Verifikasi `views/layouts/sidebar.php:12-75,729-753`, `SiteController.php:88-97`, `EditorWebAccessFilter.php:24-43` | Crash PG `findOne('')` untuk `admin_madin`/`admin_pondok`/`bendahara_madin`/`bendahara_pondok`; role `uks`, `kesehatan`, `kepala*`, `bendahara` jatuh ke tampilan Wali Santri; `editor_web` diberi menu Chat & Pengaduan yang diblokir 403. |
| **Multi-Tenant SaaS** | Isolasi Tenant Frontend & Provisioning | **FAIL** | Verifikasi `frontend/SiteController.php:80-86,154-158`, `TenantProvisioner.php:168-179`, `SecurityHelper.php:132-140` | Parameter `?tenant=`/`?code=` di frontend dapat mengganti DB tenant di produksi termasuk tenant suspended/terminated; template SQL provisioning kehilangan tabel `kelanjutan_pendidikan`, `santri_riwayat_pendidikan`, & kolom `tahun_masuk_sekolah`; file upload tidak dipisah per tenant (`@tenantUploads` tidak dipakai). |
| **Dashboard Admin** | Dashboard Umum (`SiteController::actionIndex`) | **PARTIAL** | Verifikasi `SiteController.php:111-374,580-835` | **Dual Analitik Masuk Pondok vs Masuk Sekolah & Demografi Wilayah: PASS** (terisolasi per role/unit). **KPI Utama untuk `admin_3` (Madin/Pondok): FAIL** — memfilter `santri.unit_id = 3` sehingga menampilkan 0 santri, 0 uang saku, 0 pelanggaran, 0 sakit/pulang. |
| **Dashboard VIP** | Dashboard Pengasuh (`actionPengasuh`) | **PARTIAL** | Verifikasi `SiteController.php:1139-1223`, `PengasuhAccessFilter.php:31-64` | **Gaji guru dihitung dua kali** (`pengeluaran_kas + penggajian`); persentase Non-Mukim salah jika `status_mukim` NULL; banyak controller memberi izin `isPengasuh()` namun diblokir oleh `PengasuhAccessFilter`. |
| **Data Master** | Santri CRUD, View, Scanner Cek Santri | **FAIL** | Verifikasi `SantriController.php:187,481-483,1323,1349,1461`, `views/santri/view.php:19,650` | Guru crash SQL `wali_kelas_id`; `cari-barcode` crash `waliKelas` & URL foto rusak; PIN acak baru tidak pernah ditampilkan sementara UI tulis `123456`; `view.php:19` hanya cek `role == 1` (melewatkan `'admin'`/`'superadmin'`); belum ada fitur Import Excel Santri/Guru. |
| **Data Master** | Unit, Guru, Kelas, Mapel, Pengampu, Tahun Akademik | **PARTIAL** | Verifikasi `tenant_schema_template.sql:4905-5139`, `PengampuController.php:135-186`, `TahunAkademik.php:44-53` | Hapus master memicu `ON DELETE CASCADE` (hapus data historis massal); update `Pengampu` tidak memperbarui `SesiAbsensi`; `TahunAkademik` boleh aktif ganda; tidak ada validasi FK lintas unit saat create/update `Kelas`/`Pengampu`. |
| **Kenaikan Kelas** | Mutasi Naik Kelas & Kelulusan Massal | **FAIL** | Verifikasi `SantriController.php:612,649-721` | Parameter POST `jenis_kelas_post` tidak divalidasi per role (`admin_3` bisa membajak santri formal ke `unit_id=3`); kelulusan tanpa transaksi & tanpa arsip `SantriRiwayatPendidikan`; `kelas_madin_id` tidak dibersihkan. |
| **Kelanjutan Pendidikan** | Perpindahan Jenjang Internal / Luar / Alumni | **PARTIAL** | Verifikasi `KelanjutanPendidikanService.php:234-670`, `KelanjutanPendidikanController.php:105-122` | Perpindahan internal MTs→MA menjaga `santri_id` tunggal, `tanggal_masuk` pondok, dan mengarsipkan histori (`PASS`). **Masalah:** `admin_3` melihat 0 santri (`unit_id=3`); lulus ke sekolah luar mematikan `status_aktif=0` walau santri masih mukim di pondok; transfer ke Madin menyisakan `kelas_santri` Madin lama. |
| **PPDB & Daftar Ulang** | Pendaftaran Online, Penerimaan, Daftar Ulang WA | **FAIL** | Verifikasi `PendaftaranPpdb.php:74-97,225-246,382-506`, `frontend/SiteController.php:478-711`, `PendaftaranPpdbController.php:387-412` | `salinBerkasKeSantri()` mengabaikan `@privateStorage` & tidak menyalin foto (404 setelah diterima); tidak ada validasi duplikat NIK/NISN; race condition `no_pendaftaran`; `actionTerima` melewati kuota SaaS; password akun wali baru dibuang; branding Darul Hikmah hardcoded di WA. |
| **Absensi Santri** | Scanner Barcode (`scan-kelas`, `proses-scan`, `portal-absensi`) | **FAIL** | Verifikasi DB (`27` duplikat live), `SesiAbsensiController.php:493-820,932-1128,1766-1789`, `PortalAbsensiService.php:407-1081` | **27 duplikat `(sesi_id, santri_id)` sudah terjadi di DB live** (tanpa UNIQUE index & tanpa transaksi); `tandai-manual` menimpa data hari sebelumnya; tidak cek `status_aktif`, `kelas_id`, & `SantriPulang`; tidak ada status `Terlambat`; tidak ada antrean offline; Jamaah/Makan tidak pernah Auto-Alpa; guru ditandai `Kosong` saat hari libur; auto-close memanggil WA secara sinkron. |
| **Absensi Guru (GPS)** | Check-In GPS, Lokasi Absen, Rekap Guru | **FAIL** | Verifikasi `AbsensiController.php:167-385,431,521,774,1009-1066`, `LokasiAbsen.php:31-40`, `check-in.php` | GPS mudah dipalsukan (tanpa cek akurasi/selfie); fitur Check-Out (`jam_pulang`) belum ada; pencocokan hari ketat (`LOWER(hari)=...`) mengunci guru Madin Malam (`Malam Sabtu`, `Jum'at`); tidak ada UNIQUE key & bug duplikat jika `jam_masuk` NULL; `GenerateAlpa` tidak cek hari libur; `monitoring-guru.php:147` crash PG `LIKE` pada `timestamp`. |
| **Penilaian & Rapor** | Input Nilai, Rekap Nilai, Rapor Formal/Madin/Kemenag | **FAIL** | Verifikasi `RaporController.php:355-408,446-520`, `SantriController.php:481-502,781-936`, `NilaiController.php:70-145`, `SesiAbsensiController.php:2141-2381` | Nilai lintas tahun ajaran tercampur (`tahun_akademik_id` tidak difilter); `save(false)` menerima nilai `-50`/`999`; Rapor Madin memakai 2 skema bertabrakan (`nilai` vs kolom flat `santri`); crash `Prestasi`/`CatatanWali`/`wali_kelas_id`; `NilaiController` tidak cek santri di kelas guru; guru Madin mana pun bisa menimpa nilai Madin semua santri; cetak massal $O(N^2)$. |
| **Kepesantrenan** | Manajemen Kamar Asrama (`KamarController`) | **PARTIAL** | Verifikasi `KamarController.php:40,147-178,262-274` | Kapasitas kamar (`kapasitas`) & jenis kelamin tidak divalidasi saat POST assign santri; `petugas_asrama` bisa hard-delete kamar; `admin_3` hardcoded. |
| **Kepesantrenan** | Manajemen Dapur & Makan (`DapurController`) | **FAIL** | Verifikasi `m261122_120000:60-74`, `Dapur.php:48-57,101-120`, `DapurController.php:79,112,236-251,342-387` | Drift skema migrasi (`kapasitas` vs `kapasitas_porsi`); statistik "sudah makan hari ini" gabung 3 sesi sekaligus; histori bergeser saat santri pindah dapur; mode `auto` POS melewati validasi dapur; `dapur`/`petugas_asrama` bisa hard-delete dapur. |
| **Kepesantrenan** | Tingkatan Al-Qur'an (`TingkatanQuranController`) | **PARTIAL** | Verifikasi `TingkatanQuran.php:57-58,142`, `m261122_120000:78-88` | Sinkronisasi 6 tingkatan resmi di DB eksisting berjalan (`PASS`), tetapi pada DB baru dari migrasi akan crash `InvalidCallException` pada `warna_badge`; `admin_3` hardcoded. |
| **Kepesantrenan** | Santri Pulang / Izin (`SantriPulangController`) | **PARTIAL** | Verifikasi `SantriPulang.php:60-75,176-223`, `SantriPulangController.php:46,79,456-495,588-653` | Boleh membuat 2 izin pulang aktif sekaligus; tidak validasi tanggal kembali >= tanggal pulang; KPI `terlambat` & `sudah_kembali` tercampur; belum ada scanner barcode kepulangan; `keamanan` bisa hard-delete arsip izin. |
| **Kepesantrenan** | Santri Sakit / UKS (`SantriSakitController`) | **FAIL** | Verifikasi `common/models/SantriSakit.php:243,365`, `SantriSakitController.php:45,239-253` | **Crash SQL pasti** saat menyimpan santri sakit mukim (`sesi_absensi.target_komplek` tidak ada; seharusnya `komplek_target`); tidak cek duplikat aktif; `uks`/`asrama` bisa hard-delete rekam medis. |
| **Kepesantrenan** | Santri Haid / Putri (`SantriHaidController`) | **PARTIAL** | Verifikasi `SantriHaid.php:65-73,151-213`, `SantriHaidController.php:43,118,161` | Validasi khusus santri putri (`jenis_kelamin === 'P'`) **PASS**. **Masalah:** menyuntik status `'I'` ke seluruh sesi Jamaah termasuk **Jamaah Putra**; double-sync saat create; `actionTandaiSelesai` bypass validasi tanggal. |
| **Kepesantrenan** | Pelanggaran & Ta'zir (`PelanggaranSantriController`) | **PARTIAL** | Verifikasi `PelanggaranSantri.php:40`, `PelanggaranSantriController.php:39-42,166-188` | Tidak ada akumulasi poin & eskalasi otomatis (SP1/SP2/Pengasuh); Pengasuh diblokir oleh `PengasuhAccessFilter`; penyelesaian sanksi tanpa tanggal/petugas/bukti; `keamanan` bisa hard-delete. |
| **Kepesantrenan** | Penjengukan / Sambangan (`PenjengukanSantriController`) | **PARTIAL** | Verifikasi `PenjengukanSantriController.php:48,194,224-389`, `PenjengukanSantri.php:113-128` | Otorisasi delete sudah benar (khusus admin). **Masalah:** kunjungan aktif ganda tidak dicegah; check-out bisa menimpa waktu berulang; URL foto santri 404; race condition `nomor_kunjungan`. |
| **Kepesantrenan** | Periode Libur & Absensi Liburan (`PeriodeLiburController`) | **FAIL** | Verifikasi `PeriodeLiburController.php:210,545,653,721-741`, `PeriodeLibur.php:383,437`, `scan-pulang.php:189-297` | **Lockout 403** untuk `keamanan`, `petugas_asrama`, `admin_3` pada liburan global (`unit_id=null`); menyertakan siswa Non-Mukim; tidak ada kamera QR scanner; focus-hijack tiap 2 detik; timezone UTC. |
| **Keuangan** | Tagihan SPP & Generate Massal (`TagihanController`) | **FAIL** | Verifikasi `TagihanController.php:308-348,847-928,1376-1453`, `views/tagihan/index.php:40-67` | Tidak mencegah tagihan duplikat saat generate massal; default `all` menagih siswa Laju untuk biaya Pondok; `index.php` mengeksekusi **24.000+ query N+1 / OOM**; hapus tagihan `Cicilan` merusak akuntansi; PG `LIKE` case-sensitive. |
| **Keuangan** | Pembayaran Manual & Midtrans (`PembayaranController`, `WebhookController`) | **FAIL** | Verifikasi `WebhookController.php:117-190`, `TagihanController.php:448-766`, `PembayaranController.php:273-412`, `cetak-struk.php:22-27` | Replay `order_id` sama aman (`PASS`), namun pembayaran lintas-order berbeda memungkinkan **overpayment & double Top-Up credit**; `actionCekStatus` berhenti di cicilan #1 dan salah klaim LUNAS; QR struk selalu **405 Method Not Allowed**; refund/chargeback diabaikan; edit/hapus pembayaran dapat membuat saldo & buku besar meleset. |
| **Keuangan (E-Money)** | Kantin Cashless POS, Top-Up, Bank Mini (`RiwayatUangSakuController`, `BankMiniController`, `KantinController`) | **FAIL** | Verifikasi `RiwayatUangSakuController.php:237-298,400-452`, `Kantin.php:146-217`, `dashboard.php:100,113,261`, `bank-mini/index.php:164-184` | Korupsi `kantin_id` (`user.id` vs `kantin.id` → omzet Rp 0 & kantin bisa terhapus); **crash PG 500** saat filter bulan; tidak ada proteksi double-click (cas ganda); bendahara tidak bisa reset PIN; SweetAlert tampilkan tag HTML mentah; tombol Hapus di daftar riwayat selalu 403. |
| **Keuangan** | Penggajian, Kas, Distribusi & Laporan Keuangan + Dashboard Bendahara | **FAIL** | Verifikasi `dashboard-bendahara.php:16-145`, `LaporanKeuanganController.php:153-528`, `PenggajianController.php:143-274` | **Kebocoran data global** ke bendahara Unit 4/5/6 & `bendahara_pondok`; Unit 4/5/6 tidak tampil di Laporan Keuangan & Distribusi; PG case-sensitive `LIKE` salah kategorikan `'Top-Up Uang Saku'` sebagai SPP MTs/MA; dana titipan uang saku dihitung aset yayasan & bisa ditarik ganda; slip gaji bisa duplikat & sinkronisasi hapus hanya 1 arah; `Cicilan` tidak masuk piutang/pemasukan dashboard. |
| **Portal Wali** | Dashboard Wali, Tagihan, Uang Saku, Izin Pulang | **FAIL** | Verifikasi `WalisantriController.php:45-224`, `Santri.php:818-839`, `TagihanController.php:168-184`, `portal-wali.php:132-152`, `cetak-izin-pulang.php` | Keluarga dengan **2+ anak terkunci pada 1 anak** dan Top-Up tanpa `santri_id` masuk ke anak #1; fallback `nis`/`no_telepon_wali` masih tersisa di `TagihanController`; wali bisa mencetak "Surat Izin Pulang Liburan" bertanda tangan sistem kapan saja tanpa persetujuan/periode libur; fitur ganti PIN, lihat pelanggaran, sakit, rapor & pengaduan belum tersedia. |
| **AI & Komunikasi** | AI Asisten Gemini (`AiAssistantController`, `AiToolRegistry`, `AiApprovalService`) | **PARTIAL** | Verifikasi `AiAccessPolicy.php:145-218,315-338`, `AiToolRegistry.php:808-1241`, `AiApprovalService.php:55,511,830`, `GeminiService.php:538` | Guardrail anti-SQL bebas, 2-fase HMAC approval & blokir wali/guru (`PASS`). **Masalah:** `pengasuh` diberi izin tulis operasional padahal diblokir UI; `ILIKE '%MA%'`/`'%MI%'` membocorkan keuangan lintas unit; kamar/dapur terbuka untuk admin formal; `AiAssistantController:202` membocorkan raw exception; failover Gemini tidak menanggapi HTTP 404. |
| **Komunikasi** | Chat Staf, Pengaduan, Pengumuman, Agenda | **FAIL** | Verifikasi `ChatController.php:131-247`, `PesanPengaduanController.php:38-47`, `PengumumanController.php:169,260`, `AgendaController.php:163,222` | **Chat staf berhenti menampilkan pesan baru setelah 100 pesan** (`ORDER BY id ASC LIMIT 100`) + polling 3,5 detik ganda; admin unit bisa hapus pengaduan global; PDF pengumuman internal `guru` dapat diunduh publik tanpa login; non-guru staf salah diklasifikasi sebagai wali di pengumuman. |
| **Frontend Publik** | Landing Page, Profil, Berita WP, PPDB Publik | **PARTIAL** | Verifikasi `frontend/SiteController.php:80-158,1023-1364`, `PengaturanFrontendController.php:140-368` | URL WP hardcoded `http://localhost/wp-pesantren/...` + cURL sinkron memblokir halaman jika WP mati; 250–300 N+1 query berita; bug ACF numerik merusak angka menjadi URL lampiran; path upload CMS hardcoded `/sistem-pesantren/...`. |
| **PWA** | Service Worker & Manifest (`sw.js`) | **PASS** (Minor) | Verifikasi `backend/web/sw.js:87-99`, `frontend/web/sw.js`, `manifest.webmanifest` | HTML terautentikasi selalu Network-Only (aman dari kebocoran cache lintas akun). Minor: nama aplikasi di manifest hardcoded untuk 1 yayasan. |
| **Pengujian Beban & Jaringan** | Load Testing 500 Santri / Konkurensi Live | **NOT TESTED** | Belum tersedia staging/load environment terisolasi | Dilarang dijalankan terhadap DB produksi; analisis statis menemukan bottleneck kritis (lihat Bagian F). |

---

## C. REAL-WORLD SCENARIO REPORT

| No | Skenario Lapangan | Hasil yang Diharapkan | Hasil Aktual (Terverifikasi dari Kode/DB) | Status |
|---|---|---|---|---|
| 1 | **Santri scan barcode 2 kali cepat / dari 2 HP bersamaan (misal antre makan dapur)** | Scan kedua ditolak atomik; hanya 1 baris `presensi` tersimpan; tidak dapat jatah makan ganda. | **Gagal.** Tidak ada `UNIQUE` constraint di `presensi(sesi_id, santri_id)` dan tidak ada transaksi/`FOR UPDATE`. `scan-kelas.php` tidak punya lock tombol. **Bukti live DB: sudah ada 27 pasang duplikat `(sesi_id, santri_id)` di tabel `presensi`.** | **FAIL** |
| 2 | **Santri terlambat masuk kelas/jamaah (misal masuk jam 07:45 dari jadwal 07:00)** | Tercatat status `Terlambat` beserta selisih menit untuk laporan kedisiplinan. | **Tidak didukung.** Seluruh jalur scan (`proses-scan`, `proses-standby`, `PortalAbsensiService`) selalu menyimpan `'Hadir'` selama masih dalam rentang sesi. | **FAIL** |
| 3 | **Santri tidak hadir (tidak scan) di KBM vs Sholat Jamaah vs Makan** | Setelah sesi ditutup, santri tanpa scan otomatis tercatat `Alpa` (kecuali yang berstatus Sakit/Izin/Haid/Pulang). | **Hanya berjalan untuk KBM** (`pengampu_id IS NOT NULL`) dan hanya jika ada traffic web yang memicu `beforeAction()`. Untuk **Jamaah/Makan/Rutinan tidak pernah Auto-Alpa**, sehingga siswa bolos jamaah hilang dari rekap (`bolos_jamaah` selalu 0). | **FAIL** |
| 4 | **Petugas memperbaiki catatan absensi secara manual** | Status hari itu berubah sesuai pilihan valid dan tercatat di audit log (siapa, kapan, dari→ke). | **Rusak parah.** `actionTandaiManual` (`SesiAbsensiController.php:1766`) mencari `presensi` tanpa filter tanggal hari ini → **menimpa catatan absensi hari-hari sebelumnya** pada sesi berulang! Tanpa validasi allowlist status, tanpa cek kelas santri, tanpa audit log. | **FAIL** |
| 5 | **Internet/Wi-Fi pondok terputus saat proses scan barcode** | Scan disimpan sementara di antrean offline (`localStorage`/`IndexedDB`) lalu disinkronkan otomatis saat online, atau menampilkan retry jelas tanpa menghilangkan data. | **Gagal.** Tidak ada offline queue; input barcode langsung dikosongkan dan scan hilang permanen. `html5-qrcode` dimuat dari CDN `unpkg.com` sehingga kamera gagal termuat jika internet mati. | **FAIL** |
| 6 | **Pembayaran Midtrans berhasil tapi callback webhook terlambat** | Wali klik "Cek Status" → sistem sinkron dari Midtrans, status tagihan jadi `Lunas`, tidak bentrok saat webhook akhirnya datang. | **Rusak untuk cicilan.** Jika sudah ada cicilan #1 `Success`, `actionCekStatus` (`TagihanController.php:676`) langsung `break` dan melapor "LUNAS" tanpa memeriksa cicilan #2 ke Midtrans. Jika tidak ada race, pembayaran penuh 1x dapat tersinkron, namun update `Failed` tidak dikunci transaksi. | **PARTIAL** |
| 7 | **Callback Midtrans diterima 2 kali (replay `order_id` sama vs pembayaran 2 `order_id` berbeda)** | Hanya 1 transaksi sukses; saldo Top-Up hanya bertambah 1 kali; tagihan tidak overpaid. | **Replay `order_id` sama: PASS** (`FOR UPDATE` di `WebhookController.php:117-125`). **2 `order_id` berbeda (klik Bayar 2x lalu keduanya dibayar): FAIL** — `cancel()` gagal secara diam-diam dan webhook tidak mengunci `tagihan`, menyebabkan **overpayment & saldo uang saku bertambah 2x**. | **FAIL** |
| 8 | **Guru mencoba mengakses/mengubah data kelas lain atau nilai mapel lain via URL** | Sistem memblokir dengan `403 Forbidden`. | **Sebagian gagal & sebagian crash.** Membuka `santri/view` crash SQL (`wali_kelas_id`); `NilaiController` tidak mengecek apakah `santri_id` berada di kelas `pengampu`; guru Madin mana pun bisa menimpa nilai Madin semua santri (`canGuruAccessSantri:498`); guru bisa membuat `SesiAbsensi` kategori `Makan`/`Jamaah` lintas unit (`SesiAbsensiController:367`); `actionTandaiManual` tidak memverifikasi kelas santri. | **FAIL** |
| 9 | **Santri pindah unit secara manual (Admin Edit) vs Lulus & Lanjut Jenjang (`Kelanjutan Pendidikan`)** | Identitas tunggal (`santri_id`), `tanggal_masuk` pondok tetap utuh, histori unit lama diarsipkan, `tahun_masuk_sekolah` unit baru tercatat. | **Via Kelanjutan Pendidikan (internal MTs→MA): PASS** untuk integritas data & dual analitik. **Via Edit Santri langsung oleh SuperAdmin: PARTIAL** (tidak mengarsipkan riwayat lama & `kelas_id` lama bisa tertinggal). **Lulus ke sekolah luar tapi masih mondok: FAIL** (`status_aktif` dijadikan `0` secara global). **Admin Madin buka Kelanjutan Pendidikan: FAIL** (0 santri tampil). | **PARTIAL** |
| 10 | **Dua admin/petugas mengubah data santri/tagihan yang sama secara bersamaan** | Sistem mendeteksi konflik versi (optimistic locking) dan mencegah penimpaan data diam-diam. | **Gagal.** Tidak ada mekanisme `optimisticLock`/`lockVersion` di seluruh aplikasi; simpanan terakhir menimpa perubahan pengguna pertama secara diam-diam. | **FAIL** |
| 11 | **Kasir Kantin / Bank Mini klik tombol Bayar/Tarik 2x cepat (double-click)** | Hanya 1 transaksi terpotong berkat idempotency token / disable tombol. | **Gagal.** Walau saldo tidak bisa negatif (`FOR UPDATE` + `CHECK`), tidak ada nonce idempotency maupun disable tombol → dua klik diproses berurutan dan **memotong saldo santri 2 kali**. | **FAIL** |
| 12 | **Santri baru pertama kali jajan di Kantin menggunakan PIN** | Santri/wali mengetahui PIN awal atau kasir/bendahara dapat membantu aktivasi PIN. | **Gagal total.** `SantriController::actionCreate:187` meng-hash PIN acak tanpa pernah menampilkannya, sementara `santri/view.php:650` menulis PIN default `123456`. Bendahara juga mendapat `403` saat mencoba reset PIN. | **FAIL** |
| 13 | **Wali santri memiliki 2 anak di pesantren yang sama** | Wali dapat memilih anak #1 atau anak #2 untuk melihat absensi, tagihan, dan top-up uang saku. | **Gagal total.** `Santri::findByUser()` hanya mengambil `->one()` tanpa switcher; form Top-Up di `portal-wali.php:132` tidak mengirim `santri_id` sehingga Top-Up bisa masuk ke anak yang salah. | **FAIL** |
| 14 | **Petugas UKS mencatat santri mukim yang sakit** | Data sakit tersimpan & absensi hari itu otomatis berubah menjadi `Sakit`. | **Crash fatal (HTTP 500).** `SantriSakit.php:243` menanyakan kolom `target_komplek` yang tidak ada di PostgreSQL. | **FAIL** |
| 15 | **Petugas Keamanan melakukan scan kepulangan saat Liburan Nasional (Global)** | Petugas keamanan/asrama dapat membuka sesi liburan global dan memindai santri pulang/kembali. | **Gagal (403 Forbidden).** `PeriodeLiburController::findModel:729-741` menolak `keamanan`, `petugas_asrama`, dan `admin_3` pada periode dengan `unit_id=null`. | **FAIL** |
| 16 | **Bendahara Unit (PAUD/MI/Kuliah) membuka Dashboard Keuangan** | Hanya melihat keuangan unitnya sendiri. | **Kebocoran data.** `dashboard-bendahara.php:50-73` gagal memetakan Unit 4/5/6 sehingga menampilkan total BOS, Distribusi, dan Pengeluaran **Global Yayasan**. | **FAIL** |
| 17 | **Hari Libur Resmi Pesantren (Guru tidak ada KBM)** | Guru tidak ditandai bolos (`Kosong`/`Alpa`). | **Gagal.** Baik `SesiAbsensiController::autoTutupSesiKadaluarsa:2647` maupun `AbsensiController::actionGenerateAlpa:1009` tidak pernah memeriksa tabel `periode_libur`. | **FAIL** |
| 18 | **Aturan Bisnis yang Memerlukan Klarifikasi** | Aturan resmi lembaga terdokumentasi jelas. | **Perlu klarifikasi:** (1) Apakah santri lulus sekolah formal tapi tetap mukim di pondok tetap `status_aktif=1`? (2) Apakah dana uang saku santri (titipan) dipisahkan pembukuannya dari kas yayasan? (3) Batas menit toleransi keterlambatan santri & guru? (4) Ambang poin pelanggaran untuk SP1/SP2/SP3/Pengasuh? (5) Apakah santri Non-Mukim (Laju) wajib ikut Madin atau tidak? | **NEEDS CLARIFICATION** |

---

## D. BUG & ISSUE REPORT

### I. Temuan CRITICAL (Blocker — Wajib Diperbaiki Sebelum Uji Lapangan)

#### `AUD-CRIT-01` — Crash SQL Pasti Saat Menyimpan Santri Sakit Mukim
- **Modul:** Kepesantrenan (`SantriSakit`)
- **Deskripsi:** `sinkronisasiPresensiSakit()` memfilter kolom `sesi_absensi.target_komplek`, padahal nama kolom sebenarnya di tabel `sesi_absensi` adalah `komplek_target`.
- **Langkah Reproduksi:** Login sebagai Petugas Asrama/UKS/Admin → menu *Santri Sakit* → Tambah data sakit untuk santri berstatus `Mukim` → Simpan.
- **Hasil yang Diharapkan:** Rekam sakit tersimpan dan presensi sesi aktif santri otomatis ditandai `S`.
- **Hasil Aktual:** `afterSave()` melempar `SQLSTATE[42703]: Undefined column: target_komplek` (HTTP 500).
- **Bukti Kode:** `common/models/SantriSakit.php:243,365` vs `console/migrations/m260513_024435_create_modul_absensi_tables.php:28`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-02` — Crash SQL Pasti Saat Guru Mengakses Profil/Rapor Santri (`wali_kelas_id`)
- **Modul:** Data Santri & Rapor (`SantriController`, `SesiAbsensiController`)
- **Deskripsi:** Pengecekan otorisasi `canGuruAccessSantri()` dan `actionPusatCetak()` menanyakan `kelas.wali_kelas_id`, padahal kolom di tabel `kelas` adalah `guru_id`.
- **Langkah Reproduksi:** Login sebagai `guru` → buka `santri/view?id=<id>` atau `santri/cetak-rapor` atau `sesi-absensi/pusat-cetak`.
- **Hasil yang Diharapkan:** Halaman tampil jika guru mengampu/menjadi wali kelas santri tersebut, atau `403 Forbidden` jika bukan.
- **Hasil Aktual:** Crash PostgreSQL `Undefined column: wali_kelas_id` (HTTP 500).
- **Bukti Kode:** `backend/controllers/SantriController.php:481-483`, `backend/controllers/SesiAbsensiController.php:2272`, `common/models/Kelas.php:28`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-03` — Crash HTTP 500 Saat Memindai Barcode di Scanner Cek Santri (`waliKelas`)
- **Modul:** Data Santri (`SantriController::actionCariBarcode`)
- **Deskripsi:** Mengakses relasi `$santri->kelas->waliKelas` yang tidak didefinisikan di `common/models/Kelas.php` (nama relasi sebenarnya `guru`). Selain itu, URL foto santri menghilangkan `/uploads/santri/`.
- **Langkah Reproduksi:** Buka menu *Scanner Cek Santri* (`/santri/scan`) → pindai barcode santri yang sudah memiliki `kelas_id`.
- **Hasil yang Diharapkan:** JSON profil lengkap santri tampil beserta foto dan informasi wali kelas.
- **Hasil Aktual:** Melempar `yii\base\UnknownPropertyException` (HTTP 500).
- **Bukti Kode:** `backend/controllers/SantriController.php:1323,1349,1461`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-04` — Crash PostgreSQL di Sidebar untuk Role `admin_madin`, `admin_pondok`, `bendahara_madin`, `bendahara_pondok`
- **Modul:** Layout & Navigasi (`sidebar.php`)
- **Deskripsi:** `$idUnit = preg_replace('/[^0-9]/', '', $role)` menghasilkan string kosong `''` lalu dikirim ke `UnitPendidikan::findOne('')`. PostgreSQL menolak `WHERE id = ''` pada kolom integer.
- **Langkah Reproduksi:** Buat akun dengan role `admin_madin` / `admin_pondok` / `bendahara_madin` / `bendahara_pondok` lalu login ke backend.
- **Hasil yang Diharapkan:** Sidebar menampilkan nama unit Madin/Pondok dengan normal.
- **Hasil Aktual:** Crash SQL `Invalid text representation` pada setiap halaman backend.
- **Bukti Kode:** `backend/views/layouts/sidebar.php:68-75`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-05` — Pembuatan Akun Wali Santri Lewat Manajemen User Selalu Gagal
- **Modul:** Manajemen Pengguna (`UserController`)
- **Deskripsi:** Dropdown role di `_form.php` mengirim nilai `'wali_santri'` (dengan garis bawah), sedangkan `User::allowedRoles()` hanya menerima `'walisantri'` (tanpa garis bawah).
- **Langkah Reproduksi:** Login SuperAdmin → *Manajemen Pengguna* → *Tambah User* → pilih role *Wali Santri* → Simpan.
- **Hasil yang Diharapkan:** Akun Wali Santri berhasil dibuat.
- **Hasil Aktual:** Validasi selalu gagal dengan pesan `"Role pengguna tidak valid."`
- **Bukti Kode:** `backend/views/user/_form.php:89` vs `common/models/User.php:54`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-06` — Crash PostgreSQL 500 pada Filter Bulan Dashboard Kantin & Monitoring Guru
- **Modul:** Kantin POS & Monitoring Absensi
- **Deskripsi:** Query menggunakan operator `LIKE` langsung pada kolom bertipe `timestamp` / `date` di PostgreSQL (`['like', 'created_at', ...]`, `['like', 'tanggal', ...]`, `['like', 'waktu_scan', ...]`).
- **Langkah Reproduksi:** Buka `/riwayat-uang-saku/dashboard` dan pilih filter bulan, atau buka `/sesi-absensi/monitoring-guru` saat ada kelas aktif.
- **Hasil yang Diharapkan:** Grafik & data terfilter sesuai bulan/hari yang dipilih.
- **Hasil Aktual:** Fatal error `SQLSTATE[42883]: operator does not exist: timestamp without time zone ~~ unknown`.
- **Bukti Kode:** `backend/views/riwayat-uang-saku/dashboard.php:100,113,261`, `backend/views/sesi-absensi/monitoring-guru.php:147`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-07` — Crash Instansiasi Model Non-Eksisten (`Prestasi` & `CatatanWali`)
- **Modul:** Akademik & Rapor (`SesiAbsensiController`)
- **Deskripsi:** `actionInputPrestasi()` memanggil `\common\models\Prestasi` dan `actionCatatanWaliMadin()` memanggil `\common\models\CatatanWali`, padahal kedua class tersebut tidak ada di codebase.
- **Langkah Reproduksi:** Panggil endpoint `/sesi-absensi/input-prestasi` atau `/sesi-absensi/catatan-wali-madin`.
- **Hasil yang Diharapkan:** Menyimpan prestasi / catatan wali kelas madin.
- **Hasil Aktual:** PHP Fatal Error `Class not found`.
- **Bukti Kode:** `backend/controllers/SesiAbsensiController.php:2360,2381`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-08` — Duplikasi Data Presensi Terjadi di Database Live (27 Pasang Duplikat) & Race Condition Scan
- **Modul:** Absensi Santri & Database (`presensi`)
- **Deskripsi:** Tabel `presensi` tidak memiliki `UNIQUE INDEX` pada `(sesi_id, santri_id)` (hanya index non-unik), seluruh handler scan melakukan `SELECT` lalu `INSERT` tanpa transaksi/lock, dan `scan-kelas.php` tidak mengunci tombol saat scan cepat.
- **Langkah Reproduksi:** Pindai barcode santri 2x cepat atau bersamaan dari 2 perangkat di dapur/kelas.
- **Hasil yang Diharapkan:** Hanya 1 record presensi per sesi per santri.
- **Hasil Aktual:** **Hasil query `SELECT` pada DB live menemukan 27 pasang `(sesi_id, santri_id)` duplikat** (contoh: `sesi_id=65, santri_id=17` tercatat 2x; `sesi_id=64, santri_id=26` tercatat 2x).
- **Bukti Kode & DB:** Live DB check `[presensi_duplicates_per_sesi] count=27`; `console/migrations/m261122_120000:118`; `SesiAbsensiController.php:738-804`; `PortalAbsensiService.php:653-699,838-872,1021-1055`.
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-09` — `actionTandaiManual` Menimpa Presensi Hari Sebelumnya & Mengizinkan IDOR/Injeksi Status
- **Modul:** Absensi Santri (`SesiAbsensiController`)
- **Deskripsi:** Pencarian `Presensi::find()->where(['sesi_id' => ..., 'santri_id' => ...])->one()` tidak memfilter `waktu_scan` untuk tanggal hari ini. Pada sesi berulang (`tanggal = null`), edit manual hari ini akan menimpa record kemarin/minggu lalu. Selain itu `$status` tidak divalidasi dan `$santri_id` tidak dicek apakah anggota kelas sesi tersebut.
- **Langkah Reproduksi:** Pada sesi KBM/Makan berulang yang memiliki data hari kemarin, petugas klik *Tandai Manual* (`S`/`I`) hari ini.
- **Hasil yang Diharapkan:** Membuat/memperbarui baris presensi untuk tanggal hari ini saja, khusus santri anggota sesi, dengan audit log.
- **Hasil Aktual:** Baris lama hari sebelumnya tertimpa.
- **Bukti Kode:** `backend/controllers/SesiAbsensiController.php:1766-1789`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-10` — Korupsi Semantik Foreign Key `kantin_id` (Omzet Rp 0 & Kantin Bisa Terhapus)
- **Modul:** Kantin Cashless POS (`RiwayatUangSakuController`, `Kantin`, `KantinController`)
- **Deskripsi:** POS menyimpan `Yii::$app->user->id` (ID akun kasir) ke kolom `riwayat_uang_saku.kantin_id`, sementara seluruh kalkulasi omzet, jumlah transaksi, riwayat kantin, dan validasi hapus pada `Kantin` / `KantinController` mencari `kantin_id = kantin.id` (PK tabel `kantin`, bukan `kantin.user_id`).
- **Langkah Reproduksi:** Kasir memproses transaksi di POS → Admin membuka `/kantin/index` atau `/kantin/view`.
- **Hasil yang Diharapkan:** Omzet dan riwayat transaksi kantin kasir tersebut bertambah akurat dan kantin tidak bisa dihapus jika punya transaksi.
- **Hasil Aktual:** Omzet tampil Rp 0 (atau tertukar masuk ke kantin lain yang `id`-nya kebetulan sama dengan `user.id`), dan kantin dengan transaksi nyata tetap bisa dihapus permanen.
- **Bukti Kode:** `backend/controllers/RiwayatUangSakuController.php:293` vs `common/models/Kantin.php:146,162,217`, `common/models/RiwayatUangSaku.php:84`, `backend/controllers/KantinController.php:336`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-11` — Santri Baru Terkunci Permanen di Kantin POS (PIN Acak Dibuang, UI Klaim `123456`)
- **Modul:** Data Santri & Cashless POS
- **Deskripsi:** `SantriController::actionCreate()` meng-generate PIN 6 digit acak via `random_int(100000, 999999)` lalu langsung meng-hash-nya tanpa pernah menampilkan atau mengirim ke wali/admin. Sementara `santri/view.php` tetap menginformasikan PIN default adalah `123456`.
- **Langkah Reproduksi:** Tambah santri baru → santri mencoba jajan di Kantin POS menggunakan PIN `123456`.
- **Hasil yang Diharapkan:** PIN awal terdistribusi aman (atau wajib diset saat aktivasi kartu) dan sesuai informasi UI.
- **Hasil Aktual:** PIN selalu ditolak hingga akun terkunci 5 menit (rate limit) dan harus direset manual oleh Admin (Bendahara pun mendapat 403).
- **Bukti Kode:** `backend/controllers/SantriController.php:187` vs `backend/views/santri/view.php:650`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-12` — Kebocoran Data Keuangan Global Yayasan ke Bendahara Unit 4/5/6 & `bendahara_pondok`
- **Modul:** Dashboard Keuangan & Laporan Keuangan
- **Deskripsi:** `dashboard-bendahara.php` hanya memetakan string `MADIN`, `MTS`, dan `MA`. Untuk Unit 4 (PAUD), Unit 5 (MI), Unit 6 (Kuliah), dan `bendahara_pondok`, variabel `$unitFilterDb` kosong `''`, sehingga filter `if ($unitFilterDb)` dilewati dan query BOS/Eksternal, Distribusi Dana, dan Pengeluaran menampilkan **total Global Yayasan**. Selain itu `strpos($namaUnitDB, 'MA')` salah mencocokkan `'MADRASAH IBTIDAIYAH'` sebagai `'MA'`, dan `LaporanKeuanganController` tidak mendukung Unit 4/5/6 sama sekali.
- **Langkah Reproduksi:** Login sebagai `bendahara_4`, `bendahara_5`, `bendahara_6`, atau `bendahara_pondok` → buka Dashboard Keuangan (`/site/index`).
- **Hasil yang Diharapkan:** Hanya menampilkan arus kas unit masing-masing.
- **Hasil Aktual:** Menampilkan total pemasukan eksternal, distribusi, dan pengeluaran seluruh yayasan.
- **Bukti Kode:** `backend/views/site/dashboard-bendahara.php:16-73,136-145`, `backend/controllers/LaporanKeuanganController.php:153-226,278-315`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-13` — Distorsi Akuntansi Serius: Double-Count Gaji, Dana Titipan Dihitung Aset, & Top-Up Masuk SPP Sekolah
- **Modul:** Keuangan, Penggajian & Dashboard Pengasuh
- **Deskripsi:**
  1. `PenggajianController::actionCreate:185-211` mencatat gaji ke `penggajian` **DAN** `pengeluaran_kas`, lalu `SiteController::actionPengasuh:1218-1223` menjumlahkan keduanya (**gaji terhitung 200%**).
  2. Top-Up uang saku santri (dana titipan/liabilitas) dijumlahkan ke `$totalAsetBersih` / `$kekayaanBersihYayasan` dan dapat ditarik ganda ke `Madin` maupun `Kantin` (`LaporanKeuanganController.php:292-310`).
  3. Filter PostgreSQL case-sensitive `['like', 'tagihan.jenis_tagihan', 'TOP']` / `'SAKU'` gagal menangkap `'Top-Up Uang Saku'`, sehingga uang saku santri MTs/MA **salah dibukukan sebagai pemasukan SPP sekolah MTs/MA**.
- **Bukti Kode:** `backend/controllers/SiteController.php:1218-1223`, `backend/views/site/dashboard-bendahara.php:59-82`, `backend/views/laporan-keuangan/index.php:30-75`, `backend/controllers/LaporanKeuanganController.php:292-310`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-14` — Double Billing Massal SPP & Overpayment / Double Top-Up Lintas Order Midtrans
- **Modul:** Tagihan & Payment Gateway
- **Deskripsi:**
  1. `TagihanController::actionGenerateMassal:898-928` melakukan `batchInsert` tanpa pengecekan duplikat `(santri_id, jenis_tagihan)` dan tanpa unique index; default `'all'` menagih siswa Laju untuk biaya Pondok.
  2. Jika wali mengklik "Bayar" 2x dan melunasi Order #1 yang gagal di-cancel di Midtrans sekaligus Order #2, `WebhookController.php:122-174` hanya mengecek status per `order_id` tanpa mengunci `tagihan`, mengakibatkan **overpayment dan saldo Top-Up bertambah 2x**.
- **Bukti Kode:** `backend/controllers/TagihanController.php:448-462,567-574,847-928`, `backend/controllers/WebhookController.php:122-174`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-15` — Nilai Rapor Lintas Tahun Ajaran Bercampur & Validasi Rentang Nilai (`-50`/`999`) Dilewati
- **Modul:** Penilaian & Rapor (`RaporController`, `SantriController`, `SesiAbsensiController`, `NilaiController`)
- **Deskripsi:**
  1. `RaporController::prepareRaporData:355-360,398-408` tidak memfilter `pengampu.tahun_akademik_id` (nilai tahun lalu ikut tercetak dan masuk perhitungan ranking). `SantriController::actionCetakRapor`/`KelolaRapor`/`CetakRaporKemenag` tidak memfilter `tahun_akademik_id` maupun `semester`.
  2. `SantriController::actionRaporMadin` menyimpan nilai Madin sebagai kolom datar pada tabel `santri` (tertimpa semester berikutnya).
  3. `SesiAbsensiController::actionInputNilai:2156` dan `SantriController::actionRaporMadin:925` menggunakan `save(false)` sehingga nilai `-50` atau `999` lolos masuk DB.
  4. `NilaiController` tidak mengecek `santri_id` masuk ke kelas `pengampu`; guru Madin mana pun bisa menimpa nilai Madin semua santri (`canGuruAccessSantri:498-502`).
- **Bukti Kode:** `backend/controllers/RaporController.php:355-408`, `backend/controllers/SantriController.php:498-502,788-925`, `backend/controllers/SesiAbsensiController.php:2141-2156`, `backend/controllers/NilaiController.php:70-145`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-16` — `ON DELETE CASCADE` Berbahaya pada Tabel Master Menghapus Data Historis Massal
- **Modul:** Database Schema (`unit_pendidikan`, `guru`, `tahun_akademik`, `kelas`, `mata_pelajaran`, `tagihan`)
- **Deskripsi:** Meskipun controller menangkap `IntegrityException`, skema PostgreSQL memasang `ON DELETE CASCADE` pada FK utama (`santri.unit_id`, `kelas.guru_id`, `kelas.tahun_akademik_id`, `pengampu.*`, `nilai.*`, `presensi.*`, `pembayaran.tagihan_id`). Menghapus 1 wali kelas (`guru`) secara diam-diam **menghapus seluruh kelas, jadwal, nilai, dan presensi kelas tersebut** tanpa melempar `IntegrityException`.
- **Bukti DB & SQL:** Inspeksi `information_schema.referential_constraints` live + `common/data/tenant_schema_template.sql:4905-5139`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-17` — Botleneck N+1 Mematikan & OOM di Halaman Tagihan & Kasir Manual
- **Modul:** Keuangan (`tagihan/index`, `pembayaran/_form`)
- **Deskripsi:** `backend/views/tagihan/index.php:40-67` memuat **seluruh tabel `tagihan` tanpa paginasi** (`->all()`) lalu menjalankan 2 query `SUM()` per baris (`getTotalTerbayar()`, `getSisaTagihan()`). Pada 500 santri × 24 bulan (12.000 tagihan) = **24.000+ query SQL + PHP Out-of-Memory crash** setiap kali halaman dibuka. Hal serupa terjadi pada `backend/views/pembayaran/_form.php:72-93`.
- **Bukti Kode:** `backend/views/tagihan/index.php:40-67,309-340`, `backend/views/pembayaran/_form.php:72-93`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-18` — Dashboard Admin Madin (`admin_3`) Menampilkan KPI 0 / Salah
- **Modul:** Dashboard (`SiteController::actionIndex`)
- **Deskripsi:** Meskipun santri Madin/Pondok terdaftar di `unit_id = 1/2/NULL` (bukan `unit_id = 3`), `SiteController::actionIndex()` tetap memfilter `unit_id = 3` untuk total santri, gender, mukim, tagihan, pembayaran, uang saku, jajan kantin, izin pulang, pelanggaran, sakit, haid, sambangan, dan PPDB.
- **Bukti Kode:** `backend/controllers/SiteController.php:116-374,454-458`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-19` — Lockout `403 Forbidden` pada Liburan Global untuk Petugas Keamanan, Asrama & Admin Madin
- **Modul:** Presensi Liburan (`PeriodeLiburController`)
- **Deskripsi:** SuperAdmin membuat liburan global dengan `kategori='semua', unit_id=null` (`:210`), namun `findModel()` (`:721-741`) mewajibkan `unit_id` cocok sehingga `keamanan`, `petugas_asrama`, dan `admin_3` terkena **403 Forbidden** dan tidak dapat membuka scanner pulang/kembali.
- **Bukti Kode:** `backend/controllers/PeriodeLiburController.php:210,721-741`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-20` — Pembajakan Data Santri Formal di Kenaikan Kelas (`jenis_kelas_post` Tampering)
- **Modul:** Kenaikan Kelas (`SantriController::actionKenaikanKelas`)
- **Deskripsi:** Nilai POST `jenis_kelas_post` tidak dibatasi sesuai role. `admin_3` (Madin) dapat mengirim `jenis_kelas_post=formal` dengan kelas Madin lalu menimpa `santri.unit_id = 3` & `kelas_id` pada santri MTs/MA.
- **Bukti Kode:** `backend/controllers/SantriController.php:612,649-667`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-21` — Isolasi Multi-Tenant Frontend Dapat Dilewati di Produksi + Skema Provisioning Usang
- **Modul:** SaaS Multi-Tenant (`frontend/SiteController`, `TenantProvisioner`)
- **Deskripsi:**
  1. `frontend/controllers/SiteController.php:80-86,154-158` memproses `?tenant=` / `?code=` tanpa cek `YII_ENV_DEV` dan tanpa menolak tenant `suspended`/`terminated`.
  2. `common/data/tenant_schema_template.sql` belum memuat tabel `kelanjutan_pendidikan`, `santri_riwayat_pendidikan`, serta kolom `tahun_masuk_sekolah` — sehingga tenant SaaS baru akan langsung crash.
  3. Migrasi `m261122_120000:60-88` berbeda kolom dengan model `Dapur` (`kapasitas_porsi`) dan `TingkatanQuran` (`warna_badge`).
- **Bukti Kode:** `frontend/controllers/SiteController.php:80-86,154-158`, `common/components/tenant/TenantProvisioner.php:168-179`, `console/migrations/m261122_120000_audit_security_and_schema_hardening.php:60-88`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-22` — Portal Wali Santri Rusak untuk Keluarga Multi-Anak (Kunci 1 Anak & Salah Sasaran Top-Up)
- **Modul:** Portal Wali Santri (`WalisantriController`, `TagihanController`, `Santri`)
- **Deskripsi:** `Santri::findByUser()` memakai `->one()` tanpa child-switcher, dan form `topup-langsung` di `portal-wali.php:132-152` tidak mengirim input tersembunyi `santri_id`, sehingga Top-Up dapat masuk ke anak yang salah.
- **Bukti Kode:** `common/models/Santri.php:818-839`, `backend/views/tagihan/portal-wali.php:132-152`, `backend/controllers/TagihanController.php:1316`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-23` — SuperAdmin Terakhir Dapat Mengunci Diri Sendiri (`actionUpdate`)
- **Modul:** Manajemen Pengguna (`UserController`)
- **Deskripsi:** `actionUpdate()` tidak melarang SuperAdmin mengubah rolenya sendiri atau menonaktifkan akun SuperAdmin aktif terakhir di sistem.
- **Bukti Kode:** `backend/controllers/UserController.php:118-166`
- **Tingkat Keparahan:** **CRITICAL**

#### `AUD-CRIT-24` — Eksposur File Sensitif, SQL Dump, PII & 35+ Script Debug di Root Proyek / Webroot
- **Modul:** Infrastruktur & Kebersihan Repositori
- **Deskripsi:** Di root proyek terdapat `.env` berisi kredensial aktif, 2 file dump SQL (`pesantren_baru.sql`, `pesantren_baru_pgsql.sql` masing-masing 2,08 MB), spreadsheet PII santri (`data_santri.xlsx` 1,45 MB), 35+ script `scratch_*.php`/`web_inspect.php`/`set_sedang_pulang.php`, `scratch/auth_cookie.txt`, serta `backend/web/index-test.php` & `frontend/web/index-test.php`. Keamanan file-file ini bergantung 100% pada `.htaccess` Apache (langsung terbuka jika deploy ke Nginx/IIS atau `AllowOverride None`).
- **Bukti:** Hasil inspeksi direktori root, `backend/web/`, `frontend/web/`, dan `scratch/`.
- **Tingkat Keparahan:** **CRITICAL**

---

### II. Ringkasan Temuan HIGH (27 Temuan Terverifikasi)

| ID | Modul | Ringkasan Masalah & Bukti Kode |
|---|---|---|
| `AUD-HIGH-01` | Midtrans Sync | `TagihanController::actionCekStatus:676-680` langsung `break` pada cicilan #1 yang `Success` → tidak pernah sinkron cicilan #2 dan salah melapor LUNAS. |
| `AUD-HIGH-02` | Struk Tagihan | QR pada `cetak-struk.php:22-27` mengarah ke `GET tagihan/cek-status`, padahal `TagihanController:62` hanya menerima `POST` → selalu **405 Method Not Allowed** + salt hardcoded `'SIAKAD_PESANTREN_KEY_2026'`. |
| `AUD-HIGH-03` | Tagihan / Pembayaran | Hapus/ubah tagihan `Cicilan` & edit/hapus `Pembayaran` (`TagihanController:308-348,1376`; `PembayaranController:273-412`) merusak konsistensi status lunas & buku besar `riwayat_uang_saku`. |
| `AUD-HIGH-04` | Kantin / Bank Mini | Tidak ada proteksi double-click / idempotency token di `checkout.php:73` & `bank-mini/index.php:134` → klik ganda memotong saldo santri 2x. |
| `AUD-HIGH-05` | PIN E-Money | Bendahara Pusat & Bendahara Madin terkena **403** saat mencoba reset PIN santri (`SantriController:39-60,865-898`); tidak ada audit log reset PIN. |
| `AUD-HIGH-06` | Keuangan (`Cicilan`) | Pembayaran parsial (`Cicilan`) tidak terhitung di kartu Pemasukan maupun Piutang/Tunggakan pada `dashboard-bendahara.php:92-93`, `SiteController.php:219-220`, dan `LaporanKeuanganController.php:440`. |
| `AUD-HIGH-07` | Penggajian | Tidak mencegah slip gaji ganda `(guru_id, bulan_gaji, kategori_unit)`; race condition `no_reff`; hapus dari `pengeluaran_kas` meninggalkan slip yatim; total di `penggajian/index.php:70` hanya menjumlah halaman aktif. |
| `AUD-HIGH-08` | PPDB → Santri | `PendaftaranPpdb::salinBerkasKeSantri:225-246` tidak membaca `@privateStorage/berkas_ppdb` & `berkas_foto` tidak disalin ke `@backend/web/uploads/santri/` → foto & seluruh berkas santri baru 404. |
| `AUD-HIGH-09` | PPDB Validation | Tidak ada cek duplikat NIK/NISN (`PendaftaranPpdb.php:74-97`); race condition `no_pendaftaran`; `actionTerima` melewati batas kuota SaaS; password akun wali baru tidak pernah dikirim/ditampilkan. |
| `AUD-HIGH-10` | Multi-Tenant Storage | `@tenantUploads` tidak dipakai di controller manapun (`SecurityHelper.php:132-140`, `TenantManager.php:267-272`); `unit_id = 3` dan branding "Darul Hikmah Kyai Abdan" di-hardcode di 20+ lokasi. |
| `AUD-HIGH-11` | Role & Sidebar | Role `uks`, `kesehatan`, `kepala*`, `bendahara` tidak dikenali di `sidebar.php:12-28` / `SiteController.php:88-97` → dilempar ke Wali Santri; `santri/view.php:19` melewatkan `'admin'` & `'superadmin'`. |
| `AUD-HIGH-12` | User Management | Tidak ada kontrol `status` (nonaktifkan user) di `user/_form.php`; `actionGenerateSantri:250-281` membuang seluruh password acak; belum ada fitur Bulk Import Excel Santri/Guru. |
| `AUD-HIGH-13` | Kelanjutan Pendidikan | `markSantriAsGraduatedAlumni:656` menonaktifkan `status_aktif=0` secara global (merusak akses pondok bagi santri lulus sekolah formal yang masih mukim); `admin_3` melihat 0 santri di halaman ini; `kelas_santri` Madin lama tidak dibersihkan. |
| `AUD-HIGH-14` | Absensi & Auto-Alpa | Jamaah/Makan/Rutinan tidak pernah Auto-Alpa (`bolos_jamaah` selalu 0); guru ditandai `Kosong` pada hari libur resmi (`SesiAbsensiController:2647`); mekanisme auto-close bergantung traffic web (gagal untuk sesi malam/lewat tengah malam). |
| `AUD-HIGH-15` | Absensi Offline | Zero offline scan queue (`localStorage`/`IndexedDB`) saat internet mati; kamera `html5-qrcode` bergantung CDN `unpkg.com`; scan yang gagal langsung menghapus input barcode. |
| `AUD-HIGH-16` | Absensi GPS Guru | GPS mudah dipalsukan (tanpa cek akurasi/selfie); Check-Out (`jam_pulang`) tidak ada; guru Madin Malam (`Malam Sabtu`, `Jum'at`, `Ahad`) terkunci karena `LOWER(hari) = LOWER(:hari)`; bug duplikat jika `jam_masuk` NULL. |
| `AUD-HIGH-17` | Kamar Asrama | `KamarController::actionAssignSantri:147-178` tidak memvalidasi `kapasitas`, `jenis_kelamin`, maupun `status_aktif`; `petugas_asrama` bisa menghapus data kamar. |
| `AUD-HIGH-18` | Santri Pulang & Haid | `SantriPulang` mengizinkan 2 izin pulang aktif bersamaan; `SantriHaid` menyuntik status `'I'` ke sesi **Jamaah Putra**; `keamanan`/`petugas_asrama` bisa hard-delete data izin/pelanggaran/sakit/haid/dapur. |
| `AUD-HIGH-19` | Pelanggaran & Pengasuh | Tidak ada akumulasi poin & eskalasi otomatis ke Pengasuh; `PengasuhAccessFilter:31-64` memblokir `pengasuh` dari `/pelanggaran-santri/*` dan 10 modul lain yang secara eksplisit mengizinkannya. |
| `AUD-HIGH-20` | Periode Libur | Menyertakan siswa Non-Mukim dalam target pulang/kembali (`PeriodeLibur.php:383`); tidak ada kamera QR scanner di `scan-pulang`/`scan-kembali`; focus-hijack tiap 2 detik merusak UX HP. |
| `AUD-HIGH-21` | Portal Wali AuthZ | `TagihanController::isSantriOwnedByWali:168-184` masih menyisakan fallback pencocokan `nis`/`no_telepon_wali` terhadap `username` (berbeda dari hardening `CRIT-02` di `Santri::findByUser`). |
| `AUD-HIGH-22` | Surat Izin Wali | `WalisantriController::actionCetakIzinPulang:191-224` mengizinkan wali mencetak "Surat Izin Pulang Liburan" bertanda tangan digital sistem **kapan saja** tanpa cek `PeriodeLibur` atau persetujuan `SantriPulang`. |
| `AUD-HIGH-23` | AI Assistant AuthZ | `AiAccessPolicy.php:212-218` memberi `pengasuh` 5 tool tulis operasional (`can_write_operational = true`), melewati kebijakan read-only di `PengasuhAccessFilter`. |
| `AUD-HIGH-24` | AI Assistant Leak | `AiToolRegistry.php:1038-1056` memakai `ILIKE '%MA%'` / `'%MI%'` pada `kategori_unit` → mencocokkan `Madin`, `Asrama`, `Bank Mini`, `Admin`, membocorkan laporan keuangan lintas unit ke admin/bendahara MA & MI. |
| `AUD-HIGH-25` | Chat Staf | `ChatController::actionGetMessages:229,245` menggunakan `ORDER BY id ASC LIMIT 100` → setelah percakapan mencapai 100 pesan, **semua pesan baru hilang dan tidak pernah tampil**! |
| `AUD-HIGH-26` | Performa & WA Sync | `SesiAbsensiController:2620,2697` memanggil Fonnte WA secara sinkron di dalam loop auto-close (risiko freeze PHP 225 detik); `rapor/cetak-masal` $O(N^2)$ (1.600+ query); `monitoring-guru` 400+ query; `frontend/SiteController` 250–300 N+1 + cURL blocking ke `http://localhost/wp-pesantren`. |
| `AUD-HIGH-27` | Cross-Unit FK & Scan | `KelasController` & `PengampuController` tidak memvalidasi kepemilikan unit untuk FK POST (`guru_id`, `kelas_id`, `mata_pelajaran_id`); `SesiAbsensiController::actionRekap:1913` tidak memfilter `queryPesantren` bagi `admin_1`/`admin_2`; `PortalAbsensiService:467` melewatkan santri izin pulang yang sudah terlambat (`overdue`). |

### III. Ringkasan Temuan MEDIUM & LOW Utama
- **Concurrency & Integritas:** Zero optimistic locking di seluruh model (`MEDIUM`); `PengampuController::actionUpdate` tidak sinkron ke `SesiAbsensi` (`MEDIUM`); `TahunAkademik` tanpa unique `(unit_id, nama_tahun, semester)` dan tanpa auto-nonaktif semester lama (`MEDIUM`); `PendaftaranPpdbController::actionDelete` menghapus file fisik sebelum DB delete (`MEDIUM`); `token_daftar_ulang` tanpa masa berlaku & rate limit (`MEDIUM`); `SantriPulang` KPI `terlambat` tercampur dengan `sudah_kembali` (`MEDIUM`).
- **Keamanan & Akses:** CSP `web-security.php:100` memuat `'unsafe-inline' 'unsafe-eval'` (`MEDIUM`); PDF pengumuman internal `guru` di `@backend/web/uploads/pengumuman/` tidak diblokir `.htaccess` (`MEDIUM`); `AiAssistantController:202` mengembalikan raw exception message (`MEDIUM`); `AiApprovalService:55` fallback HMAC key hardcoded (`MEDIUM`); `PesanPengaduanController` tanpa isolasi unit (`MEDIUM`); `AgendaController:222` tampilkan tombol Edit/Hapus ke guru/bendahara yang berujung 403 (`MEDIUM`).
- **Fungsional & UI Minor:** `bank-mini/index.php:164-184` menampilkan tag HTML `<b>`/`<br>` mentah di SweetAlert (`MEDIUM`); tombol Delete di `riwayat-uang-saku/index.php:128` selalu berujung 403 (`MEDIUM`); `chat/index.php:307` selalu menampilkan centang dua & double-encode nama (`LOW`); `navbar.php:39` menampilkan `"Pengguna"` untuk role `'walisantri'` (`LOW`); `user/_form.php:121` placeholder `"Minimal 6 Karakter"` padahal validasi 8 karakter (`LOW`).

---

## E. SECURITY REPORT

| Area Keamanan | Status Saat Ini | Celah Terverifikasi & Bukti | Dampak & Risiko |
|---|---|---|---|
| **Autentikasi & Session** | **Perhatian (MEDIUM)** | Cookie `httpOnly` & `sameSite` baik, namun `enableAutoLogin` rusak karena `TenantAccessGuard.php:196` & `User.php:333`. Tidak ada kebijakan kompleksitas password; `actionResendVerificationEmail` (`frontend/SiteController.php:426`) tanpa rate limit & membocorkan keberadaan email. | User terpaksa login ulang terus-menerus; potensi enumerasi akun publik. **Risiko: MEDIUM** |
| **Otorisasi & RBAC** | **RENTAN (CRITICAL)** | (1) `dashboard-bendahara.php:50-73` membocorkan data finansial global ke bendahara Unit 4/5/6 & `bendahara_pondok`. (2) `SantriController::actionKenaikanKelas:612` rentan manipulasi `jenis_kelas_post` (`admin_3` bisa membajak santri formal). (3) `UserController::actionUpdate` memungkinkan lockout SuperAdmin terakhir. (4) `AiAccessPolicy:212` memberi akses tulis operasional ke `pengasuh`. (5) `AiToolRegistry:1038` membocorkan keuangan lintas unit via `ILIKE '%MA%'`/`'%MI%'`. (6) `PortalAbsensiController:41` mengizinkan petugas dapur/keamanan mengubah jadwal global pesantren. (7) `PengumumanController:260` menaruh lampiran internal di direktori publik. | Eskalasi hak akses, kebocoran rahasia keuangan antar-unit, dan modifikasi data tak sah. **Risiko: CRITICAL** |
| **Isolasi Multi-Tenant** | **RENTAN (CRITICAL)** | `frontend/controllers/SiteController.php:80-86,154-158` mengizinkan perpindahan tenant via `?tenant=`/`?code=` di produksi tanpa cek status `suspended`/`terminated`. Seluruh file upload lintas tenant bercampur di `@privateStorage` & `@backend/web/uploads`. | Kebocoran data & dokumen antar lembaga/tenant SaaS. **Risiko: CRITICAL** |
| **IDOR & Direct URL** | **Sebagian Rentan (HIGH)** | `findModel()` di 8 controller master sudah baik, namun celah IDOR masih terbuka di: `NilaiController` (input nilai untuk santri kelas lain), `SesiAbsensiController::actionTandaiManual` (santri lintas kelas), `SantriController::actionRaporMadin` (lintas santri pondok), `TagihanController::isSantriOwnedByWali` (fallback `nis`/`no_telepon_wali`), `PesanPengaduanController` (lintas unit), dan `KelasController`/`PengampuController` (referensi FK unit lain). | Manipulasi nilai/absensi lintas kelas & akses data anak lain pada tabrakan nomor HP/NIS. **Risiko: HIGH** |
| **SQLi, XSS & CSRF** | **Relatif Baik (MEDIUM)** | Query umumnya terparameterisasi; output sebagian besar memakai `Html::encode`/`Json::htmlEncode`. Residual: CSP mengizinkan `'unsafe-inline' 'unsafe-eval'` (`web-security.php:100`); `cetak-izin-pulang.php:228` & `portal-wali.php:44` mencetak URL gambar tanpa encode; `absensi/check-in.php:506` mengirim `_csrf` alih-alih `_csrf-backend`. | Pertahanan berlapis XSS melemah; potensi kegagalan CSRF jika header jQuery tidak terkirim. **Risiko: MEDIUM** |
| **File Upload & Kebersihan Repo** | **RENTAN (CRITICAL)** | Validasi MIME/ekstensi pada `SecurityHelper::validateUpload()` sudah baik, namun: (1) `.env` aktif, dump SQL 4 MB, PII `data_santri.xlsx`, `scratch/auth_cookie.txt`, 35+ script debug root, dan `index-test.php` berada di workspace/webroot. (2) `PendaftaranPpdb::salinBerkasKeSantri` masih menyalin berkas sensitif ke direktori publik legacy. | Kompromi penuh database, kunci API, dan kebocoran massal NIK/KK/Akta santri jika web server salah konfigurasi. **Risiko: CRITICAL** |
| **Integritas API & Webhook** | **Sebagian Rentan (CRITICAL)** | Signature SHA-512 Midtrans & replay `order_id` sama sudah aman, tetapi transaksi lintas `order_id` tidak mengunci `tagihan` (double credit Top-Up) dan `refund`/`chargeback` diabaikan. `AiAssistantController:202` membocorkan pesan error mentah. | Kerugian finansial langsung dari saldo ganda & ketidaksesuaian rekonsiliasi bank. **Risiko: CRITICAL** |

---

## F. DATABASE & PERFORMANCE AUDIT REPORT (TAHAP 5 & 7)

### 1. Hasil Audit Database Live (PostgreSQL 18.6 — `SELECT` Only)
- **Total Tabel:** `76` tabel (`public` schema). Seluruh tabel memiliki Primary Key (`0` tabel tanpa PK).
- **Anomali Data Live Ditemukan:**
  - `presensi_duplicates_per_sesi`: **27 pasang duplikat** `(sesi_id, santri_id)` sudah ada di database live!
  - Integritas lainnya yang bersih saat ini (0 anomali pada dataset uji 14 santri): duplikat NIS/NISN/barcode (`0`), saldo negatif (`0`), drift saldo vs `riwayat_uang_saku` (`0`), plaintext PIN (`0`), santri haid laki-laki (`0`), orphan `unit`/`kelas`/`kamar`/`dapur` (`0`).
- **Cacat Struktural Skema Database:**
  1. **Foreign Key `ON DELETE CASCADE` Berbahaya** pada `santri.unit_id`, `guru.unit_id`, `kelas.guru_id`, `kelas.tahun_akademik_id`, `kelas.unit_id`, `mata_pelajaran.unit_id`, `pengampu.*`, `nilai.*`, `presensi.*`, `pembayaran.tagihan_id` → risiko kehilangan data berantai.
  2. **68+ Kolom `_id` Aplikasi Tanpa Foreign Key** (dari total 86 termasuk `wp_*`), termasuk tabel kritikal: `tagihan.santri_id`, `riwayat_uang_saku.santri_id`, `riwayat_uang_saku.kantin_id`, `penggajian.guru_id`, `santri.kamar_id`, `santri.dapur_id`, `santri.kelas_madin_id`, `santri.user_id`, `kelas_santri.*`, `pendaftaran_ppdb.santri_id`, `santri_pulang.*`, `santri_sakit.*`, `santri_haid.*`, `absen_harian.guru_id`, `absen_mengajar.guru_id`.
  3. **64 Kolom `_id` Tanpa Index**, termasuk `santri.dapur_id`, `santri.kamar_id`, `santri.kelas_madin_id`, `pelanggaran_santri.santri_id`, `santri_pulang.unit_id`, `santri_pulang.kelas_id`, `pendaftaran_ppdb.santri_id`, `penggajian.guru_id`, `absen_harian.guru_id`, `absen_mengajar.guru_id`, `sesi_absensi.dapur_id`, ditambah tidak adanya composite index pada `pembayaran(tagihan_id, status_transaksi)`, `riwayat_uang_saku(santri_id, jenis_transaksi, created_at)`, dan `tagihan(status_tagihan, jatuh_tempo)`.
  4. **Unique Constraint Kritikal yang Hilang:** `presensi(sesi_id, santri_id, tanggal/sesi)`, `pembayaran(order_id)`, `absen_harian(guru_id, tanggal)`, `tagihan(santri_id, jenis_tagihan, periode)`, `tahun_akademik(unit_id, nama_tahun, semester)`.
  5. **Polusi Schema:** 12 tabel `wp_*` WordPress dan 2 tabel legacy (`siswa`, `absen_siswa`) bercampur di schema `public` yang sama.

### 2. Evaluasi Kesiapan Skala (500 Santri, Puluhan Staf, Ribuan Transaksi, Multi-Tahun)
- **Prediksi Bottleneck Utama:**
  - `tagihan/index.php`: 500 santri × 24 bulan = 12.000 baris → **24.000+ query SQL + OOM crash**.
  - `pembayaran/_form.php`: 3.000 tagihan belum lunas → **6.000+ query + DOM browser hang**.
  - `TagihanController::actionExportExcel`: 5.000 baris → **15.000+ N+1 query + OOM**.
  - `rapor/cetak-masal.php`: 200 santri → **1.600+ query ($O(N^2)$) + timeout**.
  - `monitoring-guru.php`: 80 sesi/hari → **400+ query per refresh**.
  - `PortalAbsensiService::syncSesiOtomatis`: dipanggil 2x setiap scan + tiap 15 detik di setiap terminal.
  - `ChatController` + `chat/index.php`: 150–200 query saat buka halaman + 2 request polling tiap 3,5 detik tanpa cek `document.hidden` → mengunci **PHP file session** saat dipakai 30+ staf bersamaan.
  - `SesiAbsensiController::autoTutupSesiKadaluarsa`: panggilan cURL WA sinkron 15 detik/kelas → **worker timeout 504**.
  - `frontend/SiteController`: 250–300 N+1 query berita + blocking cURL ke `localhost/wp-pesantren`.
- **Pengujian yang Belum Dapat Dilakukan (`NOT TESTED`):**
  - *Load / Stress Testing* (k6 / JMeter) dengan 50–100 pengguna konkuren (scan antre makan 500 santri dalam 15 menit, checkout kantin paralel, puncak login wali saat pengumuman rapor/tagihan).
  - *Soak Testing* dengan dataset sintetis 500 santri × 5 tahun (~500.000 baris `presensi`, ~30.000 `tagihan`, ~100.000 `riwayat_uang_saku`) pada staging DB terpisah.
  - *Failover Testing* saat Fonnte / Midtrans / Gemini / internet pondok putus selama 30 menit.

---

## G. UX & OPERATIONAL REPORT (SUDUT PANDANG PENGGUNA NON-IT)

1. **Kantin & Gerbang Pondok (Petugas & Kasir dengan HP / Koneksi Tidak Stabil):**
   - Tidak ada mode offline pada scanner barcode (`scan-kelas`, `portal-absensi`, `periode-libur`). Saat Wi-Fi pondok berkedip di jam makan siang, antrean 500 santri langsung macet dan data scan hilang.
   - `scan-kelas.php:107` menyembunyikan input barcode di luar layar (`top:-9999px`) tanpa kotak ketik manual NIS untuk kartu barcode yang lecet/rusak di HP.
   - `periode-libur/scan-pulang.php` tidak punya tombol kamera HP dan mencuri fokus keyboard setiap 2 detik (`setInterval`).
   - Ketergantungan CDN eksternal (`unpkg.com`, Google Fonts, `ui-avatars.com`) membuat tampilan/scanner rusak saat koneksi lambat/intranet.
2. **Distribusi Akun & PIN Santri Baru:**
   - Baik saat menerima PPDB maupun *Generate Massal Akun Wali*, password acak langsung dibuang; saat menambah santri baru, PIN acak e-money langsung dibuang sementara layar menyebut `123456`. Staf TU non-IT akan sangat kebingungan dan terpaksa mereset ratusan akun satu per satu.
3. **Pekerjaan Manual Berulang untuk Staf TU:**
   - Belum ada **Import Excel/CSV massal** untuk Data Santri dan Guru (input 200 santri baru tahun ajaran baru harus satu per satu).
   - Belum ada **Check-Out GPS** guru dan guru Madin Malam tidak bisa absen karena format hari (`Malam Sabtu`, `Jum'at`).
   - Tidak ada **scanner kepulangan izin santri** (`SantriPulang`) di Pos Kamtib; petugas harus mencari nama santri secara manual di tabel.
4. **Kejelasan Pesan Error & Navigasi:**
   - Tombol yang tampil namun menghasilkan `403 Forbidden` (hapus di `riwayat-uang-saku`, Edit/Hapus di `agenda` untuk guru, menu Chat/Pengaduan untuk `editor_web`, reset PIN untuk bendahara).
   - SweetAlert di Bank Mini mencetak kode HTML mentah `<b>...</b><br>`.
   - Form PPDB publik tidak menampilkan detail field yang gagal validasi (misal kewajiban mondok jenjang MA).
   - Wali santri dengan >1 anak tidak memiliki pilihan ganti anak, dan tabel di HP terjebak *nested scroll* (`max-height: 420px`).

---

## H. MISSING FEATURES REPORT

### 1. Fitur Wajib (Harus Ada Sebelum Operasional Nyata)
1. **Unique Constraint & Idempotency Transaksi Kritis** (`presensi`, `pembayaran`, `tagihan`, `absen_harian`, tombol POS/Bank Mini) — mencegah data ganda & kerugian finansial.
2. **Isolasi Multi-Tahun & Semester pada Rapor & Nilai** (`tahun_akademik_id` & `semester` wajib di seluruh query rapor + migrasi nilai Madin dari kolom datar `santri` ke tabel terstruktur per semester) — mencegah kehancuran rapor di tahun ke-2.
3. **Distribusi Kredensial Awal (Password Wali & PIN Uang Saku)** — tampilan sekali-lihat / cetak slip / kirim WA otomatis + izin reset PIN bagi Bendahara & ganti PIN mandiri bagi Wali Santri.
4. **Dukungan Multi-Anak di Portal Wali Santri** — selector anak pada satu akun wali + penyertaan `santri_id` eksplisit pada seluruh form pembayaran/top-up.
5. **Console Cron Job (`console/controllers/`)** — untuk Auto-Open, Auto-Close, Auto-Alpa (termasuk Jamaah/Makan dengan pengecualian `PeriodeLibur`), dan antrean pengiriman WA asinkron agar tidak memblokir HTTP worker.
6. **Pemisahan Pembukuan Dana Amanah (Uang Saku Santri) vs Kas Yayasan + Dukungan Dinamis Semua Unit (Unit 4/5/6 dst.)** — agar neraca dan laporan keuangan akurat dan terisolasi per unit.
7. **Bulk Import Excel/CSV Santri & Guru** — kebutuhan operasional mutlak saat awal tahun ajaran untuk ratusan santri.

### 2. Fitur Penting (Sangat Disarankan Sebelum Pilot Penuh)
1. **Offline Queue (`IndexedDB`/`localStorage`) + Aset Lokal `html5-qrcode`** — menjamin antrean makan/absen 500 santri tetap berjalan saat Wi-Fi pondok putus.
2. **Audit Log Terpusat (Immutable)** — mencatat setiap perubahan manual absensi, nilai, status tagihan, reset PIN, dan penghapusan/pembatalan transaksi.
3. **Deteksi Keterlambatan (`Terlambat`) Santri & Guru + Check-Out GPS Guru + Validasi Akurasi/Selfie** — melengkapi kebutuhan kedisiplinan nyata dan payroll berbasis kehadiran.
4. **Eskalasi Poin Pelanggaran Otomatis (SP1/SP2/SP3 → Pengasuh & Wali)** — mengaktifkan fungsi pembinaan yang saat ini masih manual.
5. **Kontrol Nonaktifkan User (`status`) & Soft-Delete Data Master** — menggantikan hard-delete yang berisiko memicu kehilangan histori.
6. **Optimistic Locking** — mencegah penimpaan data saat 2 admin/bendahara mengedit record yang sama.

### 3. Fitur Tambahan (Meningkatkan Efisiensi Operasional)
1. **Scanner Barcode Kepulangan di `SantriPulang`** dan **Kamera QR di `PeriodeLibur`**.
2. **Akses Rapor, Pelanggaran, Riwayat Sakit & Izin Pulang di Portal Wali Santri** (read-only) + integrasi syarat persetujuan `SantriPulang`/`PeriodeLibur` pada Cetak Surat Izin Pulang.
3. **Validasi Bentrok Jadwal (`Pengampu`)** & sinkronisasi otomatis ke `SesiAbsensi` saat jadwal diubah.
4. **Cek Kelulusan PPDB Publik** & masa berlaku (TTL) pada `token_daftar_ulang`.

### 4. Fitur Opsional untuk Pengembangan Masa Depan
1. **Migrasi Session & Cache ke Redis** (menghilangkan file session locking saat polling chat & lonjakan akses wali).
2. **Background Job Queue (`yii2-queue`)** untuk pengiriman WA massal, cetak rapor massal PDF, dan ekspor Excel ribuan baris.
3. **Real-Time WebSocket/SSE** untuk Chat Staf & Monitoring Kehadiran Live menggantikan polling 3,5 detik.

---

## I. IMPROVEMENT RECOMMENDATIONS (TERPRIORITAS — TANPA IMPLEMENTASI)

### Prioritas 0 — Blocker Hotfixes (Wajib Selesai Sebelum Staging / Pilot)
1. **Perbaiki seluruh crash HTTP 500:**
   - `SantriSakit.php:243,365`: ubah `target_komplek` → `komplek_target`.
   - `SantriController.php:481-483` & `SesiAbsensiController.php:2272`: ubah `wali_kelas_id` → `guru_id`.
   - `SantriController.php:1349,1461,1323`: ubah `waliKelas` → `guru` dan tambahkan `/uploads/santri/` pada URL foto.
   - `sidebar.php:68-75`: cegah `UnitPendidikan::findOne('')` untuk role non-numerik (`admin_madin`, `bendahara_pondok`, dll.).
   - `user/_form.php:89`: ubah nilai dropdown `'wali_santri'` → `'walisantri'`.
   - `dashboard.php:100,113,261` & `monitoring-guru.php:147`: ganti `LIKE` pada `timestamp`/`date` dengan rentang `>=` / `<`.
   - Hapus/lengkapi referensi model non-eksisten `Prestasi` & `CatatanWali` di `SesiAbsensiController.php:2360,2381`.
2. **Tutup kebocoran data & celah keamanan kritis:**
   - Bersihkan root repo & webroot dari `.env` (rotate semua secret), dump `.sql`, `data_santri.xlsx`, `scratch/*`, `index-test.php`, dan 35+ script debug.
   - Tutup `?tenant=`/`?code=` di `frontend/SiteController.php` pada produksi dan pasang `TenantAccessGuard`.
   - Perbaiki filter unit pada `dashboard-bendahara.php` & `LaporanKeuanganController.php` (hapus hardcode MTs/MA/Madin; fail-closed jika unit tidak terpetakan).
   - Validasi role atas `jenis_kelas_post` di `SantriController::actionKenaikanKelas`, kunci lockout SuperAdmin terakhir di `UserController::actionUpdate`, cabut akses tulis AI dari `pengasuh` (atau selaraskan kebijakan), dan perbaiki filter unit eksak di `AiToolRegistry` (hindari `ILIKE '%MA%'`/`'%MI%'`).
   - Perbaiki `PeriodeLiburController::findModel()` agar petugas keamanan/asrama/admin_3 bisa mengakses liburan global (`unit_id IS NULL`).
3. **Hentikan kerusakan integritas data & keuangan:**
   - Perbaiki `kantin_id` di `RiwayatUangSakuController.php:293` agar menyimpan `kantin.id` (bukan `user.id`), dan benahi distribusi PIN awal santri.
   - Bersihkan 27 duplikat `presensi`, tambahkan `UNIQUE INDEX` pada `presensi(sesi_id, santri_id, tanggal_sesi)`, `pembayaran(order_id)`, `absen_harian(guru_id, tanggal)`, dan lindungi proses scan & webhook Midtrans lintas order dengan `FOR UPDATE` pada baris induk (`tagihan` / `sesi`).
   - Ubah `ON DELETE CASCADE` pada FK master (`unit_pendidikan`, `guru`, `tahun_akademik`, `kelas`, `mata_pelajaran`, `tagihan`) menjadi `ON DELETE RESTRICT` + lengkapi FK & index pada 64+ kolom `_id`.
   - Perbaiki `SesiAbsensiController::actionTandaiManual` (filter tanggal hari ini + allowlist status + cek kelas santri) dan tambahkan filter `tahun_akademik_id` + validasi `0..100` (hapus `save(false)`) di seluruh alur Rapor/Nilai.

### Prioritas 1 — Stabilitas Operasional & Performa (Target 500+ Santri)
1. **Hilangkan N+1 & Unpaginated OOM:** Tulis ulang agregasi di `tagihan/index.php` dan `pembayaran/_form.php` memakai `SQL SUM/LEFT JOIN` + paginasi; optimasi `rapor/cetak-masal.php` ($O(N^2) \to O(N)$), `monitoring-guru.php`, `ChatController`, `TagihanController::actionExportExcel`, dan `frontend/SiteController`.
2. **Perbaiki Akuntansi:** Hapus double-count gaji di `actionPengasuh`, pisahkan dana titipan uang saku dari kas yayasan, perbaiki PG `ILIKE` untuk `'Top-Up Uang Saku'`, masukkan `Cicilan` ke piutang/pemasukan, perbaiki `actionCekStatus` untuk cicilan & QR struk (endpoint GET terverifikasi HMAC).
3. **Perbaiki Operasional Harian:**
   - Perbaiki KPI `admin_3` di `SiteController::actionIndex()`, perbaiki `ChatController::actionGetMessages` (`ORDER BY id DESC LIMIT 100` lalu reverse), perbaiki `salinBerkasKeSantri()` agar membaca `@privateStorage`, dan perbaiki `SantriHaid` agar tidak mencemari Jamaah Putra.
   - Tambahkan dukungan multi-anak di Portal Wali + `santri_id` pada form Top-Up + validasi izin pada `cetak-izin-pulang`.
   - Samakan `tenant_schema_template.sql` & migrasi (`dapur`, `tingkatan_quran`) serta gunakan `@tenantUploads` per tenant.

### Prioritas 2 — Kesiapan Lapangan & UX
1. Buat `console` cron job untuk Auto-Close/Auto-Alpa (termasuk Jamaah & pengecualian `PeriodeLibur`) + antrean asinkron WhatsApp.
2. Tambahkan offline scan buffer (`IndexedDB`/`localStorage`), self-host `html5-qrcode`, input manual NIS di mobile, dan kamera QR di `PeriodeLibur`.
3. Lengkapi Check-Out GPS guru, pencocokan hari Madin Malam, anti-fake-GPS/selfie, deteksi `Terlambat`, Bulk Import Excel Santri/Guru, serta audit log terpusat.

### Prioritas 3 — Verifikasi Pra-Peluncuran
1. Jalankan regresi fungsional & keamanan penuh pada environment **Staging** terpisah (dengan data sintetis 500 santri × 3 tahun).
2. Jalankan **Load Test** (simulasi antre makan 500 santri, checkout kantin paralel, dan login massal wali) sebelum memutuskan transisi ke *Controlled Pilot*.

---

## J. FINAL READINESS ASSESSMENT

### Penilaian Akhir: **`NOT READY`**

**Justifikasi Teknis & Operasional:**
Berdasarkan 24 temuan **CRITICAL** dan 27 temuan **HIGH** yang terverifikasi langsung pada kode sumber, skema database, dan data live PostgreSQL, sistem ini **belum siap** digunakan baik untuk produksi maupun *Controlled Pilot* pada pesantren dengan ratusan santri.
- Terdapat **7 jalur crash HTTP 500 yang pasti terjadi** pada operasi inti (catat santri sakit, guru membuka santri/rapor, scan cek santri, login `admin_madin`, buat akun wali, filter bulan kantin, dan monitoring guru).
- Terdapat **cacat integritas finansial dan data** yang sudah atau pasti merusak pembukuan & absensi (27 duplikat `presensi` live, korupsi `kantin_id`, PIN santri baru terkunci, kebocoran data keuangan global ke Unit 4/5/6, double-count gaji, double-credit lintas order Midtrans, serta `ON DELETE CASCADE` yang berpotensi menghapus data historis massal).
- Halaman inti Keuangan (`tagihan/index`, `pembayaran/_form`) dan Rapor (`cetak-masal`) berisiko tinggi mengalami **Out-of-Memory / timeout** begitu volume data mencapai skala operasional 500 santri.

Sistem baru layak masuk tahap **`READY FOR STAGING`** setelah seluruh item **Prioritas 0** dan bottleneck **Prioritas 1** diselesaikan serta diuji ulang pada lingkungan staging terpisah dengan data uji berskala penuh.
t
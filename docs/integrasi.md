# Laporan Uji Integrasi & Ketahanan Akhir — Minggu 15

**Proyek:** KampusLMS (Laravel 12) — Kelompok 05 (SI2514024)  
**URL Produksi Aktif (HTTPS):** <https://digital-lightsalmon-kangaroo-15.hostingersite.com>  
**Lingkungan Produksi:** Hostinger Unlimited Web Hosting (PHP 8.4 + LiteSpeed + MySQL 8 + Cron Queue Worker), bermigrasi dari Railway setelah kredit trial habis pada Minggu 15.

---

## 1. Uji Alur Penuh dari Nol (7 Tahap, Simulasi 20 Mahasiswa)

Seluruh alur perkuliahan diuji menyatu dari kondisi awal tanpa celah (terotomasi pada `tests/Feature/WeekFifteenIntegrationResilienceTest.php::test_full_end_to_end_integration_flow_with_twenty_students` serta diverifikasi di server produksi):

| Tahap | Aktor | Skenario yang Diuji | Hasil |
|:---:|:---|:---|:---:|
| 1 | Admin | Membuat mata kuliah baru (`SI2515001`), menugaskan dosen pengampu, dan mendaftarkan **20 mahasiswa** ke kelas. | ✅ Lolos (`students()->count() === 20`) |
| 2 | Dosen | Mengunggah materi berkas privat (`modul-15.pdf`) ke disk `local` dan menerbitkan tugas (`status = published`, `allow_late = true`). | ✅ Lolos |
| 3 | Sistem / Queue | Memicu event `AssignmentPublished` dan mengirim `NewAssignmentNotification` ke seluruh 20 mahasiswa terdaftar. | ✅ Lolos (`20/20` terkirim) |
| 4 | Mahasiswa | **15 mahasiswa** mengumpulkan tepat waktu (`is_late = false`), **3 mahasiswa** mengumpulkan melewati deadline (`is_late = true`), **2 mahasiswa** tidak mengumpulkan. | ✅ Lolos (`18` terkumpul: `15` tepat waktu, `3` terlambat, `2` belum) |
| 5 | Dosen | Membuka detail tugas (`Terkumpul: 18`) dan menilai seluruh 18 pengumpulan (`90` untuk tepat waktu, `75` untuk terlambat). | ✅ Lolos (`18` nilai tersimpan) |
| 6 | Sistem & Mahasiswa | Memicu `GradeReleased` → `GradeReleasedNotification` terkirim ke **18 mahasiswa** yang dinilai (tidak terkirim ke 2 mahasiswa yang tidak kumpul), tanpa menyimpan angka `score` di payload notifikasi. Mahasiswa melihat rekap di `/mahasiswa/grades` dan dosen melihat matriks nilai kelas (`/dosen/courses/{course}/grades`) dengan rata-rata akurat **87.5**. | ✅ Lolos |
| 7 | Admin | Membuka `/dashboard` untuk memantau statistik mata kuliah, peserta, dan aktivitas sistem. | ✅ Lolos (`HTTP 200`) |

---

## 2. Hasil Uji Ketahanan (BREAK #1 – #8)

| # | Skenario Uji | Ekspektasi | Hasil & Verifikasi |
|:---:|:---|:---|:---|
| 1 | **Database kosong tanpa seeder** (`migrate:fresh` tanpa `db:seed`) | Seluruh halaman utama tampil dengan *empty state* jelas, tanpa error 500. | ✅ Lolos (`WeekFifteenIntegrationResilienceTest::test_break_1_empty_database_pages_render_without_errors`). |
| 2 | **Mata kuliah tanpa mahasiswa pada rekap nilai** | Tidak terjadi *division by zero*, tampil *empty state* "Belum Ada Mahasiswa Terdaftar". | ✅ Lolos (`WeekFifteenFrontendPolishTest::test_empty_states_on_submissions_assignments_and_grades_pages_are_clear`). |
| 3 | **Tugas dengan deadline kemarin** | Ditolak bila `allow_late = false`; diterima dengan `is_late = true` bila `allow_late = true`. | ✅ Lolos (`WeekFifteenIntegrationResilienceTest::test_break_3_late_submission_behavior_is_consistent`). |
| 4 | **Nama mata kuliah 200 karakter & nama berkas panjang tanpa spasi** | Tata letak tidak jebol keluar kartu/layar. | ✅ Lolos (`WeekFifteenFrontendPolishTest::test_long_filenames_and_long_titles_render_safely_across_views`). |
| 5 | **Tampilan layar HP (mobile responsive)** | Tabel dapat digulir horizontal (`overflow-x-auto`), tombol aksi & breadcrumb tidak meluber. | ✅ Lolos (perapian Nova pada `dashboard`, `courses`, `users` & Rifa pada `materials`, `assignments`, `submissions`, `grades`). |
| 6 | **Akses `/dashboard` tanpa login** | Redirect `302` ke `/login`, bukan error 500. | ✅ Lolos (`WeekFifteenIntegrationResilienceTest::test_break_6_unauthenticated_dashboard_redirects_to_login` & `curl -I` produksi). |
| 7 | **Konsistensi zona waktu (`APP_TIMEZONE`)** | Default `Asia/Jakarta` (bukan `UTC`) dan konsisten di seluruh aplikasi. | ✅ Lolos setelah perbaikan `config/app.php` (`WeekFifteenIntegrationResilienceTest::test_break_7_application_timezone_defaults_to_asia_jakarta`). |
| 8 | **Queue worker mati saat tugas diterbitkan / dikumpulkan** | Aplikasi utama tetap sukses menyimpan data; notifikasi menunggu aman di tabel `jobs`. | ✅ Lolos (`WeekFifteenIntegrationResilienceTest::test_break_8_app_keeps_working_when_queue_worker_is_stopped`). |

---

## 3. Kejanggalan yang Ditemukan Saat Integrasi & Perbaikannya

1. **Kredit Trial Railway Habis (Service `REMOVED`):**
   - **Temuan:** Kedua service di Railway (`kampuslms` dan `MySQL`) berstatus `REMOVED` karena kuota trial habis setelah deployment Minggu 12.
   - **Perbaikan:** Melakukan migrasi produksi ke **Hostinger Unlimited Web Hosting** (`https://digital-lightsalmon-kangaroo-15.hostingersite.com`) dengan PHP 8.4, MySQL 8 (`u227429118_kampuslms`), `DemoAccountSeeder` ber-password kuat, dan Cron Job Queue Worker (`* * * * *`).
2. **Aset CSS/JS Vite Mengembalikan `404 Not Found` di LiteSpeed Shared Hosting:**
   - **Temuan:** Halaman `/login` termuat (`200 OK`) tetapi tanpa styling Tailwind karena permintaan `/build/assets/app-*.css` diarahkan ulang oleh root `.htaccess` ke `public/index.php` (Laravel 404), padahal file fisik berada di `/public/build/assets/`.
   - **Perbaikan:** Membuat symlink aset statis (`build`, `images`, `favicon.ico` → `public/...`) dan menambahkan `RewriteCond %{REQUEST_FILENAME} !-f` pada root `.htaccess` sehingga aset statis disajikan langsung oleh LiteSpeed (`200 OK`) sementara `/.env` tetap `403 Forbidden` dan `/composer.json` serta `/storage/*` tetap `404 Not Found`.
3. **Zona Waktu Aplikasi Masih `UTC` di `config/app.php`:**
   - **Temuan:** Audit Minggu 15 menemukan `'timezone' => 'UTC'` masih hard-coded di `config/app.php:68`, menyebabkan selisih 7 jam terhadap waktu WIB saat pengecekan deadline tugas.
   - **Perbaikan:** Mengubah `config/app.php` menjadi `'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta')` dan menambahkan `APP_TIMEZONE=Asia/Jakarta` di `.env.example`.
4. **Halaman Error `419` & `500` Belum Kustom + Overflow Nama File Panjang:**
   - **Temuan:** Baru tersedia `403.blade.php` dan `404.blade.php`; nama berkas panjang tanpa spasi pada `submissions/show.blade.php` dan `materials/show.blade.php` berpotensi melebar keluar layar HP.
   - **Perbaikan:** Menambahkan `419.blade.php` dan `500.blade.php` (*standalone* tanpa ketergantungan DB/session), serta menambahkan `break-all`, `min-w-0 flex-1`, dan *empty state* terarah pada seluruh view `materials/`, `assignments/`, `submissions/`, dan `grades/`.

---

## 4. Verifikasi Keamanan Produksi (Live Check)

Pengujian langsung terhadap `https://digital-lightsalmon-kangaroo-15.hostingersite.com`:

- `GET /` → `HTTP 302` → `/login`
- `GET /login` → `HTTP 200` (`text/html`)
- `GET /tentang` → `HTTP 200` (`text/html`)
- `GET /up` → `HTTP 200`
- `GET /build/assets/app-*.css` & `.js` → `HTTP 200`
- `GET /images/illustrations/opendoodles-reading.svg` → `HTTP 200`
- `GET /.env` → `HTTP 403 Forbidden`
- `GET /composer.json` → `HTTP 404 Not Found`
- `GET /storage/logs/laravel.log` → `HTTP 404 Not Found`
- `APP_DEBUG=false` aktif di produksi.

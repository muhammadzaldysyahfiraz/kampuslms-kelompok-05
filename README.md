# KampusLMS — Kelompok 05

Platform Learning Management System (LMS) berbasis web untuk mendukung alur perkuliahan akademik secara terstruktur (autentikasi multi-peran, manajemen mata kuliah, enrollment, distribusi materi privat, penugasan, pengumpulan berkas privat, penilaian, rekap nilai, notifikasi asinkron, dan REST API).

- **Aplikasi Live (HTTPS):** <https://digital-lightsalmon-kangaroo-15.hostingersite.com> *(bermigrasi dari Railway pada Minggu 15 karena batas kuota trial; lihat [`docs/deployment.md`](docs/deployment.md) & [`docs/integrasi.md`](docs/integrasi.md))*
- **Mata Kuliah:** SI2514024 — Pemrograman Web (Semester Ganjil 2026/2027)
- **Program Studi:** Sistem Informasi — Institut Teknologi Kalimantan (ITK)
- **Dosen Pengampu / Asdos:** Pak Aidil Saputra Kirsan / Kak Achmad Zaki Zaidan

---

## Anggota & Pembagian Kerja

Tabel di bawah mencerminkan pembagian tanggung jawab nyata dan selaras dengan riwayat commit pada repositori (`main` per commit `22aed0a`):

| No | Nama Anggota | NIM | Peran | Bagian yang Dikerjakan | Akun GitHub |
|:--:|:---|:---:|:---|:---|:---|
| 1 | **Muhammad Rifa Al Rizqul Aulia** | 10241050 | Frontend Developer | Blade UI Materi, Tugas, Pengumpulan, Auth, Halaman Error Kustom (`403`, `404`, `419`, `500`), Empty State, Fitur Diferensiasi `#17`, Feature Test, Deployment Hostinger & Finalisasi `README.md` | [@rifarizqul-itk](https://github.com/rifarizqul-itk) |
| 2 | **Muhammad Yuspa Ardiansyah** | 10241052 | Backend Developer | Autentikasi Web & Sanctum, Middleware `EnsureUserHasRole`, Queue & Notifikasi, Deployment Docker/Railway, GitHub Actions CI & Uji Integrasi | [@ardiansyahyus24](https://github.com/ardiansyahyus24) |
| 3 | **Nova Reskianti** | 10241058 | Frontend Developer | Blade UI Dashboard, Navigasi, Mata Kuliah, Pengguna, Konsistensi UI/Bahasa, Responsivitas Layar HP & Pembersihan Aset Frontend | [@Novares06](https://github.com/Novares06) |
| 4 | **Muhammad Zaldy Syah Firaz** | 10241054 | Backend Developer | Policy & Otorisasi IDOR, CRUD Controller, Penilaian & Gradebook, REST API v1 (`/api/v1/*`), Audit Kode Bersih & Dokumentasi API/Keamanan | [@muhammadzaldysyahfiraz](https://github.com/muhammadzaldysyahfiraz) |
| 5 | **Muhammad Farin Murtadho Syafiq** | 10241046 | Database Engineer | Skema Migrasi & Constraint Integritas, Factory & Seeder (`DemoAccountSeeder`), Optimisasi Query/Indeks, Dokumentasi Performa & Debugging | [@muhammadfarin18](https://github.com/muhammadfarin18) |

### Rincian Kontribusi Git (`git shortlog`)

Hasil verifikasi langsung dari `git shortlog -sne --no-merges HEAD` dan `git shortlog -sne HEAD` (mengelompokkan seluruh nama/email alias Git ke masing-masing anggota):

| Nama Anggota | Identitas / Alias di `git shortlog` | Commit Non-Merge | Total Commit (termasuk Merge) |
|:---|:---|:---:|:---:|
| **Muhammad Rifa Al Rizqul Aulia** (`10241050`) | `rifarizqul-itk` (50 + 21), `Muhammad Rifa Al Rizqul Aulia` (merge PR) | **71** | **108** |
| **Muhammad Yuspa Ardiansyah** (`10241052`) | `ardiansyah24` (28), `Muhammad Yuspa Ardiansyah` (merge PR) | **28** | **56** |
| **Nova Reskianti** (`10241058`) | `NovaRes06` (22), `NOVA RESKIANTI` (merge PR) | **22** | **39** |
| **Muhammad Zaldy Syah Firaz** (`10241054`) | `Muhammad Zaldy Syah Firaz` (19), `unknown <10241054@student.itk.ac.id>` (1) | **20** | **38** |
| **Muhammad Farin Murtadho Syafiq** (`10241046`) | `muhammadfarin18` (17), `BerserkerGats <farin.raihan@gmail.com>` (3), `Muhammad Farin Murtadho Syafiq` (merge PR) | **20** | **32** |
| *Otomatis (Bot GitHub)* | `copilot-swe-agent[bot]` (1) | **1** | **1** |
| **Total Repositori** | | **162** | **274** |

---

## Fitur

### Wajib

1. **Autentikasi & 3 Peran (`admin`, `dosen`, `mahasiswa`):** Login/logout berbasis sesi dengan perlindungan anti *user enumeration*, regenerasi sesi anti *session fixation*, *rate limiting* login, serta pembatasan akses berbasis Middleware (`role`) dan Laravel Policy.
2. **Manajemen Pengguna (Admin):** Daftar pengguna terpaginasi dengan pencarian & filter peran, pembuatan/edit akun, serta `SoftDeletes` untuk menjaga riwayat akademik.
3. **Manajemen Mata Kuliah:** CRUD mata kuliah dengan kode unik, SKS, status (`active`/`archived`), pencarian, dan penugasan dosen pengampu.
4. **Enrollment (Pendaftaran Peserta):** Admin dan dosen pengampu dapat mendaftarkan/mengeluarkan mahasiswa; constraint unik `(course_id, user_id)` mencegah pendaftaran ganda.
5. **Materi Pembelajaran Privat:** Materi tipe berkas (`PDF`, `PPTX`, `DOCX`) disimpan pada disk privat `local` (`storage/app/private`) atau tautan eksternal; unduhan wajib melewati otorisasi server (`MaterialPolicy`).
6. **Penugasan & Tenggat Waktu:** Pembuatan tugas berstatus `draft`/`published`, tenggat waktu (`due_at`), skor maksimal, dan kebijakan keterlambatan (`allow_late`).
7. **Pengumpulan Berkas Privat:** Mahasiswa terdaftar mengunggah berkas jawaban (`PDF`, `DOC`, `DOCX`, maks. 5 MB pada Web) ke penyimpanan privat dengan deteksi keterlambatan otomatis dan proteksi anti-IDOR (`SubmissionPolicy`).
8. **Penilaian & Umpan Balik:** Hanya dosen pengampu mata kuliah terkait yang dapat memberi/memperbarui skor dan umpan balik (`GradePolicy`).
9. **Rekap Nilai (*Gradebook*):** Matriks nilai kelas untuk dosen (termasuk rata-rata per tugas & rata-rata kelas tanpa *division by zero*) serta transkrip nilai pribadi untuk mahasiswa.
10. **Notifikasi Asinkron & Dashboard Multi-Peran:** Event `AssignmentPublished` dan `GradeReleased` diproses via Queue Database (`ShouldQueue`) menjadi notifikasi in-app tanpa menyimpan nilai sensitif pada payload notifikasi; dashboard menyesuaikan ringkasan data per peran.

### Diferensiasi: Kurasi Sumber Belajar Tambahan & Penanda "Sudah Dibaca" (#17)

- **Kurasi Sumber Belajar per Mata Kuliah (`learning_resources` & `learning_resource_reads`):**
  - Menambahkan 2 tabel baru di luar skema inti (`learning_resources` dan `learning_resource_reads` dengan constraint unik `(learning_resource_id, user_id)`), tanpa mengubah tabel atau kolom skema inti.
  - Admin dan dosen pengampu dapat mengkurasi referensi tambahan (kategori *Artikel*, *Video*, *Dokumentasi*, *Buku / E-Book*, *Lainnya*) pada halaman detail mata kuliah dengan validasi skema URL `http`/`https` (anti-XSS) serta melihat jumlah mahasiswa yang telah membacanya.
  - Mahasiswa terdaftar dapat menandai/membatalkan status **"Sudah Dibaca"** per sumber belajar lengkap dengan indikator progres baca (`X/Y Dibaca`), dilindungi otorisasi sisi server anti-IDOR (`LearningResourcePolicy`).
- **Pendukung Tambahan:** REST API v1 berbasis Laravel Sanctum (`/api/v1/*`, dokumentasi di [`docs/api.md`](docs/api.md)) serta halaman error kustom lengkap (`403`, `404`, `419`, `500`, `503` *standalone*).

---

## Teknologi

| Lapisan | Teknologi |
|:---|:---|
| **Backend** | PHP `^8.4.1`, Laravel 12, Laravel Sanctum |
| **Database** | MySQL 8.x / MariaDB (lokal & produksi Hostinger), SQLite `:memory:` (test & CI) |
| **Frontend** | Blade Components (`<x-layout>`), Tailwind CSS v4, Vite |
| **Asinkron & Antrean** | Laravel Queue (`QUEUE_CONNECTION=database`), Cron/Supervisor worker produksi |
| **Deployment & CI** | Hostinger Unlimited Web Hosting (HTTPS aktif), Docker multi-stage (portabel), GitHub Actions |
| **Kualitas Kode** | PHPUnit (`php artisan test`), Laravel Pint (`./vendor/bin/pint`) |

---

## Instalasi Lokal

### Persyaratan

- PHP `^8.4.1` & Composer `>= 2.2`
- MySQL 8.x / MariaDB 11.x
- Node.js 20+ & NPM

### Langkah Pemasangan

1. **Kloning repositori & pasang dependensi:**
   ```bash
   git clone https://github.com/muhammadzaldysyahfiraz/kampuslms-kelompok-05.git
   cd kampuslms-kelompok-05
   composer install
   npm install
   ```

2. **Siapkan konfigurasi `.env` dan *application key*:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows Command Prompt/PowerShell, gunakan `copy .env.example .env`.)*

3. **Sesuaikan koneksi database di `.env`** (pastikan database `kampus_db` sudah dibuat):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kampus_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi, seeder, dan bangun aset Vite:**
   ```bash
   php artisan migrate --seed
   npm run build
   ```

5. **Jalankan server aplikasi dan worker antrean (di terminal terpisah):**
   ```bash
   php artisan serve
   ```
   ```bash
   php artisan queue:work --sleep=3 --tries=3
   ```

Aplikasi dapat diakses di <http://127.0.0.1:8000> dan halaman profil kelompok di <http://127.0.0.1:8000/tentang>.

> Tanpa worker antrean, pembuatan tugas dan penyimpanan nilai tetap berjalan normal, sedangkan notifikasi akan menunggu di tabel `jobs` hingga worker aktif kembali. Periksa job gagal dengan `php artisan queue:failed` dan ulangi dengan `php artisan queue:retry all`.

---

## Akun Demo

Pada lingkungan **lokal** (setelah `php artisan migrate --seed`), tiga akun demo berikut tersedia dengan kata sandi `password`:

| Peran | Email | Kata Sandi (Lokal) |
|:---|:---|:---|
| Admin | `admin@kampuslms.test` | `password` |
| Dosen | `dosen@kampuslms.test` | `password` |
| Mahasiswa | `mahasiswa@kampuslms.test` | `password` |

Pada lingkungan **produksi (Railway)**, kata sandi akun demo **diganti secara otomatis** melalui `DemoAccountSeeder` yang membaca variabel lingkungan `DEMO_ADMIN_PASSWORD`, `DEMO_DOSEN_PASSWORD`, dan `DEMO_MAHASISWA_PASSWORD` (container menolak menyala jika salah satu variabel kosong di `APP_ENV=production`). Kredensial produksi tidak disimpan di repositori ini.

---

## Menjalankan Test

Suite pengujian menggunakan **SQLite `:memory:`** (dikonfigurasi pada `phpunit.xml`), sehingga sepenuhnya terpisah dari database lokal maupun produksi dan aman dijalankan kapan saja:

```bash
php artisan test
```

Untuk ringkasan ringkas atau memfilter berkas test tertentu:

```bash
php artisan test --compact
php artisan test --filter=WeekFourteenCoverageTest
```

Untuk memeriksa dan merapikan format kode PHP menggunakan Laravel Pint:

```bash
./vendor/bin/pint --test
./vendor/bin/pint
```

Seluruh pengujian dijalankan otomatis pada setiap push dan Pull Request ke `main` melalui [`.github/workflows/ci.yml`](.github/workflows/ci.yml) — mencakup pemeriksaan `.env` tidak ter-commit, `php artisan migrate:fresh --seed --force`, uji reversibilitas `php artisan migrate:refresh --force`, dan `php artisan test`.

---

## Deployment

Aplikasi produksi berjalan di **Railway** menggunakan image **Docker multi-stage** ([`Dockerfile`](Dockerfile)):

- **Stage 1 (`node:20`):** Membangun aset produksi Tailwind CSS v4 & JS dengan Vite (`npm ci && npm run build`).
- **Stage 2 (`php:8.4-apache`):** Menjalankan Apache + PHP 8.4 + Supervisor (`docker/entrypoint.sh`) yang mengatur port dinamis, menjalankan `migrate --force`, memverifikasi keamanan variabel `DEMO_*_PASSWORD`, menerapkan cache konfigurasi/route/view/event, serta menghidupkan 2 proses `queue:work`.

Panduan lengkap arsitektur server, variabel produksi, prosedur deploy ulang, pemeriksaan log, dan daftar kendala beserta solusinya tersedia di [`docs/deployment.md`](docs/deployment.md).

---

## Struktur Dokumentasi

### Dokumentasi Teknis Utama (`docs/`)

- [`docs/api.md`](docs/api.md) — Kontrak REST API v1 (`/api/v1/*`), autentikasi Sanctum, contoh request/response, dan kode status.
- [`docs/keamanan.md`](docs/keamanan.md) — Daftar titik rawan (IDOR, mass assignment, file privat, auth) beserta mitigasi dan pemetaan feature test.
- [`docs/performa.md`](docs/performa.md) — Pengukuran performa query sebelum/sesudah optimisasi (`withCount`, eager loading, indeks database).
- [`docs/deployment.md`](docs/deployment.md) — Arsitektur server produksi Railway, langkah deploy dari nol, checklist keamanan, dan catatan kendala.
- [`docs/debugging.md`](docs/debugging.md) — Catatan bug nyata yang ditemui selama pengembangan, proses diagnosis, perbaikan, dan test regresi.
- [`docs/jalur-frontend.md`](docs/jalur-frontend.md) — Keputusan pemilihan jalur frontend (Blade + Tailwind CSS v4 + Vite) beserta alasannya.
- [`docs/integrasi.md`](docs/integrasi.md) — Hasil uji alur penuh 20 mahasiswa, uji ketahanan BREAK #1–#8, kejanggalan integrasi produksi, dan perbaikannya.
- [`docs/laporan-akhir.md`](docs/laporan-akhir.md) — Laporan Akhir Proyek Kelompok 05 (Bab 1–10 lengkap beserta lampiran screenshot di `docs/img/`).

### Catatan Praktikum Minggu 13–15

- [Laporan Praktikum Minggu 13 — Muhammad Rifa Al Rizqul Aulia](docs/minggu-13-Muhammad-Rifa-Al-Rizqul-Aulia.md)
- [Laporan Praktikum Minggu 13 — Nova Reskianti](docs/minggu-13-Nova-Reskianti.md)
- [Laporan Praktikum Minggu 13 — Muhammad Yuspa Ardiansyah](docs/minggu-13-Muhammad-Yuspa-Ardiansyah.md)
- [Laporan Praktikum Minggu 13 — Muhammad Farin Murtadho Syafiq](docs/minggu-13-Muhammad-Farin-Murtadho-Syafiq.md)
- [Catatan Praktikum Minggu 14 — Muhammad Rifa Al Rizqul Aulia](docs/minggu-14-Muhammad-Rifa-Al-Rizqul-Aulia.md)
- [Catatan Praktikum Minggu 14 — Nova Reskianti](docs/minggu-14-Nova-Reskianti.md)
- [Catatan Praktikum Minggu 14 — Muhammad Yuspa Ardiansyah](docs/minggu-14-Muhammad-Yuspa-Ardiansyah.md)
- [Catatan Praktikum Minggu 14 — Muhammad Farin Murtadho Syafiq](docs/minggu-14-Muhammad-Farin-Murtadho-Syafiq.md)
- [Catatan Praktikum Minggu 15 — Nova Reskianti](docs/minggu-15-Nova-Reskianti.md)
- [Catatan Praktikum Minggu 15 — Muhammad Yuspa Ardiansyah](docs/minggu-15-Muhammad-Yuspa-Ardiansyah.md)
- [Catatan Praktikum Minggu 15 — Muhammad Rifa Al Rizqul Aulia](docs/minggu-15-Muhammad-Rifa-Al-Rizqul-Aulia.md)
- [Catatan Praktikum Minggu 15 — Muhammad Farin Murtadho Syafiq](docs/minggu-15-Muhammad-Farin-Murtadho-Syafiq.md)

---

## Lisensi

Proyek ini dikembangkan untuk kebutuhan akademik mata kuliah Pemrograman Web (SI2514024), Program Studi Sistem Informasi, Institut Teknologi Kalimantan.

---

## Riwayat Detail Commit per Anggota (`git shortlog --no-merges`)

Daftar lengkap seluruh commit non-merge pada branch `main` (per commit `22aed0a`), dikelompokkan berdasarkan anggota kelompok:

### Muhammad Rifa Al Rizqul Aulia (10241050) — 71 commit

| No | Commit | Tanggal | Pesan Commit |
|:--:|:---:|:---:|:---|
| 1 | `565c546` | 2026-12-09 | test: tambah unit test kontrak keamanan model pada tests/Unit |
| 2 | `a080768` | 2026-12-09 | refactor: siapkan codebase KampusLMS untuk wide-release UAS (keamanan, DB, UI/UX, Pint, docs) |
| 3 | `b654209` | 2026-12-09 | docs(w14): tambah catatan praktikum minggu 14 Rifa dan lengkapi daftar docs di README |
| 4 | `2b9b246` | 2026-12-02 | feat(ui): tambah pencarian mahasiswa pada form pendaftaran mata kuliah |
| 5 | `ac3f534` | 2026-12-02 | docs(readme): tambah tabel rincian seluruh commit non-merge per anggota |
| 6 | `c54c2db` | 2026-12-02 | fix(resources): ubah prefix URI ke /learning-resources agar tidak bentrok dengan folder resources |
| 7 | `07254ab` | 2026-12-02 | test(resources): tambah feature test fitur diferensiasi #17 dan perbarui README |
| 8 | `8c3f54c` | 2026-12-02 | feat(resources): tambah controller, route, dan UI penanda sudah dibaca |
| 9 | `1fbfcac` | 2026-12-02 | feat(resources): tambah skema, model, dan policy kurasi sumber belajar (#17) |
| 10 | `cbc87ba` | 2026-12-02 | docs(w15): tambah docs/integrasi.md dan perbarui URL produksi Hostinger |
| 11 | `0fe7d78` | 2026-12-02 | test(w15): tambah uji alur penuh 20 mahasiswa dan skenario BREAK 1 sampai 8 |
| 12 | `b9d2cee` | 2026-12-02 | fix(config): ubah zona waktu default aplikasi ke APP_TIMEZONE Asia/Jakarta |
| 13 | `082e756` | 2026-12-01 | docs(w15): finalisasi README dan tambah catatan latihan read minggu 15 |
| 14 | `d69855c` | 2026-12-01 | test(w15): tambahkan feature test halaman error, empty state, dan nama file panjang |
| 15 | `6991aed` | 2026-12-01 | fix(ui): rapikan empty state dan tata letak nama file panjang |
| 16 | `b31fe7e` | 2026-12-01 | feat(errors): tambahkan halaman error kustom 419 dan 500 |
| 17 | `9131ef7` | 2026-11-25 | docs(w14): lengkapi rujukan WeekFourteenCoverageTest di docs/keamanan.md |
| 18 | `87650f2` | 2026-11-25 | test(w14): lengkapi feature test cakupan minggu 14 dan perbaiki AuditPagesTest |
| 19 | `b541e69` | 2026-11-18 | docs(w13): catat tindak lanjut temuan peer review PR #49 pada checkpoint |
| 20 | `0c64e22` | 2026-11-18 | fix(authz,ui): selesaikan temuan peer review PR #49 pada otorisasi rekap nilai dan navigasi layout |
| 21 | `7641190` | 2026-11-18 | docs(w13): catat bukti peer review PR #31 Kelompok 06 di laporan Rifa |
| 22 | `855b7aa` | 2026-11-18 | docs(w13): tambah laporan praktikum minggu 13 Rifa |
| 23 | `45ebe61` | 2026-11-18 | docs(readme): perbaiki tautan GitHub rifarizqul-itk dan lengkapi daftar laporan minggu 13 |
| 24 | `24ecef9` | 2026-11-18 | fix(dashboard): batasi scope antrean submission dosen dan tugas terbit mahasiswa |
| 25 | `61de2d1` | 2026-11-11 | fix(auth): hapus kartu tombol cepat demo dari halaman login |
| 26 | `32f9ae7` | 2026-11-11 | docs(deployment): lengkapi bukti unggah 20MB live dan simulasi BREAK 1-3 |
| 27 | `b6e3890` | 2026-11-11 | docs(deployment): rapikan bagian uji tampilan mobile 360-430px |
| 28 | `abd1322` | 2026-11-11 | docs(deployment): tambah hasil audit live mobile Chrome DevTools MCP |
| 29 | `1de1d9a` | 2026-11-11 | docs(deployment): lengkapi bukti verifikasi live dan catatan kendala Railway |
| 30 | `45c2b76` | 2026-11-11 | fix(docker): pasang ekstensi intl dan opcache untuk PHP produksi |
| 31 | `bcdcd00` | 2026-11-10 | fix(migrations): tambah migrasi tabel sessions untuk session driver database |
| 32 | `e826dd6` | 2026-11-10 | feat(docker): tambah multi-stage Dockerfile, uploads.ini, .dockerignore, dan entrypoint produksi |
| 33 | `3f80e5c` | 2026-11-03 | feat(ui): optimisasi performa frontend minggu 11, blade template hygiene, dan laporan performa |
| 34 | `5ebfde7` | 2026-10-28 | feat(ui): tambahkan pilihan status tugas, selaraskan payload notifikasi, dan dokumentasi minggu 10 |
| 35 | `e695b3e` | 2026-10-27 | feat(ui): implementasi pusat notifikasi, lonceng realtime navbar, dan perapian kepatuhan modul |
| 36 | `a2adee4` | 2026-10-21 | feat(ui): penyempurnaan antarmuka swiss academic, kepatuhan minggu 1-9, dan ilustrasi latar kampus opendoodles |
| 37 | `25bae81` | 2026-10-20 | feat: selesaikan penugasan minggu 9 (unggah berkas privat, dynamic blade view, pengujian, dan dokumentasi) |
| 38 | `e6a8bff` | 2026-10-11 | fix(seeder): selesaikan sisa konflik pembagian enrolment di DatabaseSeeder |
| 39 | `836cc2d` | 2026-10-11 | docs(w07): tambah catatan minggu 7 rifa dan hapus placeholder screenshot minggu sebelumnya |
| 40 | `3537161` | 2026-10-11 | chore: hapus folder sesi .freebuff dan abaikan di .gitignore |
| 41 | `5312af2` | 2026-10-11 | feat(lms): finalisasi persiapan UTS, dashboard peran adaptif, form penilaian dosen, dan perapian repo |
| 42 | `3b4f75a` | 2026-10-10 | fix(web): perbaiki rute 404/500, lengkapi view materi & tugas, serta tambahkan uji audit halaman |
| 43 | `bef22d6` | 2026-10-10 | feat(auth): implement full web authentication flow, login page, and user logout |
| 44 | `1d7a107` | 2026-10-07 | refactor(ui): remove evaluation mode role and keep 3 canonical roles |
| 45 | `ad59338` | 2026-10-07 | fix(auth): add role to User fillable for role switching simulation |
| 46 | `b163ef2` | 2026-10-07 | docs: remove checkpoint section from week 6 practical report |
| 47 | `0ef9a69` | 2026-10-07 | feat: complete week 6 rest api docs, test suite, and restore role middleware |
| 48 | `bfdf531` | 2026-09-30 | docs: add lab report for week 5 (Muhammad Rifa Al-Rizqul Aulia) |
| 49 | `bbaffc7` | 2026-09-30 | refactor(ui): streamline course create and edit forms and optimize aria accessibility |
| 50 | `c716d5d` | 2026-09-30 | fix(ci): add submissions.show view and restore phpunit db configuration |
| 51 | `1913567` | 2026-09-22 | docs: add lab report for week 4 and fix UpdateCourseRequest class |
| 52 | `4f5a266` | 2026-09-16 | feat(ui): complete design system redesign, responsive layouts, role switcher, and illustrations |
| 53 | `1bacd8a` | 2026-09-15 | ci: add Node.js setup and npm run build to compile Vite assets |
| 54 | `7fe5654` | 2026-09-15 | ci: add --ignore-platform-reqs to composer install in GitHub Actions workflow |
| 55 | `c98e924` | 2026-09-15 | perf(dashboard): eliminate N+1 subquery overhead on dashboard leaderboard |
| 56 | `a764a1d` | 2026-09-15 | refactor(ui): fix sidebar scroll stickiness, remove AI slop cards & eyebrow pills, add week 3 docs draft |
| 57 | `a59784f` | 2026-09-15 | feat(dashboard): populate authentic reference layout with dynamic database data for Pemrograman Web |
| 58 | `c4ba686` | 2026-09-15 | test: update ExampleTest to verify root redirect and dashboard response |
| 59 | `ba69cd8` | 2026-09-15 | feat(dashboard): implement authentic 3-panel layout matching DESIGN_REFERENCE.pdf image_013 |
| 60 | `e4034db` | 2026-09-15 | ci: tambahkan workflow GitHub Actions untuk validasi migrasi seeder dan keamanan .env M1 |
| 61 | `28fc03a` | 2026-09-15 | feat(users): integrasi UserController dan views manajemen pengguna modern sesuai DESIGN.md |
| 62 | `7836276` | 2026-09-15 | feat(ui): implementasi design system baru berbasis DESIGN.md dan perombakan master layout |
| 63 | `a33aeb6` | 2026-09-09 | fix(controller): lengkapi key id mata kuliah dan method create pada CourseController |
| 64 | `027d219` | 2026-09-09 | docs: lengkapi dokumentasi build minggu 2, checkpoint, dan bukti git log rifa |
| 65 | `ca4eb03` | 2026-09-09 | feat(layout): kembangkan komponen master layout blade x-layout berstandar modern |
| 66 | `e57a1a5` | 2026-09-04 | fix: bersihkan rute eksperimen break XSS dari routes/web.php |
| 67 | `41d8861` | 2026-09-04 | docs: tambah catatan minggu 2 rifa dan pemisahan folder img-rifa |
| 68 | `69c7415` | 2026-09-02 | update dikit hehe |
| 69 | `3d8a5d2` | 2026-09-02 | update file docs |
| 70 | `7703875` | 2026-08-30 | docs: update catatan |
| 71 | `3473f3a` | 2026-08-30 | docs: tambah catatan minggu 1 rifa, README tentang kelompok, dan buat halaman serta rute tentang |

### Muhammad Yuspa Ardiansyah (10241052) — 28 commit

| No | Commit | Tanggal | Pesan Commit |
|:--:|:---:|:---:|:---|
| 1 | `dde782b` | 2026-12-02 | docs(w15): add Yuspa practicum report |
| 2 | `b57acaa` | 2026-11-25 | test(backend): complete week 14 coverage and docs |
| 3 | `9b617e5` | 2026-11-18 | docs(w13): record latest workflow status |
| 4 | `b363750` | 2026-11-18 | docs(w13): clarify peer review PR candidates |
| 5 | `91ef8e5` | 2026-11-18 | docs(w13): record publication and CI status |
| 6 | `770f79b` | 2026-11-18 | docs(w13): finalize Yuspa week 13 practicum report |
| 7 | `c43b6d6` | 2026-11-18 | chore(git): refine pull request template |
| 8 | `5989875` | 2026-11-11 | docs: add Yuspa week 11 performance notes |
| 9 | `1e10c34` | 2026-11-11 | fix(test): preserve seeded assignment title in authorization check |
| 10 | `9a76b56` | 2026-11-10 | fix(deploy): verify health before leaving maintenance |
| 11 | `d4c5285` | 2026-11-10 | feat(deploy): add Supervisor queue workers and deployment scripts |
| 12 | `3d32edf` | 2026-10-28 | docs: add Yuspa week 9 and 10 notes |
| 13 | `97708e4` | 2026-10-27 | feat: complete week 10 notification and grading flow |
| 14 | `ef13955` | 2026-10-27 | fix: resolve grade controller conflict |
| 15 | `2677c9d` | 2026-10-27 | feat: add assignment and grade notifications |
| 16 | `c03108b` | 2026-10-11 | fix: complete week 7 authorization and LMS flows |
| 17 | `26b0fbd` | 2026-10-10 | fix: restore EnsureUserHasRole middleware and Api AuthController validation |
| 18 | `22a1175` | 2026-10-10 | Update backend Minggu 7 |
| 19 | `4214b6d` | 2026-09-30 | feat: complete Week 5 route and access control |
| 20 | `d489ae9` | 2026-09-30 | tes again |
| 21 | `fa00980` | 2026-09-23 | Week 4 |
| 22 | `c90bfa4` | 2026-09-15 | add week 3 |
| 23 | `34b24e6` | 2026-09-13 | CRUD |
| 24 | `7f4efde` | 2026-09-13 | Implement database migration models factories and seeders |
| 25 | `a3f19c4` | 2026-09-08 | Selesaikan  Minggu 2 |
| 26 | `282d1c8` | 2026-09-08 | Selesaikan BUILD Minggu 2 |
| 27 | `84bbcb7` | 2026-09-03 | Update dokumentasi Minggu 1 |
| 28 | `a640e31` | 2026-09-02 | Minggu 1 Yuspa |

### Nova Reskianti (10241058) — 22 commit

| No | Commit | Tanggal | Pesan Commit |
|:--:|:---:|:---:|:---|
| 1 | `4710216` | 2026-12-09 | docs: tambah laporan akhir proyek kelompok 05 beserta lampiran |
| 2 | `a6f8b84` | 2026-12-06 | docs: catatan minggu 15 |
| 3 | `be61fda` | 2026-12-01 | docs: tambah catatan latihan read minggu 15 nova |
| 4 | `81968e1` | 2026-12-01 | style: seragamkan istilah ui dan bersihkan kode frontend |
| 5 | `3a87d5c` | 2026-12-01 | fix: perbaiki empty state dan responsivitas hp pada ui |
| 6 | `a070464` | 2026-12-01 | docs: perbaikan catatan |
| 7 | `30389e3` | 2026-11-24 | feat(test): tambah feature test form submission mahasiswa dan dokumen minggu 14 |
| 8 | `9de8a0b` | 2026-11-18 | fix(views): hapus blok php fallback dan bersihkan pengecekan defensif courses/show sesuai review pr 55 |
| 9 | `8f9b16c` | 2026-11-17 | docs: Update catatan  minggu 13 dan pasang pr template |
| 10 | `0b2552c` | 2026-11-10 | docs(deployment): tambah panduan produksi Railway/VPS dan perbaiki overflow dropdown notifikasi di HP |
| 11 | `86479ba` | 2026-11-03 | feat(ui): optimisasi performa matriks nilai, blade template hygiene, dan laporan minggu 11 Nova |
| 12 | `b2d6ed0` | 2026-10-28 | catatan Minggu 9 dan Minggu 10 |
| 13 | `791f282` | 2026-10-27 | feat(m3): Implementasi Sistem Tampilan Rekap Nilai Mahasiswa & Dosen |
| 14 | `ec82207` | 2026-10-11 | docs:week 67 |
| 15 | `3be6909` | 2026-10-10 | feat(ui): tambah tampilan Blade CRUD Assignment dan Material serta tombol aksi di course detail |
| 16 | `ebef0e3` | 2026-09-30 | catatan-week-5-nova-reskianti |
| 17 | `3bfa366` | 2026-09-23 | docs: add nova minggu 4 |
| 18 | `8b29e53` | 2026-09-22 | feat: implement user form requests, backend search, and pagination with query string |
| 19 | `ff6d890` | 2026-09-15 | docs: catatan week 3 |
| 20 | `a9e59df` | 2026-09-09 | add: course controller and update documentation |
| 21 | `2f40a3e` | 2026-09-04 | docs: add Nova week 2 |
| 22 | `8309eb0` | 2026-09-02 | nambahkan punya nova |

### Muhammad Zaldy Syah Firaz (10241054) — 20 commit

| No | Commit | Tanggal | Pesan Commit |
|:--:|:---:|:---:|:---|
| 1 | `6804389` | 2026-11-10 | fix(security): tutup switch-role di produksi, aktifkan trustProxies, dan bersihkan fallback tamu |
| 2 | `efd89f1` | 2026-11-04 | fix(performa): perbaiki lazy loading halaman detail mata kuliah dan lengkapi data ukur |
| 3 | `062f7c7` | 2026-11-04 | docs(performa): tambahkan catatan audit minggu 11 pada dokumen performa |
| 4 | `b4a0b8a` | 2026-11-04 | feat(performa): optimasi dashboard, cache statistik global, dan audit index minggu 11 |
| 5 | `a2ae3e7` | 2026-10-20 | feat: update dan destroy materi dengan pembersihan berkas fisik |
| 6 | `fbae4d7` | 2026-10-20 | feat: upload materi ke disk privat dan download berotorisasi |
| 7 | `e10864b` | 2026-10-10 | feat: add policy authorization |
| 8 | `29797a9` | 2026-10-10 | Tetapkan jalur frontend Blade + Livewire |
| 9 | `548fb3c` | 2026-10-07 | update: adding notifications and revising codes |
| 10 | `280b5b7` | 2026-10-06 | refaktor: pembaruan dependensi dan model |
| 11 | `a011e26` | 2026-10-06 | database: migrasi personal access tokens |
| 12 | `c31b9ec` | 2026-10-06 | konfigurasi: menambahkan sanctum |
| 13 | `4b35202` | 2026-10-06 | fitur: menambahkan form requests |
| 14 | `9ece3a0` | 2026-10-06 | fitur: menambahkan folder api resources |
| 15 | `4720051` | 2026-10-06 | fitur: menambahkan folder controllers api |
| 16 | `0451369` | 2026-10-06 | feat: Menambahkan rute api |
| 17 | `e4381e4` | 2026-09-22 | Create folder Request & Update Course Controller |
| 18 | `2458d2e` | 2026-09-07 | update file |
| 19 | `ee90894` | 2026-09-02 | commit: penambahan catatan zaldy |
| 20 | `bb9d883` | 2026-08-27 | commit pertama: setup laravel |

### Muhammad Farin Murtadho Syafiq (10241046) — 20 commit

| No | Commit | Tanggal | Pesan Commit |
|:--:|:---:|:---:|:---|
| 1 | `52ec897` | 2026-12-09 | docs: tambah catatan praktikum minggu 15 (integrasi dan latihan READ berpasangan) |
| 2 | `3257551` | 2026-12-09 | docs: tambah catatan praktikum minggu 14 (debugging dan testing basis data) |
| 3 | `2b809d3` | 2026-12-09 | docs: tambah catatan praktikum minggu 13 (kolaborasi git dan peer review) |
| 4 | `8ff8880` | 2026-12-09 | docs: tambah catatan praktikum minggu 11 (optimisasi performa dan indeks DB) |
| 5 | `a96563d` | 2026-12-09 | docs: tambah catatan praktikum minggu 10 (event, queue, notifikasi M3) |
| 6 | `d4cf811` | 2026-12-09 | docs: tambah catatan praktikum minggu 09 (upload berkas privat) |
| 7 | `e91885a` | 2026-12-09 | docs: tambah catatan praktikum minggu 07 (autentikasi, otorisasi M2) |
| 8 | `56ad9ec` | 2026-12-09 | docs: tambah catatan praktikum minggu 06 (REST API v1, Sanctum, Resource) |
| 9 | `7898aab` | 2026-12-09 | docs: tambah catatan praktikum minggu 05 (routing lanjutan, middleware, IDOR) |
| 10 | `e5341b2` | 2026-12-09 | docs: tambah catatan praktikum minggu 04 (session, validasi, pagination) |
| 11 | `cf33fd6` | 2026-12-09 | docs: tambah catatan praktikum minggu 03 (database, migrasi, relasi M1) |
| 12 | `f79c7f5` | 2026-12-09 | docs: tambah catatan praktikum minggu 02 (route, controller, view) |
| 13 | `a473a22` | 2026-11-25 | docs: menyelaraskan dokumentasi keamanan dan debugging dengan draf yuspa |
| 14 | `5a0988c` | 2026-11-25 | feat(test): implementasi seederless factories, feature test database integrity dan dokumen debugging minggu 14 |
| 15 | `5ce1aec` | 2026-11-18 | fix(seeder): selesaikan temuan peer review m13 dengan penguatan keamanan entrypoint, bulk attach, dan modularisasi seeder |
| 16 | `7c4b520` | 2026-11-10 | feat(seeder): refaktor DatabaseSeeder bebas faker dan tambah DemoAccountSeeder produksi |
| 17 | `2cbc3db` | 2026-11-04 | feat(database): menambahkan migrasi index performa untuk optimasi query |
| 18 | `0c46344` | 2026-09-14 | Add UsersController |
| 19 | `0d0cca4` | 2026-09-09 | Update index view |
| 20 | `dd1e5db` | 2026-09-02 | Menambahkan catatan minggu 1 Farin |



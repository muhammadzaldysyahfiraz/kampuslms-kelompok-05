# KampusLMS — Kelompok 05

Platform Learning Management System (LMS) berbasis web untuk mendukung alur perkuliahan akademik secara terstruktur (autentikasi multi-peran, manajemen mata kuliah, enrollment, distribusi materi privat, penugasan, pengumpulan berkas privat, penilaian, rekap nilai, notifikasi asinkron, dan REST API).

- **Aplikasi Live (HTTPS):** <https://digital-lightsalmon-kangaroo-15.hostingersite.com> *(bermigrasi dari Railway pada Minggu 15 karena batas kuota trial; lihat [`docs/deployment.md`](docs/deployment.md) & [`docs/integrasi.md`](docs/integrasi.md))*
- **Mata Kuliah:** SI2514024 — Pemrograman Web (Semester Ganjil 2026/2027)
- **Program Studi:** Sistem Informasi — Institut Teknologi Kalimantan (ITK)
- **Dosen Pengampu / Asdos:** Pak Aidil Saputra Kirsan / Kak Achmad Zaki Zaidan

---

## Anggota & Pembagian Kerja

Tabel di bawah mencerminkan pembagian tanggung jawab nyata dan selaras dengan riwayat commit pada repositori (`git shortlog -sn --no-merges HEAD` per tahap finalisasi Minggu 15):

| No | Nama Anggota | NIM | Peran | Bagian yang Dikerjakan | Akun GitHub & Alias Git | Non-Merge Commit |
|:--:|:---|:---:|:---|:---|:---|:---:|
| 1 | **Muhammad Rifa Al Rizqul Aulia** | 10241050 | Frontend Developer | Blade UI Materi, Tugas, Pengumpulan, Auth, Halaman Error Kustom (`403`, `404`, `419`, `500`), Empty State, Feature Test & Finalisasi `README.md` | [@rifarizqul-itk](https://github.com/rifarizqul-itk) (`rifarizqul-itk`) | 55+ |
| 2 | **Muhammad Yuspa Ardiansyah** | 10241052 | Backend Developer | Autentikasi Web & Sanctum, Middleware `EnsureUserHasRole`, Queue & Notifikasi, Deployment Docker/Railway, GitHub Actions CI & Uji Integrasi | [@ardiansyahyus24](https://github.com/ardiansyahyus24) (`ardiansyah24`) | 27+ |
| 3 | **Nova Reskianti** | 10241058 | Frontend Developer | Blade UI Dashboard, Navigasi, Mata Kuliah, Pengguna, Konsistensi UI/Bahasa, Responsivitas Layar HP & Pembersihan Aset Frontend | [@Novares06](https://github.com/Novares06) (`NovaRes06`) | 20+ |
| 4 | **Muhammad Zaldy Syah Firaz** | 10241054 | Backend Developer | Policy & Otorisasi IDOR, CRUD Controller, Penilaian & Gradebook, REST API v1 (`/api/v1/*`), Audit Kode Bersih & Dokumentasi API/Keamanan | [@muhammadzaldysyahfiraz](https://github.com/muhammadzaldysyahfiraz) (`Muhammad Zaldy Syah Firaz`, `unknown`) | 20+ |
| 5 | **Muhammad Farin Murtadho Syafiq** | 10241046 | Database Engineer | Skema Migrasi & Constraint Integritas, Factory & Seeder (`DemoAccountSeeder`), Optimisasi Query/Indeks, Dokumentasi Performa & Debugging | [@muhammadfarin18](https://github.com/muhammadfarin18) (`muhammadfarin18`, `BerserkerGats`) | 8+ |

> **Catatan verifikasi Git:** Jumlah commit di atas berasal dari `git shortlog -sne --no-merges HEAD` (menggabungkan alamat email/alias milik anggota yang sama: `rifarizqul-itk` 34 + 21; `Muhammad Zaldy Syah Firaz` 19 + `unknown <10241054@student.itk.ac.id>` 1; `muhammadfarin18` 5 + `BerserkerGats` 3). Angka bertanda `+` akan terus bertambah seiring PR finalisasi Minggu 15 dari seluruh anggota.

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
- **Pendukung Tambahan:** REST API v1 berbasis Laravel Sanctum (`/api/v1/*`, dokumentasi di [`docs/api.md`](docs/api.md)) serta halaman error kustom lengkap (`403`, `404`, `419`, `500` *standalone*).

---

## Teknologi

| Lapisan | Teknologi |
|:---|:---|
| **Backend** | PHP `^8.4.1`, Laravel 12, Laravel Sanctum |
| **Database** | MySQL 8.x (lokal & produksi Railway), SQLite `:memory:` (test & CI) |
| **Frontend** | Blade Components (`<x-layout>`), Tailwind CSS v4, Vite |
| **Asinkron & Antrean** | Laravel Queue (`QUEUE_CONNECTION=database`), Supervisor (2 worker produksi) |
| **Deployment & CI** | Docker multi-stage (Node 20 + PHP 8.4 Apache), Railway (HTTPS), GitHub Actions |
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

### Catatan Praktikum Minggu 13–15

- [Laporan Praktikum Minggu 13 — Muhammad Rifa Al Rizqul Aulia](docs/minggu-13-Muhammad-Rifa-Al-Rizqul-Aulia.md)
- [Laporan Praktikum Minggu 13 — Nova Reskianti](docs/minggu-13-Nova-Reskianti.md)
- [Laporan Praktikum Minggu 13 — Muhammad Yuspa Ardiansyah](docs/minggu-13-Muhammad-Yuspa-Ardiansyah.md)
- [Catatan Praktikum Minggu 14 — Nova Reskianti](docs/minggu-14-Nova-Reskianti.md)
- [Catatan Praktikum Minggu 14 — Muhammad Yuspa Ardiansyah](docs/minggu-14-Muhammad-Yuspa-Ardiansyah.md)
- [Catatan Praktikum Minggu 15 — Nova Reskianti](docs/minggu-15-Nova-Reskianti.md)
- [Catatan Praktikum Minggu 15 — Muhammad Yuspa Ardiansyah](docs/minggu-15-Muhammad-Yuspa-Ardiansyah.md)
- [Catatan Praktikum Minggu 15 — Muhammad Rifa Al Rizqul Aulia](docs/minggu-15-Muhammad-Rifa-Al-Rizqul-Aulia.md)

---

## Lisensi

Proyek ini dikembangkan untuk kebutuhan akademik mata kuliah Pemrograman Web (SI2514024), Program Studi Sistem Informasi, Institut Teknologi Kalimantan.

# Laporan Akhir Proyek Pemrograman Web: KampusLMS (Kelompok 05)

| Informasi | Keterangan |
| :--- | :--- |
| Mata Kuliah | SI2514024: Pemrograman Web (Semester Ganjil 2026/2027) |
| Program Studi | Sistem Informasi: Institut Teknologi Kalimantan (ITK) |
| Kelompok | 05 |
| Dosen Pengampu / Asdos | Aidil Saputra Kirsan / Achmad Zaki Zaidan |
| Tanggal Finalisasi | 9 Desember 2026 |
| Repositori GitHub | https://github.com/muhammadzaldysyahfiraz/kampuslms-kelompok-05 |
| URL Aplikasi Produksi |https://digital-lightsalmon-kangaroo-15.hostingersite.com |

**Anggota Kelompok 05:**
1. **Muhammad Farin Murtadho Syafiq** (NIM 10241046)
2. **Muhammad Rifa Al Rizqul Aulia** (NIM 10241050)
3. **Muhammad Yuspa Ardiansyah** (NIM 10241052)
4. **Muhammad Zaldy Syah Firaz** (NIM 10241054)
5. **Nova Reskianti** (NIM 10241058)

---

## Daftar Isi

- [Bab 1. Pendahuluan](#bab-1-pendahuluan)
 - [1.1 Latar Belakang](#11-latar-belakang)
 - [1.2 Tujuan Pengembangan](#12-tujuan-pengembangan)
 - [1.3 Ruang Lingkup Sistem](#13-ruang-lingkup-sistem)
- [Bab 2. Analisis Kebutuhan](#bab-2-analisis-kebutuhan)
 - [2.1 Peran Pengguna dan Hak Akses](#21-peran-pengguna-dan-hak-akses)
 - [2.2 Fitur Wajib (F1 sampai F10)](#22-fitur-wajib-f1f10)
 - [2.3 Fitur Diferensiasi Kelompok](#23-fitur-diferensiasi-kelompok)
 - [2.4 Batasan Sistem](#24-batasan-sistem)
- [Bab 3. Perancangan Sistem](#bab-3-perancangan-sistem)
 - [3.1 Arsitektur Aplikasi](#31-arsitektur-aplikasi)
 - [3.2 Perancangan Basis Data (ERD & Integritas Relasi)](#32-perancangan-basis-data-erd--integritas-relasi)
 - [3.3 Struktur Route Web](#33-struktur-route-web)
 - [3.4 Kontrak REST API v1](#34-kontrak-rest-api-v1)
- [Bab 4. Implementasi dan Keputusan Teknis](#bab-4-implementasi-dan-keputusan-teknis)
 - [4.1 Tumpukan Teknologi](#41-tumpukan-teknologi)
 - [4.2 Keputusan Arsitektur Penting Beserta Alasannya](#42-keputusan-arsitektur-penting-beserta-alasannya)
 - [4.3 Optimasi Performa Query, Caching, dan Indexing](#43-optimasi-performa-query-caching-dan-indexing)
- [Bab 5. Pengujian dan Integrasi Berkelanjutan (CI)](#bab-5-pengujian-dan-integrasi-berkelanjutan-ci)
 - [5.1 Strategi dan Cakupan Automated Testing](#51-strategi-dan-cakupan-automated-testing)
 - [5.2 Temuan Debugging dan Pengujian Regresi](#52-temuan-debugging-dan-pengujian-regresi)
 - [5.3 Pipeline GitHub Actions CI](#53-pipeline-github-actions-ci)
- [Bab 6. Keamanan Aplikasi](#bab-6-keamanan-aplikasi)
 - [6.1 Lapisan Pertahanan Akses & Pencegahan IDOR](#61-lapisan-pertahanan-akses--pencegahan-idor)
 - [6.2 Keamanan Input, Autentikasi, dan Penyimpanan Berkas](#62-keamanan-input-autentikasi-dan-penyimpanan-berkas)
- [Bab 7. Deployment Produksi](#bab-7-deployment-produksi)
 - [7.1 Arsitektur Docker (Railway) & Migrasi Produksi ke Hostinger](#71-arsitektur-docker-railway--migrasi-produksi-ke-hostinger)
 - [7.2 Kendala Deployment Nyata dan Solusinya](#72-kendala-deployment-nyata-dan-solusinya)
- [Bab 8. Refleksi Kelompok](#bab-8-refleksi-kelompok)
 - [8.1 Hal yang Berjalan Baik](#81-hal-yang-berjalan-baik)
 - [8.2 Kegagalan, Kendala, dan Evaluasi Jujur](#82-kegagalan-kendala-dan-evaluasi-jujur)
 - [8.3 Apa yang Akan Dilakukan Berbeda](#83-apa-yang-akan-dilakukan-berbeda)
- [Bab 9. Pembagian Kerja Anggota](#bab-9-pembagian-kerja-anggota)
 - [9.1 Matriks Kontribusi Nyata & Statistik Riwayat Git](#91-matriks-kontribusi-nyata--statistik-riwayat-git)
 - [9.2 Rincian Peran dan Artefak per Anggota](#92-rincian-peran-dan-artefak-per-anggota)
- [Bab 10. Lampiran](#bab-10-lampiran)
 - [Lampiran A. Bukti Tangkapan Layar & Verifikasi Antarmuka](#lampiran-a-bukti-tangkapan-layar--verifikasi-antarmuka)
 - [Lampiran B. Keluaran Pengujian Otomatis & Verifikasi Produksi](#lampiran-b-keluaran-pengujian-otomatis--verifikasi-produksi)
 - [Lampiran C. Daftar Dokumen Teknis & Arsip Anggota](#lampiran-c-daftar-dokumen-teknis--arsip-anggota)

---

## Bab 1. Pendahuluan

### 1.1 Latar Belakang

Penyelenggaraan perkuliahan di perguruan tinggi memerlukan alur akademik yang terpusat dan terdokumentasi: distribusi materi kuliah, pengelolaan penugasan dengan tenggat waktu yang jelas, pengumpulan berkas jawaban mahasiswa, pemberian nilai beserta umpan balik dosen, hingga rekapitulasi nilai kelas. Ketika proses tersebut tersebar di berbagai kanal terpisah seperti grup pesan instan, surel, dan penyimpanan daring manual, muncul berbagai risiko seperti keterlambatan informasi tugas, kebocoran berkas tugas antar-mahasiswa, serta kesulitan melacak status pengumpulan dan penilaian secara akurat.

KampusLMS dikembangkan oleh Kelompok 05 menggunakan Laravel 12 sebagai platform *Learning Management System* terintegrasi. Sistem ini dirancang sejak perancangan skema basis data hingga *deployment* produksi agar tiga peran utama akademik (Admin, Dosen, dan Mahasiswa) dapat berkolaborasi pada satu aplikasi web dan REST API yang aman, responsif di perangkat desktop maupun seluler, serta tervalidasi oleh pengujian otomatis.

### 1.2 Tujuan Pengembangan

1. Membangun aplikasi *Learning Management System* utuh yang memenuhi sepuluh fitur wajib spesifikasi KampusLMS (F1 sampai F10) beserta satu fitur diferensiasi kelompok berupa Kurasi Sumber Belajar Tambahan & Penanda "Sudah Dibaca" (`#17`).
2. Menerapkan pertahanan keamanan berlapis (*defense-in-depth*) melalui *role middleware*, *scoped route model binding*, *Authorization Policies*, serta penyimpanan berkas privat di disk `local` untuk mencegah celah *Insecure Direct Object Reference* (IDOR).
3. Menyediakan layanan REST API `/api/v1` berbasis token Laravel Sanctum yang selaras dengan aturan otorisasi aplikasi web.
4. Menjaga kualitas, performa, dan keandalan aplikasi melalui eliminasi N+1 query (`Model::preventLazyLoading`), pengindeksan basis data, antrean notifikasi asinkron (`database queue`), *automated testing* PHPUnit, pipeline GitHub Actions CI, dan *deployment* produksi HTTPS.

### 1.3 Ruang Lingkup Sistem

Ruang lingkup KampusLMS mencakup autentikasi sesi web dan token API, manajemen akun pengguna dengan *soft deletes*, manajemen mata kuliah, pendaftaran peserta (*enrollment*), pengelolaan materi perkuliahan (berkas privat maupun tautan eksternal), pembuatan tugas (`draft`/`published`) dan pengumpulan berkas privat beserta pelacakan keterlambatan (`is_late`), penilaian dan umpan balik dosen, rekap nilai (*gradebook*) matriks dosen dan transkrip mahasiswa, kurasi sumber belajar tambahan dengan penanda status baca, notifikasi *in-app* asinkron, serta dashboard adaptif per peran. Sesuai batasan spesifikasi proyek mata kuliah, fitur di luar lingkup inti seperti konferensi video, pembayaran, *real-time chat*, dan aplikasi *mobile native* tidak disertakan.

---

## Bab 2. Analisis Kebutuhan

### 2.1 Peran Pengguna dan Hak Akses

Aplikasi membagi pengguna ke dalam tiga peran (`admin`, `dosen`, dan `mahasiswa`) dengan pemisahan wewenang yang ditegakkan pada level rute, controller, dan 7 kelas *Policy*.

**Tabel 2.1 Matriks Peran dan Wewenang Pengguna**

| Aktivitas / Modul | Admin | Dosen | Mahasiswa |
| :--- | :---: | :---: | :---: |
| Mengelola CRUD akun pengguna & menetapkan `role` | Ya | Tidak | Tidak |
| Membuat, mengubah, dan menghapus mata kuliah | Ya | Tidak | Tidak |
| Mengelola pendaftaran (*enrollment*) mahasiswa | Semua MK | Hanya MK yang diampu | Tidak |
| Mengelola materi & sumber belajar tambahan | Semua MK | Hanya MK yang diampu | Baca & tandai "Sudah Dibaca" (MK diikuti) |
| Membuat, mengubah, dan menghapus tugas | Semua MK | Hanya MK yang diampu | Lihat tugas *published* (MK diikuti) |
| Mengunggah berkas pengumpulan tugas (*submission*) | Tidak | Tidak | Hanya MK diikuti & tugas *published* |
| Memberi nilai (`score`) dan umpan balik | Tidak | Hanya MK yang diampu | Lihat nilai & umpan balik miliknya sendiri |
| Mengunduh berkas privat materi & *submission* | Semua berkas | Berkas pada MK yang diampu | Materi MK diikuti & *submission* miliknya |

### 2.2 Fitur Wajib (F1 sampai F10)

**Tabel 2.2 Pemenuhan Fitur Wajib Spesifikasi KampusLMS**

| Kode | Modul Wajib | Implementasi pada KampusLMS Kelompok 05 | Status |
| :---: | :--- | :--- | :---: |
| F1 | Autentikasi & Role | Login/logout web & API Sanctum, `throttle:5,1`, pesan gagal login seragam (anti *user enumeration*), regenerasi sesi (`session()->regenerate()`), middleware `EnsureUserHasRole`, dan 7 kelas *Policy*. | Selesai |
| F2 | Manajemen Pengguna | CRUD pengguna oleh Admin (`/users`), pencarian & filter peran, pembatasan `role` pada form tervalidasi, serta `SoftDeletes` untuk menjaga riwayat akademik. | Selesai |
| F3 | Mata Kuliah | CRUD mata kuliah oleh Admin (`/courses`), kode unik, SKS, status (`active`/`archived`), pencarian, dan penugasan dosen pengampu (`lecturer_id` dengan `restrictOnDelete`). | Selesai |
| F4 | Enrollment | Pendaftaran & pengeluaran mahasiswa pada kelas oleh Admin/Dosen pengampu; *unique composite* `(course_id, user_id)` mencegah pendaftaran ganda. | Selesai |
| F5 | Materi | Unggah berkas privat (`PDF`, `PPTX`, `DOCX`) ke disk `local` (`storage/app/private`) atau tautan eksternal; unduhan wajib melewati `MaterialPolicy@view`. | Selesai |
| F6 | Tugas | Pembuatan tugas (`draft`/`published`), tenggat waktu (`due_at`), `max_score`, opsi `allow_late`, pengumpulan berkas privat (`PDF`, `DOC`, `DOCX`, maks. 5 MB di Web), dan penandaan otomatis `is_late`. | Selesai |
| F7 | Penilaian | Penilaian *upsert* (`score` + `feedback`) oleh dosen pengampu melalui Web maupun API (`PUT /api/v1/submissions/{submission}/grade`) disertai event `GradeReleased`. | Selesai |
| F8 | Rekap Nilai | Matriks *gradebook* kelas untuk dosen (`/dosen/courses/{course}/grades`) dengan rata-rata tugas dan kelas bebas *division by zero*, serta transkrip nilai pribadi mahasiswa (`/mahasiswa/grades`). | Selesai |
| F9 | Notifikasi | Event `AssignmentPublished` dan `GradeReleased` diproses secara asinkron via `ShouldQueue` (`database` queue) menjadi notifikasi *in-app* tanpa menyertakan angka `score` di payload; dilengkapi *polling* badge *unread* di navbar. | Selesai |
| F10 | Dashboard | Dashboard adaptif (`/dashboard`) untuk Admin, Dosen, dan Mahasiswa dengan ringkasan metrik aksi per peran serta *caching* statistik global (`Cache::remember` 10 menit). | Selesai |

### 2.3 Fitur Diferensiasi Kelompok

Kelompok 05 mengimplementasikan fitur diferensiasi Kurasi Sumber Belajar Tambahan & Penanda "Sudah Dibaca" (`#17`) yang memperluas fungsionalitas perkuliahan tanpa mengubah satu pun kolom pada 8 tabel inti wajib:

1. **Dua Tabel Ekstensi Khusus:** Menambahkan tabel `learning_resources` (`id`, `course_id`, `created_by`, `title`, `url`, `category`, `description`, `timestamps`) dan `learning_resource_reads` (`id`, `learning_resource_id`, `user_id`, `read_at`, `timestamps` dengan *unique constraint* `[learning_resource_id, user_id]`).
2. **Kurasi Referensi oleh Dosen & Admin:** Dosen pengampu dan Admin dapat menambahkan/menghapus referensi eksternal terkurasi pada halaman detail mata kuliah dengan pilihan kategori (*Artikel*, *Video*, *Dokumentasi*, *Buku / E-Book*, *Lainnya*) serta validasi skema URL ketat (`http`/`https`) untuk mencegah injeksi tautan berbahaya (`javascript:`).
3. **Pelacakan Progres Baca Mahasiswa:** Mahasiswa yang terdaftar di mata kuliah dapat menandai atau membatalkan status "Sudah Dibaca" per sumber belajar, lengkap dengan indikator progres baca (`X/Y Dibaca`) dan penghitung jumlah pembaca untuk dosen. Seluruh akses dilindungi oleh `LearningResourcePolicy` anti-IDOR.

### 2.4 Batasan Sistem

- Ukuran unggahan berkas *submission* pada aplikasi Web dibatasi maksimal 5 MB (`PDF`, `DOC`, `DOCX`), sedangkan konfigurasi PHP produksi pada `docker/php/uploads.ini` disetel ke `upload_max_filesize = 25M` dan `post_max_size = 30M` agar berkas melebihi batas tetap tertangkap rapi oleh validasi Laravel (HTTP `422` / error form) dan bukan gagal mentah sebagai `PostTooLargeException`.
- Pengiriman tugas ulang (*resubmission*) ditolak apabila tugas melewati `due_at` dan `allow_late = false`, serta menjaga keunikan entri per mahasiswa per tugas melalui constraint `(assignment_id, user_id)`.
- Akses `/switch-role/{role}` dibatasi hanya pada environment `local` dan `testing` serta ditolak dengan `404 Not Found` apabila `app()->environment(['local', 'testing'])` bernilai salah.

---

## Bab 3. Perancangan Sistem

### 3.1 Arsitektur Aplikasi

KampusLMS menerapkan arsitektur berlapis (*Layered MVC + Policy + Event/Queue*) di atas Laravel 12 yang melayani klien peramban web (sesi terautentikasi + Blade + Tailwind CSS v4) dan klien REST API v1 (*Bearer Token* Laravel Sanctum + JSON).

**Gambar 3.1 Diagram Arsitektur Tingkat Tinggi KampusLMS**

```mermaid
flowchart LR
 subgraph Klien["Kanal Pengguna"]
 W["Browser Web (Admin / Dosen / Mahasiswa)"]
 A["Klien API (Bearer Token)"]
 end

 subgraph LapisanAkses["Routing & Keamanan"]
 RW["routes/web.php (session + CSRF + throttle)"]
 RA["routes/api.php (/api/v1 + Sanctum + throttle)"]
 MW["Middleware auth, role, & scopeBindings()"]
 PL["FormRequest Validation & 7 Authorization Policies"]
 end

 subgraph Inti["Logika Bisnis"]
 CT["Controllers (Web & Api)"]
 EV["Events & Queued Listeners (ShouldQueue)"]
 end

 subgraph Infrastruktur["Penyimpanan & Pekerja Latar"]
 DB[("MySQL 8 / SQLite :memory:")]
 FS[("Private Disk storage/app/private")]
 QW["Queue Worker (Supervisor / Cron database queue)"]
 end

 W --> RW --> MW
 A --> RA --> MW
 MW --> PL --> CT
 CT --> DB
 CT --> FS
 CT --> EV --> QW --> DB
```

### 3.2 Perancangan Basis Data (ERD & Integritas Relasi)

Skema basis data terdiri atas 8 tabel inti spesifikasi (`users`, `courses`, `course_user`, `materials`, `assignments`, `submissions`, `grades`, `notifications`), 2 tabel fitur diferensiasi (`learning_resources`, `learning_resource_reads`), serta tabel infrastruktur Laravel (`cache`, `jobs`, `personal_access_tokens`, `sessions`).

**Gambar 3.2 Entity-Relationship Diagram (ERD) Basis Data KampusLMS**

```mermaid
erDiagram
 users ||--o{ courses : "mengampu (lecturer_id)"
 users ||--o{ course_user : "mendaftar"
 users ||--o{ assignments : "membuat (created_by)"
 users ||--o{ submissions : "mengumpulkan"
 users ||--o{ grades : "menilai (graded_by)"
 users ||--o{ notifications : "menerima"
 users ||--o{ learning_resources : "mengkurasi (created_by)"
 users ||--o{ learning_resource_reads : "menandai baca"

 courses ||--o{ course_user : "memiliki peserta"
 courses ||--o{ materials : "memiliki materi"
 courses ||--o{ assignments : "memiliki tugas"
 courses ||--o{ learning_resources : "memiliki referensi"

 learning_resources ||--o{ learning_resource_reads : "dibaca oleh"
 assignments ||--o{ submissions : "menerima"
 submissions ||--o| grades : "memiliki 1 nilai (unique)"

 users {
 bigint id PK
 string name
 string email UK
 enum role "admin|dosen|mahasiswa"
 string nim_nip UK
 timestamp deleted_at
 }
 courses {
 bigint id PK
 string code UK
 string name
 tinyint sks
 bigint lecturer_id FK
 enum status "active|archived"
 }
 course_user {
 bigint id PK
 bigint course_id FK
 bigint user_id FK
 timestamp enrolled_at
 }
 materials {
 bigint id PK
 bigint course_id FK
 string title
 enum type "file|link"
 string file_path
 string url
 }
 assignments {
 bigint id PK
 bigint course_id FK
 bigint created_by FK
 string title
 datetime due_at
 tinyint max_score
 boolean allow_late
 enum status "draft|published"
 }
 submissions {
 bigint id PK
 bigint assignment_id FK
 bigint user_id FK
 string file_path
 datetime submitted_at
 boolean is_late
 }
 grades {
 bigint id PK
 bigint submission_id FK "unique"
 bigint graded_by FK
 decimal score
 text feedback
 datetime graded_at
 }
 learning_resources {
 bigint id PK
 bigint course_id FK
 bigint created_by FK
 string title
 string url
 string category
 text description
 }
 learning_resource_reads {
 bigint id PK
 bigint learning_resource_id FK
 bigint user_id FK
 timestamp read_at
 }
```

Keputusan integritas kunci asing (*foreign key*) yang diterapkan pada migrasi database:
- `courses.lecturer_id` menggunakan `restrictOnDelete()` agar akun dosen yang masih mengampu mata kuliah tidak dapat dihapus permanen secara langsung dan merusak jejak akademik.
- `materials.course_id`, `assignments.course_id`, dan `learning_resources.course_id` menggunakan `cascadeOnDelete()` agar data turunan ikut bersih dan tidak menjadi *orphan data* ketika mata kuliah dihapus.
- `grades.submission_id` diberi UNIQUE constraint karena relasi pengumpulan dan nilai bersifat satu-ke-satu (*1-to-1*).
- `[course_id, user_id]` pada `course_user`, `[assignment_id, user_id]` pada `submissions`, dan `[learning_resource_id, user_id]` pada `learning_resource_reads` diberi UNIQUE komposit untuk mencegah duplikasi pendaftaran, pengumpulan ganda, maupun penandaan baca ganda.

### 3.3 Struktur Route Web

Route web pada `routes/web.php` dikelompokkan berdasarkan peran dan dilindungi middleware otorisasi serta `scopeBindings()`:

**Tabel 3.1 Pengelompokan Struktur Route Web**

| Grup / Prefix | Middleware | Cakupan Route Utama |
| :--- | :--- | :--- |
| Publik (`/`, `/login`, `/tentang`) | `guest` pada `/login`, `throttle:5,1` pada `POST /login` | Redirect beranda ke dashboard/login, autentikasi pengguna, dan halaman profil tim (`/tentang`). |
| Lokal/Testing (`/switch-role/{role}`) | Hanya terdaftar jika `app()->environment(['local', 'testing'])` | Pembantu demo lokal; otomatis tidak terdaftar dan ditolak `404` di produksi. |
| Terautentikasi Umum | `auth` | `POST /logout`, `/dashboard` adaptif 3 peran, `/notifications` (`index`, `read`, `read-all`, `poll`, `destroy`), katalog `/courses`, serta unduhan berkas privat materi & *submission*. |
| Manajemen Admin (`/users`, `/courses` CUD) | `auth`, `role:admin` | CRUD akun pengguna (`/users`) serta pembuatan, pembaruan, dan penghapusan mata kuliah (`/courses`). |
| Manajemen Dosen & Admin (`/courses/{course}/...`) | `auth`, `role:admin,dosen` | Pengelolaan *enrollment*, materi, tugas, penilaian *submission*, rekap nilai kelas (`/dosen/courses/{course}/grades`), dan kurasi sumber belajar (`learning-resources`). |
| Mahasiswa (`/assignments/{assignment}/submit`, `/mahasiswa/grades`) | `auth`, `role:mahasiswa` (dan `role:admin,dosen,mahasiswa` untuk toggle baca) | Pengumpulan tugas mahasiswa, transkrip nilai pribadi (`/mahasiswa/grades`), serta penanda "Sudah Dibaca" sumber belajar. |

### 3.4 Kontrak REST API v1

Seluruh endpoint API berada di bawah prefix `/api/v1` pada `routes/api.php` dan dibatasi `throttle:60,1` (`throttle:5,1` khusus endpoint login). Rincian lengkap tersedia di [`docs/api.md`](api.md).

**Tabel 3.2 Ringkasan Kontrak Endpoint REST API v1**

| No | Method & Endpoint | Hak Akses | Fungsi Utama |
| :---: | :--- | :--- | :--- |
| 1 | `POST /api/v1/auth/login` | Publik (`throttle:5,1`) | Autentikasi email/password dan penerbitan token Sanctum. |
| 2 | `POST /api/v1/auth/logout` | Semua peran (`auth:sanctum`) | Mencabut token Sanctum yang sedang digunakan. |
| 3 | `GET /api/v1/me` | Semua peran | Mengambil profil pengguna yang sedang login. |
| 4 | `GET /api/v1/courses` | Semua peran (terfilter) | Daftar mata kuliah sesuai cakupan peran pengguna. |
| 5 | `GET /api/v1/courses/{id}` | Admin, Dosen pemilik, Mhs terdaftar | Detail mata kuliah beserta ringkasan relasinya. |
| 6 | `GET /api/v1/courses/{course}/materials` | Admin, Dosen pemilik, Mhs terdaftar | Daftar materi perkuliahan pada mata kuliah terkait. |
| 7 | `GET /api/v1/courses/{course}/assignments` | Admin, Dosen pemilik, Mhs terdaftar | Daftar tugas (mahasiswa hanya melihat tugas berstatus `published`). |
| 8 | `POST /api/v1/assignments` | Dosen pemilik / Admin | Membuat tugas baru pada mata kuliah. |
| 9 | `PUT/PATCH /api/v1/assignments/{assignment}` | Dosen pemilik / Admin | Memperbarui data tugas. |
| 10 | `DELETE /api/v1/assignments/{assignment}` | Dosen pemilik / Admin | Menghapus tugas. |
| 11 | `GET /api/v1/assignments/{assignment}/submissions` | Dosen pemilik / Admin | Melihat daftar pengumpulan mahasiswa pada suatu tugas. |
| 12 | `POST /api/v1/assignments/{assignment}/submissions` | Mahasiswa terdaftar | Mengunggah berkas pengumpulan tugas (`multipart/form-data`). |
| 13 | `PUT /api/v1/submissions/{submission}/grade` | Dosen pemilik | Memberi atau memperbarui nilai & umpan balik (*upsert*). |
| 14 | `GET /api/v1/notifications` & `POST /api/v1/notifications/{id}/read` | Semua peran (milik sendiri) | Mengambil daftar notifikasi dan menandai notifikasi telah dibaca. |

---

## Bab 4. Implementasi dan Keputusan Teknis

### 4.1 Tumpukan Teknologi

- **Backend & Bahasa:** Laravel 12 di atas PHP `^8.4.1` (dijalankan pada PHP 8.4 di GitHub Actions CI dan lingkungan produksi).
- **Antarmuka Pengguna:** Blade Components (`<x-layout>`), Tailwind CSS v4, dan Vite untuk kompilasi aset statis ke `public/build/`. Sesuai [`docs/jalur-frontend.md`](jalur-frontend.md), seluruh halaman UI dibangun murni menggunakan Blade + Tailwind CSS tanpa komponen Livewire aktif.
- **Autentikasi API:** Laravel Sanctum dengan *Personal Access Tokens*.
- **Basis Data & Antrean:** MySQL 8.x (lokal Laragon/Herd dan produksi) serta SQLite `:memory:` (untuk isolasi PHPUnit); *Database Driver* (`QUEUE_CONNECTION=database`) untuk antrean notifikasi dan cache.

### 4.2 Keputusan Arsitektur Penting Beserta Alasannya

1. **Memilih Jalur Blade + Tailwind CSS v4 (Tanpa Livewire)**
 - *Keputusan:* Seluruh antarmuka web di `resources/views` dibangun dengan Blade dan Tailwind CSS v4 melalui Vite, meskipun paket `livewire/livewire` sempat tercantum di `composer.json`.
 - *Alasan:* Blade terintegrasi langsung dengan controller dan `@can` policy Laravel 12 tanpa kompleksitas *state* tambahan maupun ketidaksesuaian versi Livewire 3 vs 4 pada spesifikasi modul.
2. **Penyimpanan Berkas Akademik pada Disk Privat (`storage/app/private`)**
 - *Keputusan:* Berkas materi dan *submission* mahasiswa disimpan pada disk `local` privat, bukan di `storage/app/public`.
 - *Alasan:* Mencegah akses langsung via URL publik tanpa autentikasi. Setiap unduhan wajib melewati controller yang memverifikasi otorisasi (`MaterialPolicy` / `SubmissionPolicy`) sebelum memanggil `Storage::download()`.
3. **Mengaktifkan `Model::preventLazyLoading(! app()->isProduction())`**
 - *Keputusan:* Pencegahan *lazy loading* diaktifkan pada `AppServiceProvider::boot()` di luar environment produksi.
 - *Alasan:* Setiap potensi bug N+1 query di Blade maupun controller langsung terdeteksi sebagai *exception* saat pengembangan lokal dan pengujian CI.
4. **Pengamanan Kredensial Demo Produksi via `DemoAccountSeeder`**
 - *Keputusan:* Kata sandi akun demo di lingkungan produksi wajib diisi melalui variabel lingkungan `DEMO_ADMIN_PASSWORD`, `DEMO_DOSEN_PASSWORD`, dan `DEMO_MAHASISWA_PASSWORD`, dan aplikasi menolak menyala jika salah satunya kosong atau masih menggunakan nilai lemah/default (`password`).
 - *Alasan:* Menghilangkan risiko akun demo memakai kredensial standar yang mudah ditebak di server produksi.
5. **Privasi Nilai pada Payload Notifikasi Antrean**
 - *Keputusan:* Listener `SendGradeNotification` (`GradeReleasedNotification`) mengirimkan notifikasi *in-app* ke mahasiswa bahwa nilai telah dirilis tanpa menyimpan angka `score` di dalam payload JSON tabel `notifications`.
 - *Alasan:* Menjaga privasi data nilai mahasiswa agar tidak terekspos pada endpoint daftar notifikasi maupun log antrean.

### 4.3 Optimasi Performa Query, Caching, dan Indexing

Pengukuran performa dilakukan pada dataset pengujian berisi 36 pengguna, 5 mata kuliah, 18 tugas, dan 125 berkas pengumpulan (rincian lengkap di [`docs/performa.md`](performa.md)), serta diperkuat migrasi `2026_11_03_000001_add_performance_indexes.php`.

**Tabel 4.1 Ringkasan Dampak Optimasi Performa Utama**

| Halaman / Area | Masalah Awal | Perbaikan yang Diterapkan | Dampak Terukur |
| :--- | :--- | :--- | :--- |
| Detail Mata Kuliah (`/courses/{id}`) | Error 500 akibat `@can('update', $material)` memicu *lazy loading* `$material->course`. | Menambahkan eager loading `materials.course` dan `assignments.course` di `CourseController::show`. | Error 500 hilang; query stabil 11 query (45,6 ms). |
| Rekap Nilai Kelas Dosen (`/dosen/courses/{id}/grades`) | Query $N \times M$ per sel mahasiswa × tugas (87 query pada awal pengembangan). | Strategi *In-Memory Matrix*: 1 query assignments, 1 query students, 1 query submissions + eager load `grade.grader` & `student`. | Query turun 87 → 10 query (< 15 target modul); waktu 1.400 ms → 40,9 ms. |
| Dashboard Mahasiswa & Dosen (`/dashboard`) | *Over-fetching* koleksi peserta dan query agregasi berulang tiap kunjungan. | `withCount()`, penggabungan query database, dan `Cache::remember('dashboard.global_counts', 10 menit)` dengan invalidasi model event. | Mahasiswa: 49 → 18 query (99,3 ms → 38,2 ms). Dosen: 51 → 19 query (80,2 ms → 36,5 ms). |
| Detail Tugas (`/assignments/{id}`) | `$assignment->course->hasStudent($user)` dipanggil di Blade sehingga memicu query dari view. | Dihitung sekali di `AssignmentController` lalu dikirim ke view sebagai `$isEnrolled`. | Query turun 15 → 13 query (68,2 ms → 55,4 ms). |
| Filter & Polling Notifikasi | *Full table scan* pada `submissions.user_id`, `courses.status`, `assignments.status`, dan `notifications.read_at`. | Penambahan indeks `idx_submissions_user_id`, `idx_courses_status`, `idx_assignments_status`, dan `idx_notifications_unread`. | Uji `EXPLAIN` pada `submissions WHERE user_id = 5`: pembacaan turun 125 baris (`ALL`) → 4 baris (`ref`). |

Data sensitif seperti nilai & umpan balik, status keterlambatan (`is_late`), dan jumlah notifikasi belum dibaca sengaja tidak di-cache karena wajib selalu *real-time*.

---

## Bab 5. Pengujian dan Integrasi Berkelanjutan (CI)

### 5.1 Strategi dan Cakupan Automated Testing

Seluruh pengujian otomatis dijalankan di atas SQLite `:memory:` (`RefreshDatabase`) menggunakan Model Factories secara mandiri tanpa bergantung pada data seeder lokal. Total terdapat 19 berkas pengujian (1 *Unit Test* dan 18 *Feature Test*) yang menghasilkan 114 pengujian lulus dengan 713 assertion.

**Tabel 5.1 Ringkasan Cakupan Test Suite Proyek**

| Kelompok Pengujian | Berkas Pengujian | Fokus Verifikasi |
| :--- | :--- | :--- |
| Autentikasi, Keamanan & Seeder | `AuthTest`, `WeekTwelveSecurityTest`, `WeekTwelveSeederTest` | Login valid/gagal, anti *user enumeration*, invalidasi sesi logout, pemblokiran `/switch-role` di luar `local`/`testing`, dan validasi `DEMO_*_PASSWORD` produksi. |
| Otorisasi Policy, Akses & Anti-IDOR | `WeekFiveAccessTest`, `WeekNineFileTest`, `WeekThirteenDashboardScopeTest`, `WeekThirteenPeerReviewFixTest`, `WeekFourteenCoverageTest` | Matriks hak akses 3 peran, pemblokiran lintas dosen & mahasiswa non-peserta (`403`), *scoped binding* lintas mata kuliah (`404`), unduhan berkas privat, serta cakupan dashboard/navbar per peran. |
| Alur Tugas, Nilai & REST API | `SubmissionFormTest`, `WeekSixApiTest`, `WeekTenGradebookTest`, `WeekTenNotificationTest`, `WeekFourteenDatabaseTest` | Validasi tipe/ukuran berkas, penolakan telat, endpoint REST API v1, matriks *gradebook* & transkrip, antrean event notifikasi, serta *seederless factories* dan constraint FK. |
| Integrasi End-to-End, UI & Diferensiasi | `AuditPagesTest`, `WeekFifteenFrontendPolishTest`, `WeekFifteenIntegrationResilienceTest`, `LearningResourceTest` | Audit render halaman utama, halaman error kustom (`403`/`404`/`419`/`500`), *empty state*, nama berkas panjang, simulasi penuh 20 mahasiswa, skenario ketahanan BREAK #1 sampai #8, dan fitur diferensiasi `#17`. |

### 5.2 Temuan Debugging dan Pengujian Regresi

Selama tahap pengembangan hingga audit Minggu 14 sampai 15, tim menemukan dan mengunci sejumlah bug nyata dengan *regression test* (terdokumentasi di [`docs/debugging.md`](debugging.md) dan [`docs/integrasi.md`](integrasi.md)):

1. **Otorisasi `SubmissionPolicy::create` Memicu `ArgumentCountError`:** Signature method Policy tidak cocok dengan parameter array `[Submission::class, $assignment]` yang dikirim dari controller. Diperbaiki dan dikunci oleh `SubmissionFormTest::test_unregistered_student_cannot_submit_assignment`.
2. **Dashboard Dosen/Mahasiswa Menampilkan Data Lintas Kelas / Draft:** Fallback query dashboard sempat mengabaikan filter kepemilikan dosen dan status `published`. Diperbaiki dan dikunci oleh `WeekThirteenDashboardScopeTest`.
3. **Kegagalan Factory pada Database Bersih Tanpa Seeder:** Relasi foreign key pada factory awalnya memakai `inRandomOrder()->value('id')` yang menghasilkan `NULL` pada DB kosong. Diperbaiki dengan *closure fallback* otomatis dan dikunci oleh `WeekFourteenDatabaseTest`.
4. **Zona Waktu Aplikasi Hard-Coded `UTC` di `config/app.php`:** Menyebabkan selisih 7 jam terhadap waktu WIB saat mengevaluasi `due_at`. Diperbaiki ke `env('APP_TIMEZONE', 'Asia/Jakarta')` dan dikunci oleh `WeekFifteenIntegrationResilienceTest::test_break_7_application_timezone_defaults_to_asia_jakarta`.

### 5.3 Pipeline GitHub Actions CI

Pipeline CI pada [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) berjalan otomatis pada setiap `push` ke `main`, `dev`, `feat/*` serta `pull_request` ke `main`. Pipeline menyiapkan Ubuntu runner dengan PHP 8.4 dan Node.js 20, memasang dependensi Composer dan npm, menjalankan `npm run build`, memverifikasi bahwa berkas `.env` tidak ter-commit di Git, menguji `php artisan migrate:fresh --seed --force` serta reversibilitas `php artisan migrate:refresh --force` di SQLite, lalu mengeksekusi seluruh `php artisan test`.

---

## Bab 6. Keamanan Aplikasi

### 6.1 Lapisan Pertahanan Akses & Pencegahan IDOR

Audit keamanan dilakukan menyeluruh dan didokumentasikan pada [`docs/keamanan.md`](keamanan.md) dengan skenario pengujian `curl` langsung untuk setiap titik rawan IDOR. Pertahanan diterapkan dalam lima lapis:

1. **Route Middleware (`auth`, `auth:sanctum`, `role`):** Memastikan hanya pengguna terautentikasi dengan peran yang sesuai yang dapat masuk ke rute `/users`, `/courses`, `/dosen/*`, atau `/mahasiswa/*`.
2. **Scoped Route Model Binding (`scopeBindings()`):** Menjamin model anak (`material`, `assignment`) benar-benar berelasi dengan induk `{course}` pada URL sehingga manipulasi ID lintas kelas dijawab `404 Not Found`.
3. **Controller Authorization & `FormRequest`:** Memanggil `Gate::authorize()`, `abort_unless()`, atau `FormRequest::authorize()` sebelum memproses aksi.
4. **Laravel Authorization Policies:** Memverifikasi kepemilikan objek pada 7 kelas *Policy* (`UserPolicy`, `CoursePolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`, `LearningResourcePolicy`).
5. **Database-Level Query Scoping:** Daftar mata kuliah, tugas, nilai, dan notifikasi selalu difilter di level kueri SQL berdasarkan identitas pengguna yang login.

### 6.2 Keamanan Input, Autentikasi, dan Penyimpanan Berkas

- **Proteksi Brute-Force & User Enumeration:** Route `POST /login` dan `POST /api/v1/auth/login` dilindungi `throttle:5,1` (maks. 5 percobaan per menit), sementara rute API lainnya dibatasi `throttle:60,1`. Pesan gagal login diseragamkan agar penyerang tidak dapat menebak email yang terdaftar.
- **Proteksi Session, CSRF, XSS & Mass Assignment:** Login memanggil `session()->regenerate()` (anti *session fixation*), formulir web dilindungi `@csrf`, output Blade otomatis di-*escape* (`{{ ... }}`), serta field sensitif seperti `role` tidak dilepas bebas ke mass assignment.
- **Penyimpanan Privat & Halaman Error Kustom:** Berkas materi dan *submission* disimpan di `storage/app/private` dengan nama acak hasil hash dan hanya dapat diunduh setelah lolos otorisasi Policy. Halaman error kustom *standalone* (`403`, `404`, `419`, `500`) mencegah kebocoran informasi internal saat `APP_DEBUG=false` di produksi.

---

## Bab 7. Deployment Produksi

### 7.1 Arsitektur Docker (Railway) & Migrasi Produksi ke Hostinger

Pada Minggu 12, aplikasi pertama kali dideploy ke Railway menggunakan multi-stage `Dockerfile` (`node:20-alpine` untuk `npm run build` + `php:8.4-apache` dengan Supervisor untuk 2 proses `queue:work`). Namun pada Minggu 15, kredit trial Railway habis sehingga kedua service (`kampuslms` dan `MySQL`) berstatus `REMOVED`.

Untuk menjaga aplikasi tetap *live* dan dapat diakses saat evaluasi UAS, kelompok memigrasikan lingkungan produksi ke Hostinger Unlimited Web Hosting (`https://digital-lightsalmon-kangaroo-15.hostingersite.com`) dengan arsitektur:
- **Runtime & Web Server:** PHP 8.4 + LiteSpeed Web Server + MySQL 8 (`u227429118_kampuslms`).
- **Worker Antrean:** Cron Job terjadwal (`* * * * *`) menjalankan `php artisan queue:work --stop-when-empty` agar notifikasi pada tabel `jobs` tetap diproses secara berkala.
- **Keamanan Produksi:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Jakarta`, serta kata sandi akun demo diatur melalui `DEMO_*_PASSWORD`.

### 7.2 Kendala Deployment Nyata dan Solusinya

1. **Kredit Trial Railway Habis di Minggu 15:** Diselesaikan dengan migrasi penuh basis data, kode, dan variabel lingkungan ke Hostinger sebelum evaluasi integrasi akhir.
2. **Aset CSS/JS Vite Mengembalikan `404 Not Found` di LiteSpeed Shared Hosting:** Karena aturan `.htaccess` di root mengarahkan permintaan `/build/assets/*` ke `public/index.php` alih-alih `/public/build/assets/`. Diselesaikan dengan membuat symlink aset statis (`build`, `images`, `favicon.ico` ke `public/...`) serta menambahkan `RewriteCond %{REQUEST_FILENAME} !-f` di `.htaccess`, sambil memastikan `/.env` tetap mengembalikan `403 Forbidden`.
3. **Konflik Apache MPM pada Docker Awal & Ukuran Unggahan PHP:** Pada `Dockerfile`, konflik `mpm_event` vs `mpm_prefork` diatasi dengan menonaktifkan `mpm_event`/`mpm_worker` dan mengaktifkan `mpm_prefork` saja, sedangkan `docker/php/uploads.ini` menyetel `upload_max_filesize = 25M` dan `post_max_size = 30M` agar penolakan file > 5 MB tetap ditangani validasi Laravel.

---

## Bab 8. Refleksi Kelompok

### 8.1 Hal yang Berjalan Baik

1. **Integrasi End-to-End & Pengujian Otomatis yang Kuat:** Seluruh alur web 3 peran, REST API v1, antrean notifikasi, dan fitur diferensiasi `#17` berhasil disatukan dan dikunci oleh 114 automated tests (713 assertions) yang selalu diverifikasi oleh GitHub Actions CI.
2. **Pembagian Tanggung Jawab yang Jelas (Frontend, Backend, Database):** Pemisahan area kerja (Nova & Rifa di Blade UI/responsivitas/error pages, Yuspa & Zaldy di auth/policy/API/queue/deployment, serta Farin di skema/seeder/performa) meminimalkan konflik penggabungan kode (*merge conflict*).
3. **Kesiapan Menghadapi Uji Ketahanan (BREAK #1 sampai #8):** Pengujian sistematis mulai dari database kosong tanpa seeder, nama file panjang tanpa spasi, layar HP `375px`, hingga simulasi *queue worker* mati membuat tim lebih percaya diri saat migrasi server produksi.

### 8.2 Kegagalan, Kendala, dan Evaluasi Jujur

1. **Terlambat Menguji Alur Penuh di Server Produksi:** Kredit trial Railway habis menjelang Minggu 15 sehingga migrasi mendadak ke Hostinger memunculkan kendala baru yang tidak terjadi di lokal (aset Vite 404 karena `.htaccess` LiteSpeed).
2. **Zona Waktu `config/app.php` Masih `UTC` Hingga Minggu 15:** Perbedaan 7 jam terhadap WIB baru terdeteksi saat uji ketahanan BREAK #7 karena pengujian lokal sebelumnya tidak membandingkan tenggat waktu lintas zona waktu.
3. **Inkonsistensi Identitas Git & Komposisi Commit Awal:** Beberapa anggota sempat memiliki lebih dari satu alias email Git lokal (misalnya `rifarizqul-itk` dengan email student dan noreply, atau `Muhammad Zaldy Syah Firaz` dengan alias `unknown`) serta beberapa commit awal yang cukup besar sebelum konvensi *Conventional Commits* diterapkan konsisten.

### 8.3 Apa yang Akan Dilakukan Berbeda

1. **Menguji Deployment Produksi Lebih Awal & Berkala:** Melakukan *smoke test* alur lengkap di server produksi (termasuk aset Vite, cron queue, dan `.env` protection) sejak paruh awal semester, bukan menunggu pekan akhir.
2. **Menyeragamkan Konfigurasi Lingkungan & Identitas Git Sejak Minggu 1:** Memastikan `APP_TIMEZONE=Asia/Jakarta`, aturan `.htaccess`, dan `git config user.name` / `user.email` seluruh anggota seragam sejak awal proyek.
3. **Menjaga Ukuran Commit Tetap Atomik:** Memecah perubahan UI, backend, dan pengujian ke dalam commit kecil yang terpisah agar *code review* dan pelacakan regresi lebih mudah.

---

## Bab 9. Pembagian Kerja Anggota

### 9.1 Matriks Kontribusi Nyata & Statistik Riwayat Git

Data pada Tabel 9.1 diambil langsung dari `git shortlog -sne --no-merges HEAD` pada repositori Kelompok 05 (total 143 commit non-merge, termasuk 1 commit otomasi `copilot-swe-agent[bot]`):

**Tabel 9.1 Rekapitulasi Kontribusi Nyata Anggota Kelompok 05**

| No | Nama Anggota | NIM | Peran Utama | Commit Non-Merge | Fokus Modul & Artefak Utama |
| :---: | :--- | :---: | :--- | :---: | :--- |
| 1 | Muhammad Rifa Al Rizqul Aulia | 10241050 | Frontend Developer | 65 (45,5%) | Blade UI materi, tugas, pengumpulan, auth, halaman error kustom (`403`, `404`, `419`, `500`), *empty state*, fitur diferensiasi `#17` (UI & test), finalisasi `README.md`. |
| 2 | Muhammad Yuspa Ardiansyah | 10241052 | Backend Developer | 28 (19,6%) | Autentikasi Web & Sanctum, middleware `EnsureUserHasRole`, event/queue notifikasi, deployment Docker/Railway & Hostinger, GitHub Actions CI, `docs/integrasi.md`, `docs/deployment.md`. |
| 3 | Nova Reskianti | 10241058 | Frontend Developer | 21 (14,7%) | Blade UI `components/layout.blade.php`, `dashboard.blade.php`, `courses/*`, `users/*`, konsistensi UI/istilah Indonesia, responsivitas layar HP `375px`, pembersihan aset frontend, `docs/jalur-frontend.md`. |
| 4 | Muhammad Zaldy Syah Firaz | 10241054 | Backend Developer | 20 (14,0%) | Authorization Policies (`CoursePolicy`, `SubmissionPolicy`, `GradePolicy`, dll.), pencegahan IDOR, CRUD controller, gradebook, REST API v1 (`/api/v1/*`), `docs/api.md`, `docs/keamanan.md`. |
| 5 | Muhammad Farin Murtadho Syafiq | 10241046 | Database Engineer | 8 (5,6%) | Skema migrasi & constraint integritas, *seederless* factories & `DemoAccountSeeder`, optimisasi query/indeks DB, `docs/performa.md`, `docs/debugging.md`. |

> *Catatan identitas Git:* Pada `git shortlog`, commit milik Muhammad Rifa tercatat pada dua email (`182073356+rifarizqul-itk@users.noreply.github.com` = 44 dan `10241050@student.itk.ac.id` = 21); commit milik Muhammad Zaldy tercatat sebagai `Muhammad Zaldy Syah Firaz` (19) dan `unknown <10241054@student.itk.ac.id>` (1); serta commit milik Muhammad Farin tercatat sebagai `muhammadfarin18` (5) dan `BerserkerGats` (3).

### 9.2 Rincian Peran dan Artefak per Anggota

1. **Muhammad Rifa Al Rizqul Aulia (10241050):** Mengembangkan antarmuka materi, tugas, pengumpulan, login, halaman error kustom `403`/`404`/`419`/`500`, perapian *empty state* & nama berkas panjang (`WeekFifteenFrontendPolishTest`), serta implementasi fitur diferensiasi `#17` (`LearningResourceTest`) dan pembaruan `README.md`.
2. **Muhammad Yuspa Ardiansyah (10241052):** Mengembangkan sistem autentikasi sesi dan Sanctum, middleware peran, event/listener notifikasi antrean (`WeekTenNotificationTest`), infrastruktur Docker/Railway, migrasi produksi Hostinger, pipeline `.github/workflows/ci.yml`, serta uji integrasi penuh 20 mahasiswa (`WeekFifteenIntegrationResilienceTest`).
3. **Nova Reskianti (10241058):** Mengembangkan layout utama (`components/layout.blade.php`), dashboard adaptif 3 peran (`dashboard.blade.php`), serta halaman CRUD mata kuliah (`courses/*`) dan pengguna (`users/*`); memastikan responsivitas HP `375px` (`#mobile-nav-drawer`, `overflow-x-auto`, `break-words`), penyeragaman istilah Indonesia, `docs/jalur-frontend.md`, serta penyusunan Bab 8 dan Bab 10 laporan akhir.
4. **Muhammad Zaldy Syah Firaz (10241054):** Mengimplementasikan 7 kelas *Authorization Policy*, proteksi anti-IDOR dan *scoped binding*, logika controller CRUD dan *gradebook*, REST API v1 (`/api/v1/*`), serta dokumentasi `docs/api.md` dan `docs/keamanan.md`.
5. **Muhammad Farin Murtadho Syafiq (10241046):** Merancang skema migrasi beserta *foreign key* & indeks performa (`2026_11_03_000001_add_performance_indexes.php`), memperbaiki model factories agar berjalan tanpa seeder (`WeekFourteenDatabaseTest`), serta menyusun `docs/performa.md` dan `docs/debugging.md`.

---

## Bab 10. Lampiran

### Lampiran A. Bukti Tangkapan Layar & Verifikasi Antarmuka

**Gambar 10.1 Tampilan Dashboard Utama (Desktop)**

![Dashboard Desktop](img/dashboard-desktop.png)

**Gambar 10.2 Tampilan Responsif Layar HP 375px pada Halaman Mata Kuliah**

<img src="img/mobile-375px.png" alt="Tampilan Mobile 375px" width="300" />

**Gambar 10.3 Tampilan Empty State Halaman Mata Kuliah (`/courses?q=tidak-ada-data`)**

![Empty State Courses](img/empty-state-courses.png)

**Gambar 10.4 Bukti Status Hijau Pipeline GitHub Actions CI (`CI KampusLMS`)**

![GitHub Actions CI](img/ci-passed.png)

### Lampiran B. Keluaran Pengujian Otomatis & Verifikasi Produksi

**1. Hasil Eksekusi `php84 artisan test` (Diverifikasi 9 Desember 2026):**

```text
 PASS Tests\Unit\ExampleTest
 PASS Tests\Feature\AuditPagesTest
 PASS Tests\Feature\AuthTest
 PASS Tests\Feature\ExampleTest
 PASS Tests\Feature\LearningResourceTest
 PASS Tests\Feature\SubmissionFormTest
 PASS Tests\Feature\WeekFifteenFrontendPolishTest
 PASS Tests\Feature\WeekFifteenIntegrationResilienceTest
 PASS Tests\Feature\WeekFiveAccessTest
 PASS Tests\Feature\WeekFourteenCoverageTest
 PASS Tests\Feature\WeekFourteenDatabaseTest
 PASS Tests\Feature\WeekNineFileTest
 PASS Tests\Feature\WeekSixApiTest
 PASS Tests\Feature\WeekTenGradebookTest
 PASS Tests\Feature\WeekTenNotificationTest
 PASS Tests\Feature\WeekThirteenDashboardScopeTest
 PASS Tests\Feature\WeekThirteenPeerReviewFixTest
 PASS Tests\Feature\WeekTwelveSecurityTest
 PASS Tests\Feature\WeekTwelveSeederTest

 Tests: 114 passed (713 assertions)
 Duration: 84.10s
```

**2. Verifikasi Keamanan Server Produksi (`https://digital-lightsalmon-kangaroo-15.hostingersite.com` dari `docs/integrasi.md`):**
- `GET /` → `HTTP 302` → `/login`
- `GET /login` & `GET /tentang` & `GET /up` → `HTTP 200 OK`
- `GET /build/assets/app-*.css` & `.js` → `HTTP 200 OK`
- `GET /.env` → `HTTP 403 Forbidden`
- `GET /composer.json` & `GET /storage/logs/laravel.log` → `HTTP 404 Not Found`
- `APP_DEBUG=false` aktif di server produksi.

### Lampiran C. Daftar Dokumen Teknis & Arsip Anggota

1. [Indeks Dokumentasi Proyek](../README.md)
2. [Kontrak Lengkap REST API v1](api.md)
3. [Pemetaan Titik Rawan IDOR & Keamanan](keamanan.md)
4. [Laporan Pengukuran & Optimisasi Performa](performa.md)
5. [Panduan & Verifikasi Deployment Produksi](deployment.md)
6. [Catatan Debugging & Pengujian Regresi](debugging.md)
7. [Laporan Uji Integrasi & Ketahanan Minggu 15](integrasi.md)
8. [Keputusan Jalur Frontend](jalur-frontend.md)
9. Arsip Catatan Praktikum Mingguan Anggota (Minggu 01 sampai 15) di direktori [`docs/`](./).

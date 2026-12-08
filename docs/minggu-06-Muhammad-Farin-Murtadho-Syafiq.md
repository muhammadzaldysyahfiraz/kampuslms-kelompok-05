# Catatan Praktikum Minggu 6 Pemrograman Web: REST API v1, Sanctum, dan API Resource

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Perbandingan Jalur Web vs Jalur API

Setelah `php artisan install:api` dijalankan, terbentuk file `routes/api.php` dan migrasi `personal_access_tokens` (`2026_10_06_035630_create_personal_access_tokens_table.php`), serta pendaftaran `api: __DIR__.'/../routes/api.php'` pada `bootstrap/app.php:13`.

Perbandingan `CourseController` Web vs `Api\CourseController`:
- **Yang sama:** Keduanya menggunakan model `Course`, menerapkan otorisasi `CoursePolicy`, melakukan query filter/pagination, dan memakai *eager loading* `with('lecturer')`.
- **Yang berbeda:** Jalur Web mengandalkan session/cookie, CSRF token, dan mengembalikan `view(...)` atau `redirect()->with(...)`; jalur API bersifat *stateless* memakai Bearer Token `auth:sanctum` dan mengembalikan JSON terstruktur melalui `CourseResource` serta kode status HTTP (`200`, `201`, `204`, `401`, `403`, `422`).
- **Pengaruh header `Accept: application/json`:** Tanpa header tersebut pada endpoint error biasa, Laravel cenderung me-redirect ke route `login` (HTML). Di `bootstrap/app.php:33-35`, `shouldRenderJsonWhen()` memastikan seluruh path `api/*` selalu merender respons JSON meskipun klien lupa mengirim header `Accept: application/json`.

---

## 2. BREAK — Tujuh Kerusakan Lapisan API

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Mengembalikan `response()->json(User::all())`, lalu menghapus sementara `$hidden` di model `User` | Seluruh kolom tabel `users` termasuk kolom sensitif terekspos | Saat `$hidden` dihapus, hash `password` dan `remember_token` ikut muncul di JSON! Mengembalikan model mentah sangat berbahaya; wajib memakai `API Resource`. |
| 2 | Menghapus middleware `auth:sanctum` dari grup route API lalu memanggil tanpa token | Endpoint dapat diakses publik tanpa autentikasi | Data mata kuliah/pengguna langsung terbuka ke publik. |
| 3 | Memanggil endpoint terproteksi dengan token yang sudah di-revoke (logout) | Token ditolak server | Server mengembalikan **401 Unauthenticated**. |
| 4 | Login sebagai mahasiswa dan memanggil endpoint pembuatan tugas `POST /api/v1/courses/{course}/assignments` | Harus ditolak karena bukan dosen/admin | Server mengembalikan **403 Forbidden** (bukan 401, karena identitas terautentikasi tetapi tidak memiliki izin). |
| 5 | Menghapus eager loading `with('lecturer')` pada endpoint koleksi mata kuliah | Terjadi N+1 query | Jumlah query meningkat linear sesuai jumlah baris mata kuliah per halaman. |
| 6 | Menghapus `throttle:5,1` dari endpoint login API lalu mengirim banyak percobaan beruntun | Tidak ada pembatasan laju request | Serangan *brute-force* password dapat berjalan tanpa hambatan. |
| 7 | Membuat pesan gagal login berbeda antara email tidak ditemukan vs password salah | Penyerang tahu email mana yang terdaftar | Terjadi celah **user enumeration** yang memudahkan penyerang memvalidasi daftar email target sebelum *brute-force*. |


---

## 3. BUILD — Implementasi REST API v1 KampusLMS

- Migrasi `2026_10_06_035630_create_personal_access_tokens_table.php` disiapkan untuk token Laravel Sanctum.
- Seluruh API Resource tersedia di `app/Http/Resources/`: `UserResource`, `CourseResource`, `MaterialResource`, `AssignmentResource`, `SubmissionResource`, `GradeResource`, `NotificationResource`, dan `LoginResource`.
- Route `/api/v1/*` dikonfigurasi di `routes/api.php` dengan `throttle:5,1` pada login dan `['auth:sanctum', 'throttle:60,1']` pada endpoint terproteksi.
- Dokumentasi API dan skrip pengujian disiapkan di `docs/api.md` serta `scripts/test-api.sh`.

---

## 4. Jawaban Checkpoint Minggu 6

1. **Kenapa mengembalikan model mentah berbahaya?**  
   Model mentah mengekspose seluruh kolom tabel dan relasi yang termuat, berisiko membocorkan kolom sensitif (`email`, `nim_nip`, bahkan `password` jika `$hidden` keliru) serta mengikat kontrak API langsung ke struktur kolom database.
2. **Apa beda 401 dan 403?**  
   **401 Unauthorized (Unauthenticated)** berarti klien belum terautentikasi (tidak ada token atau token tidak valid). **403 Forbidden** berarti klien sudah terautentikasi (identitas diketahui), tetapi tidak memiliki hak akses ke aksi/objek tersebut.
3. **Kenapa `routes/api.php` tidak ada secara default di Laravel 12 dan cara mengaktifkannya?**  
   Laravel 12 merampingkan kerangka awal bagi aplikasi yang hanya memakai web route. API diaktifkan dengan `php artisan install:api` yang memasang Sanctum, membuat `routes/api.php`, dan mendaftarkannya di `bootstrap/app.php`.
4. **Apa fungsi `whenLoaded()` pada API Resource?**  
   Memuat data relasi dalam JSON **hanya jika** relasi tersebut sudah di-*eager load* sebelumnya, sehingga mencegah *lazy loading* / N+1 query yang tidak disengaja di dalam Resource.
5. **Kenapa pesan gagal login tidak boleh membedakan email salah dan password salah?**  
   Untuk mencegah *user enumeration*, yaitu teknik penyerang mendeteksi email mana saja yang terdaftar aktif di sistem.
6. **Kenapa endpoint login wajib di-*throttle*?**  
   Untuk membatasi laju percobaan *brute-force* atau *credential stuffing*. Di KampusLMS, login dibatasi `throttle:5,1` (5 percobaan per menit) dan endpoint terproteksi `throttle:60,1`.

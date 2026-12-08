# Catatan Praktikum Minggu 5 Pemrograman Web: Routing Lanjutan, Model Binding, Middleware, dan IDOR

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Peta Route & Daftar Titik Rawan IDOR

Setelah menjalankan `php artisan route:list --except-vendor`, seluruh route yang menerima parameter model (`{course}`, `{material}`, `{assignment}`, `{submission}`, `{grade}`, `{user}`, `{notification}`) dipetakan untuk mengidentifikasi potensi *Insecure Direct Object Reference* (IDOR):

### Daftar Titik Rawan IDOR

| # | Route / Endpoint | Parameter Model | Siapa yang Seharusnya Boleh Mengakses | Pertahanan yang Diterapkan |
|---|---|---|---|---|
| 1 | `GET /courses/{course}` | `{course}` | Admin, dosen pengampu `course`, atau mahasiswa terdaftar di `course` | `CoursePolicy::view` |
| 2 | `PUT/DELETE /courses/{course}` | `{course}` | Hanya Admin | Middleware `role:admin` + `CoursePolicy::update/delete` |
| 3 | `GET/POST/PUT/DELETE /courses/{course}/materials/{material}` | `{course}`, `{material}` | Admin atau dosen pengampu (kelola); mahasiswa terdaftar (lihat/unduh) | `Route::scopeBindings()` + `MaterialPolicy` |
| 4 | `GET/POST/PUT/DELETE /courses/{course}/assignments/{assignment}` | `{course}`, `{assignment}` | Admin atau dosen pengampu (kelola); mahasiswa terdaftar (`published`) | `Route::scopeBindings()` + `AssignmentPolicy` |
| 5 | `GET /assignments/{assignment}/submissions/{submission}` | `{assignment}`, `{submission}` | Admin, dosen pengampu mata kuliah terkait, atau mahasiswa pemilik (`user_id`) | `Route::scopeBindings()` + `SubmissionPolicy::view` |
| 6 | `POST /submissions/{submission}/grade` | `{submission}` | Hanya dosen pengampu mata kuliah terkait | `GradePolicy::create` |
| 7 | `GET /users/{user}/edit`, `PUT/DELETE /users/{user}` | `{user}` | Hanya Admin | Middleware `role:admin` + `UserPolicy` |
| 8 | `POST/DELETE /notifications/{notification}` | `{notification}` | Hanya pemilik notifikasi (`notifiable_id === auth()->id()`) | Pengecekan kepemilikan notifikasi di `NotificationController` |

---

## 2. BREAK — Enam Kerusakan Routing & Otorisasi

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Login sebagai mahasiswa A, lalu membuka URL submission milik mahasiswa B dengan mengganti ID | Data submission milik mahasiswa B terbuka jika belum ada pemeriksaan kepemilikan | **IDOR nyata:** tanpa `SubmissionPolicy::view`, mahasiswa A dapat melihat berkas/status tugas mahasiswa B hanya dengan menebak ID berurutan. |
| 2 | Membuka `/courses/1/assignments/99` di mana tugas 99 milik mata kuliah lain (tanpa `scopeBindings`) | Tugas 99 tetap terbuka di bawah URL mata kuliah 1 | Tanpa `scopeBindings()`, Laravel mencari `Assignment::findOrFail(99)` secara independen tanpa memeriksa apakah `assignment.course_id == 1`. |
| 3 | Mengaktifkan `Route::scopeBindings()` lalu mengulangi percobaan nomor 2 | Laravel menolak ketidakcocokan relasi induk-anak | Mengembalikan **404 Not Found** karena tugas 99 bukan milik mata kuliah 1. |
| 4 | Mencoba mendaftarkan middleware di `app/Http/Kernel.php` | Berkas tidak ditemukan pada struktur Laravel 12 | Laravel 12 tidak memiliki `Kernel.php`; pendaftaran alias middleware dilakukan di `bootstrap/app.php` pada blok `withMiddleware()`. |
| 5 | Memasang middleware `role:admin` pada grup route, lalu mengaksesnya sebagai dosen | Middleware menolak request | Mengembalikan **403 Forbidden** dari `EnsureUserHasRole`. |
| 6 | Login sebagai dosen A, lalu mengedit mata kuliah milik dosen B (keduanya lolos `role:dosen`) | Dosen A berhasil mengubah mata kuliah dosen B jika tidak ada cek `lecturer_id` | **Middleware `role` saja tidak cukup:** middleware hanya memeriksa peran secara umum, bukan kepemilikan objek spesifik. |

---

## 3. BUILD — Struktur Route & Middleware KampusLMS

- Middleware `App\Http\Middleware\EnsureUserHasRole` didaftarkan dengan alias `'role'` di `bootstrap/app.php:18-20`.
- `routes/web.php` menggunakan *Route Model Binding* (menghilangkan `findOrFail($id)` manual), *nested resource* dengan `->shallow()`, dan `scopeBindings()` untuk memastikan relasi `course -> material` maupun `course -> assignment` konsisten.
- Halaman error `403` kustom disediakan di `resources/views/errors/403.blade.php` dengan pesan penolakan akses yang netral tanpa membocorkan kepemilikan data pihak lain.

---

## 4. Jawaban Checkpoint Minggu 5

1. **Apa itu IDOR?**  
   *Insecure Direct Object Reference* adalah celah keamanan ketika aplikasi mengizinkan pengguna mengakses atau memodifikasi objek (berdasarkan ID di URL/parameter) hanya karena ID-nya valid, tanpa memeriksa apakah pengguna tersebut berhak atas objek itu.
2. **Kenapa mengganti ID berurutan dengan UUID bukan perbaikan IDOR?**  
   UUID hanya membuat ID lebih sulit ditebak (*security by obscurity*), tetapi tidak menegakkan kontrol akses. Jika UUID bocor lewat log, URL referrer, atau halaman daftar, siapa pun tetap bisa mengaksesnya tanpa otorisasi server.
3. **Route model binding menjamin apa, dan tidak menjamin apa?**  
   Route model binding menjamin record dengan ID tersebut **ada** di database (atau mengembalikan 404 jika tidak ada). Ia **tidak** menjamin pengguna yang login berhak mengakses record tersebut.
4. **Apa yang dilakukan `Route::scopeBindings()`?**  
   Memastikan child model pada nested route benar-benar berelasi dengan parent model-nya di database (contoh: `/courses/1/assignments/99` ditolak 404 jika `assignment.course_id != 1`).
5. **Di berkas mana middleware didaftarkan pada Laravel 12?**  
   Di `bootstrap/app.php` di dalam `->withMiddleware(...)`, berbeda dengan Laravel 10 ke bawah yang memakai `app/Http/Kernel.php`.
6. **Kenapa middleware `role:dosen` tidak cukup untuk mencegah dosen A mengedit mata kuliah dosen B?**  
   Middleware `role:dosen` hanya memeriksa `$user->role === 'dosen'`, tidak memeriksa apakah `$course->lecturer_id === $user->id`. Pembatasan tingkat objek memerlukan pemeriksaan kepemilikan atau Laravel Policy.

# Catatan Praktikum Minggu 7 Pemrograman Web: Autentikasi, Otorisasi, dan Validasi Menyeluruh (M2)

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Bedah Alur Autentikasi

Penelusuran alur autentikasi berbasis sesi pada `app/Http/Controllers/AuthController.php`:

1. **File & Method Penangan POST Login:**  
   `App\Http\Controllers\AuthController::login()` (`app/Http/Controllers/AuthController.php:28-54`).
2. **Pemanggilan `Auth::attempt()`:**  
   Dipanggil pada baris 41: `if (! Auth::attempt($credentials, $remember))`. Jika gagal, melempar `ValidationException` dengan pesan seragam `'Email atau kata sandi yang Anda masukkan salah.'`.
3. **Fungsi `session()->regenerate()`:**  
   Dipanggil pada baris 49 tepat setelah login berhasil untuk mengganti ID sesi lama dengan ID sesi baru sehingga mencegah serangan *session fixation*.
4. **Tempat Kata Sandi Di-hash:**  
   Model `App\Models\User` (`app/Models/User.php:29-35`) mendefinisikan method `casts()` dengan `'password' => 'hashed'`, sehingga setiap nilai `password` yang disimpan otomatis di-hash menggunakan Bcrypt/Argon2 oleh Laravel.
5. **Cookie Session Sebelum & Sesudah Login:**  
   Nilai cookie session berubah setelah `session()->regenerate()`.
6. **Logout & Tombol Back Browser:**  
   Setelah `logout()` menghancurkan sesi dan meregenerasi token CSRF, menekan tombol *back* tidak membuka kembali data terproteksi; jika halaman masih di-cache browser, aksi/klik apa pun langsung ditolak dan diarahkan ke `/login` karena sesi di server sudah tidak valid.

---

## 2. BREAK — Delapan Kerusakan Autentikasi & Otorisasi

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Menghapus `$request->session()->regenerate()` saat login | ID sesi sebelum dan sesudah login sama | Celah *session fixation* terbuka: penyerang yang mengetahui/menanamkan ID sesi pra-login dapat membajak sesi setelah korban login. |
| 2 | Menghapus `Gate::authorize()` dari `update`, tapi membiarkan `@can` di Blade | Tombol edit hilang di UI, tetapi URL tetap bisa ditembak langsung | **Terbukti:** menyembunyikan tombol dengan `@can` hanya kosmetik UI. Request `PUT` langsung lewat `curl` tetap berhasil mengubah data! |
| 3 | Sebagai dosen A, mengirim `PUT` ke mata kuliah dosen B lewat `curl` | Policy menolak karena `lecturer_id` berbeda | Mengembalikan **403 Forbidden** dari `CoursePolicy`. |
| 4 | Sebagai mahasiswa A, membuka submission mahasiswa B | Policy menolak akses lintas mahasiswa | Mengembalikan **403 Forbidden** dari `SubmissionPolicy::view`. |
| 5 | Mengubah `CourseController::index()` menjadi `Course::paginate()` polos, lalu login sebagai mahasiswa | Mahasiswa melihat mata kuliah yang bukan kelasnya | Terjadi **kebocoran tingkat daftar**. Query index wajib disaring berdasarkan `$user->role` (`taughtCourses()` / `courses()`). |
| 6 | Mengirim `role=admin` saat pembaruan profil | Ditolak atau diabaikan karena `role` tidak di `$fillable` | Nilai `role` tidak berubah di database. |
| 7 | Menghapus cast `'password' => 'hashed'` lalu membuat user baru | Password tersimpan sebagai plaintext | Di tabel `users`, kolom `password` tampil sebagai teks biasa yang dapat dibaca siapa pun yang mengakses database. |
| 8 | Menyalin nilai cookie session ke browser lain | Sesi ikut terbawa jika cookie dicuri | Menunjukkan pentingnya atribut `HttpOnly` (tidak bisa dibaca JS/XSS) dan `Secure` (hanya dikirim lewat HTTPS). |

---

## 3. Jawaban Checkpoint Minggu 7

1. **Apa beda autentikasi dan otorisasi?**  
   **Autentikasi** memverifikasi identitas pengguna ("siapa Anda?", contoh: `Auth::attempt()` di `AuthController::login()`). **Otorisasi** memverifikasi hak akses terhadap sumber daya ("apa yang boleh Anda lakukan?", contoh: `Gate::authorize('view', $course)` di `CourseController`).
2. **Kenapa `@can` di Blade tidak cukup?**  
   `@can` hanya menyembunyikan elemen HTML di tampilan, tidak memblokir endpoint HTTP. Siapa pun tetap bisa mengirim request `POST`/`PUT`/`DELETE` langsung ke URL controller via `curl` atau DevTools jika controller tidak memanggil `Gate::authorize()`.
3. **Kenapa kata sandi di-hash, bukan dienkripsi?**  
   Enkripsi bersifat dua arah (bisa didekripsi jika kunci bocor), sedangkan *hashing* bersifat satu arah sehingga password asli tidak dapat dikembalikan bahkan oleh administrator database. Konsekuensinya, fitur lupa password tidak dapat mengirimkan password lama, melainkan harus membuat token reset untuk menetapkan password baru.
4. **Apa fungsi `session()->regenerate()` saat login?**  
   Membuat ID sesi baru setelah autentikasi berhasil agar ID sesi pra-login yang mungkin sudah diketahui penyerang tidak dapat digunakan (*anti session fixation*).
5. **Kenapa daftar mata kuliah tidak boleh diambil semua lalu disaring di view?**  
   Selain membebani memori/query dengan data yang tidak perlu dan merusak angka pagination, data sensitif tetap sempat dimuat ke server/view dan rawan bocor lewat variabel lain atau API. Penyaringan harus dilakukan di level query database.

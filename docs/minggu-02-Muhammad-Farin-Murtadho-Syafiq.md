# Catatan Praktikum Minggu 2 Pemrograman Web: Route, Controller, dan View

---

**Nama:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  


---

## 1. READ — Telusuri Satu Request Penuh (`/tentang`)

Penelusuran alur request `GET /tentang` pada repositori KampusLMS:

1. **Definisi Route (`routes/web.php:19-21`):**
   ```php
   Route::get('/tentang', function () {
       return view('tentang');
   })->name('tentang');
   ```
   Baris ini menangkap request HTTP `GET` ke URL `/tentang` dan memberinya nama route `tentang`.
2. **Penanganan Controller:**
   Route `/tentang` tidak melalui Controller terpisah karena hanya menampilkan halaman statis; request langsung ditangani oleh *Closure* di `routes/web.php`.
3. **View yang Dikembalikan:**
   `view('tentang')` mengarah ke berkas `resources/views/tentang.blade.php`.
4. **Layout Pembungkus:**
   Di dalam view, halaman dibungkus menggunakan komponen layout utama `resources/views/components/layout.blade.php` (`<x-layout>`), yang memuat struktur HTML dasar, navbar navigasi, dan pemanggilan aset `@vite`.
5. **Verifikasi `route:list`:**
   Dengan perintah `php artisan route:list --path=tentang`, route `GET|HEAD tentang` terpetakan ke closure dengan nama `tentang`.

---

## 2. BREAK — Delapan Kerusakan

Berikut hasil pengamatan dan analisis dari 8 skenario kerusakan pada lapisan Route, Controller, dan View:

| # | Yang Dirusak | Prediksi Sebelum Mencoba | Hasil & Pembelajaran |
|---|---|---|---|
| 1 | Mengubah `Route::get` menjadi `Route::post` pada route daftar mata kuliah | Browser mengirim `GET`, sehingga server menolak karena metode tidak cocok | Muncul **405 Method Not Allowed** (`The GET method is not supported for route ...`). HTTP method harus sesuai dengan jenis aksi. |
| 2 | Mengubah nama view di `return view(...)` menjadi nama yang tidak ada | Laravel gagal menemukan file Blade | Muncul exception `InvalidArgumentException: View [...] not found`. |
| 3 | Menghapus `->name('courses.show')` lalu memuat halaman yang memakai `route('courses.show', ...)` | Helper `route()` gagal mencari nama route | Muncul `RouteNotFoundException: Route [courses.show] not defined`. |
| 4 | Memindahkan `/courses/{course}` ke atas `/courses/create`, lalu membuka `/courses/create` | String `create` tertangkap sebagai parameter `{course}` | Route dinamis menangkap `'create'` sebagai ID/parameter course sehingga memicu **404 Not Found** atau error model binding. Urutan route statis harus berada di atas route berparameter. |
| 5 | Mengganti `{{ $nama }}` menjadi `{!! $nama !!}` dengan isi `<script>alert('XSS')</script>` | Script dieksekusi browser karena tidak di-escape | Terjadi **XSS nyata** (`alert('XSS')` muncul di layar). Output teks pengguna wajib memakai `{{ }}` agar otomatis di-escape dengan `htmlspecialchars`. |
| 6 | Menghapus `@vite(...)` dari layout | CSS dan JS tidak termuat | Tampilan halaman kehilangan seluruh styling Tailwind CSS dan skrip JS. |
| 7 | Menghentikan `npm run dev` tanpa menjalankan `npm run build` | Browser tidak dapat mengambil aset dari dev server Vite | Aset gagal dimuat (connection refused ke port Vite) jika belum ada hasil kompilasi di `public/build/`. |
| 8 | Memanggil `route('courses.show')` tanpa parameter yang dibutuhkan | Laravel gagal menyusun URL | Muncul `UrlGenerationException: Missing required parameter for [Route: courses.show]`. |

---

## 3. BUILD — Kerangka KampusLMS

Pada tahap pembangunan kerangka awal KampusLMS bersama kelompok:

- Layout utama dibangun di `resources/views/components/layout.blade.php` dengan navigasi ke Dashboard (`route('dashboard')`), Mata Kuliah (`route('courses.index')`), dan Tentang (`route('tentang')`).
- `CourseController` (`app/Http/Controllers/CourseController.php`) disiapkan dengan method `index` dan `show` yang mengarah ke `resources/views/courses/index.blade.php` dan `resources/views/courses/show.blade.php`.
- Halaman error 404 kustom disediakan di `resources/views/errors/404.blade.php`.
- Seluruh tautan antarhalaman menggunakan named route `route(...)`.

---

## 5. Jawaban Checkpoint Minggu 2

1. **Kenapa menghapus data lewat `GET` berbahaya?**  
   Request `GET` seharusnya bersifat *idempotent* dan hanya membaca data. Jika aksi hapus memakai `GET` (misal `/courses/1/delete`), tautan tersebut bisa terpicu secara tidak sengaja oleh *browser prefetch*, crawler, atau serangan CSRF sederhana melalui tag `<img src="...">` tanpa persetujuan pengguna.
2. **Apa yang terjadi kalau `/courses/{course}` ditulis sebelum `/courses/create`?**  
   Laravel mencocokkan route dari atas ke bawah. Ketika pengguna membuka `/courses/create`, segmen `create` cocok dengan pola `{course}`, sehingga Laravel menganggap `create` adalah ID mata kuliah dan tidak pernah mencapai route `/courses/create`.
3. **Contoh pemakaian `route()` dan keuntungannya dibanding URL hardcode:**  
   Misalnya `route('tentang')` atau `route('courses.show', $course)`. Keuntungannya, jika pola URL di `routes/web.php` diubah, seluruh tautan di Blade dan controller tetap valid tanpa perlu mengganti string URL satu per satu.
4. **Apa beda `{{ }}` dan `{!! !!}`?**  
   `{{ }}` otomatis menjalankan *HTML entity escaping* (`e()`), sehingga tag `<script>` ditampilkan sebagai teks biasa dan aman dari XSS. `{!! !!}` mencetak string mentah apa adanya ke DOM HTML.
5. **Apa fungsi `@vite` dan beda `npm run dev` vs `npm run build`?**  
   `@vite` menyisipkan tag CSS/JS yang dikelola Vite ke dalam layout Blade. `npm run dev` menjalankan server pengembangan dengan *Hot Module Replacement* (HMR) secara langsung, sedangkan `npm run build` mengompilasi dan meminifikasi aset statis ke `public/build/` untuk produksi.
6. **Mengapa data dari `Request` tidak boleh dipercaya?**  
   Semua input dari `Request` (query string, body form, header, parameter URL) berasal dari klien dan dapat dimodifikasi secara bebas lewat DevTools, `curl`, atau script. Validasi dan otorisasi wajib ditegakkan di backend.

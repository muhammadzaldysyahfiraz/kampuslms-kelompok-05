# Catatan Praktikum Minggu 4 Pemrograman Web: Session, Validasi, dan Data yang Banyak

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Telusuri Satu Siklus Form Gagal

Penelusuran saat form tambah mata kuliah dikirim dengan input tidak valid (misal `sks = 99`):

1. **Method & Controller Penerima:**  
   Request `POST /courses` diterima oleh method `store(StoreCourseRequest $request)` pada `App\Http\Controllers\CourseController`.
2. **Titik Terjadinya Validasi:**  
   Validasi berjalan **sebelum baris pertama** di dalam body method `store()`. Laravel me-resolve `StoreCourseRequest` melalui *service container* sebelum mengeksekusi method controller; jika `rules()` gagal, Laravel melempar `ValidationException`.
3. **Tujuan Redirect Setelah Gagal:**  
   Exception handler Laravel otomatis me-redirect pengguna kembali ke URL sebelumnya (halaman form `/courses/create`), sambil menyimpan error dan input lama ke dalam *flash session*.
4. **Sumber `@error('sks')` dan `old('sks')`:**  
   - `@error('sks')` membaca pesan error dari `MessageBag` (`$errors`) yang di-flash di session.
   - `old('sks')` mengambil nilai input sebelumnya dari `_old_input` di session; nilai flash ini bertahan hanya **satu request berikutnya** lalu otomatis dihapus.
5. **Cookie Session Laravel:**  
   Di DevTools → Application → Cookies, cookie session bawaan bernama `laravel_session` (atau sesuai `SESSION_COOKIE` / `APP_NAME` di `.env`) dengan atribut `HttpOnly` aktif.

---

## 2. BREAK — Delapan Kerusakan Validasi & State

| # | Yang Dirusak | Prediksi Sebelum Mencoba | Hasil & Pembelajaran |
|---|---|---|---|
| 1 | Menghapus `@csrf` dari form lalu mengirim POST | Server menolak request tanpa token | Muncul **419 Page Expired** (`TokenMismatchException`). `@csrf` mencegah serangan Cross-Site Request Forgery. |
| 2 | Mengganti `$request->validated()` menjadi `$request->all()` lalu mengirim field liar lewat `curl` | Field di luar form ikut diproses | Mass assignment kembali terbuka jika kolom ada di `$fillable`. `$request->validated()` hanya mengembalikan field yang lolos aturan validasi. |
| 3 | Menghapus validasi `exists:users,id` pada `lecturer_id`, lalu mengirim `lecturer_id=99999` lewat `curl` | Gagal di database karena foreign key | Karena validasi lolos, database melempar `QueryException` (`Integrity constraint violation`) akibat foreign key `courses.lecturer_id`. Validasi `exists` mencegah error 500 dengan respons 422 yang rapi. |
| 4 | Menghapus validasi `in:draft,active,archived` pada `status` lalu mengirim `status=superadmin` | Nilai di luar enum masuk ke database | Memicu error database pada kolom enum atau menyimpan nilai tidak sah. |
| 5 | Menghapus `->withQueryString()` pada pagination, lalu mencari kata kunci dan pindah ke halaman 2 | Parameter pencarian hilang di halaman 2 | Link halaman 2 hanya mengarah ke `?page=2` tanpa `?q=...&status=...`, sehingga filter ter-reset. |
| 6 | Mengganti `return redirect()` menjadi `return view()` pada `store`, lalu menekan F5 | Browser mengirim ulang POST | Muncul peringatan *Confirm Form Resubmission* dan data tersimpan ganda. Pola **PRG (Post → Redirect → Get)** mencegah duplikasi saat refresh. |
| 7 | Menghapus `old(...)` dari input form lalu mengirim data dengan satu kesalahan | Semua field yang sudah diketik menjadi kosong | Pengalaman pengguna buruk karena harus mengetik ulang seluruh formulir. |
| 8 | Menghapus pembungkus `where(fn ($q) => ...)` saat mencari `code`/`name` bersama filter `status=archived` | Prioritas operator `OR` mengalahkan `AND` | SQL menjadi `WHERE status = 'archived' AND code LIKE ... OR name LIKE ...`, sehingga mata kuliah `active` yang cocok dengan `name` ikut tampil! Pembungkus closure menghasilkan tanda kurung `AND (code LIKE ... OR name LIKE ...)`. |

---

## 3. BUILD — Implementasi Form & Daftar

Pada tahap pembangunan KampusLMS:

- Validasi mata kuliah ditangani oleh `StoreCourseRequest` dan `UpdateCourseRequest` di `app/Http/Requests/` dengan pesan error berbahasa Indonesia.
- `CourseController::index()` (`app/Http/Controllers/CourseController.php:15-60`) memvalidasi query string `q` dan `status`, mengelompokkan kondisi pencarian `code`/`name` di dalam closure `where(function ($query) ...)`, serta menggunakan `->paginate(15)->withQueryString()`.
- View form menggunakan `@csrf`, `old()`, dan `@error`, sementara komponen layout menampilkan flash message `success`/`error` secara global.
- Penghapusan data menggunakan form dengan `@method('DELETE')` dan konfirmasi pengguna.

---

## 4. Jawaban Checkpoint Minggu 4

1. **Kenapa validasi di JavaScript tidak dianggap keamanan?**  
   JavaScript berjalan di browser pengguna sehingga dapat dimatikan, diubah lewat DevTools, atau dilewati sepenuhnya dengan mengirim request HTTP langsung via `curl`. Validasi keamanan wajib berada di backend.
2. **Apa yang dikembalikan `$request->validated()` dan kenapa lebih aman daripada `$request->all()`?**  
   `$request->validated()` hanya mengembalikan array atribut yang didefinisikan dan lolos pada `rules()` di Form Request, sedangkan `$request->all()` mengambil seluruh input yang dikirim klien termasuk field liar.
3. **Jelaskan pola PRG dan akibat jika `store` mengembalikan view:**  
   *Post → Redirect → Get* berarti request `POST` yang mengubah data tidak langsung merender halaman, melainkan me-redirect ke URL `GET`. Jika `store` langsung mengembalikan `view()`, menekan F5/refresh akan mengulang request `POST` dan menyebabkan duplikasi data.
4. **Kenapa filter pencarian sebaiknya di query string, bukan session?**  
   Query string membuat URL *shareable*, *bookmarkable*, dan independen per tab browser. Jika disimpan di session, membuka dua tab dengan filter berbeda akan saling menimpa.
5. **Apa fungsi `@csrf`?**  
   Menyisipkan hidden input `_token` yang dicocokkan dengan token di session server untuk mencegah *Cross-Site Request Forgery* (situs pihak ketiga memaksa browser korban mengirim request perubahan data).
6. **Kenapa aturan `unique` pada update perlu `ignore()`?**  
   Saat mengedit record, nilai kolom unik (seperti `code` atau `email`) sering kali tidak diubah. Tanpa `ignore($id)`, validator akan menganggap nilai milik record itu sendiri sebagai duplikat.

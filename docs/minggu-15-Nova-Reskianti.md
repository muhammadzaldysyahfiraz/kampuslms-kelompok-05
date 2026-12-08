# Catatan Praktikum Minggu 15 Pemrograman Web: Integrasi & Latihan READ Berpasangan

---

**Nama Mahasiswa:** Nova Reskianti  
**NIM:** 10241058  
**Kelompok:** 05  
**Fokus Peran:** Frontend Developer 1 (Perapian UI/UX Akhir & Latihan READ Lintas Bagian Backend)

---

## 1. Fitur yang Dipelajari (Bagian Non-Frontend / Ditulis Tim Backend)

**Fitur:** Alur Pengumpulan Tugas, Penilaian Dosen, Proteksi IDOR (*Insecure Direct Object Reference*), dan Notifikasi Asinkron (*Event & Queue*).

Alasan pemilihan fitur ini: Fitur ini memadukan hampir seluruh lapisan keamanan dan arsitektur backend Laravel yang menjadi materi inti Checkpoint & UAS—mulai dari Middleware Role, FormRequest, Policy per-objek, Mass Assignment & Private Storage, *Database Integrity Constraints*, hingga *Event-Driven Queue*.

---

## 2. Ringkasan Alur End-to-End (Route → Response)

### A. Alur Pengumpulan Tugas & Proteksi IDOR Submission

1. **Route:**
   - Web (`routes/web.php`):
     - `POST /assignments/{assignment}/submissions` (`assignments.submissions.store`) → middleware `auth`.
     - `GET /submissions/{submission}` (`submissions.show`) & `GET /submissions/{submission}/download` (`submissions.download`) → middleware `auth` + `role:mahasiswa,dosen,admin`.
     - `DELETE /submissions/{submission}` (`submissions.destroy`) → middleware `auth` + `role:mahasiswa,dosen,admin`.
   - API (`routes/api.php`):
     - `POST /api/v1/assignments/{assignment}/submissions` → middleware `auth:sanctum`, `throttle:60,1`.
2. **Middleware:**
   - `EnsureUserHasRole` (`app/Http/Middleware/EnsureUserHasRole.php`, didaftarkan sebagai alias `'role'` di `bootstrap/app.php`) memastikan pengguna sudah terautentikasi (`401`) dan memiliki peran umum yang sesuai daftar rute (`403`).
3. **Controller & FormRequest:**
   - Jalur Web (`app/Http/Controllers/SubmissionController.php::store`): memanggil `Gate::authorize('create', [Submission::class, $assignment])`, mengecek batas keterlambatan (`due_at`, `allow_late`), memvalidasi berkas (`pdf,doc,docx`, maks 5 MB), menyimpan ke disk privat `'local'` (`storage/app/private/submissions/{assignment_id}`), melakukan *upsert* untuk pengumpulan ulang, serta menghapus berkas fisik pada blok `catch (Throwable $e)` bila penyimpanan DB gagal.
   - Jalur API (`app/Http/Controllers/Api/SubmissionController.php::store` + `app/Http/Requests/StoreSubmissionRequest.php`): memeriksa otorisasi sekaligus `assignment->status === 'published'`, memvalidasi berkas (`pdf,doc,docx,zip`, maks 10 MB), menolak pengumpulan ganda dengan `409 Conflict`, dan mengembalikan `SubmissionResource` (`201`).
4. **Policy (Proteksi IDOR per Objek):**
   - `app/Policies/SubmissionPolicy.php`:
     - `create()`: hanya `mahasiswa` yang terdaftar di kelas terkait (`$assignment->course->hasStudent($user)`).
     - `view()`: `admin` boleh semua, `dosen` hanya untuk kelas yang diampunya (`isTaughtBy`), dan `mahasiswa` **hanya jika `submission->user_id === $user->id`** (menutup celah IDOR pada detail & unduhan).
     - `delete()`: hanya pengelola kelas (`manageContent` pada course).
5. **Model & Database:**
   - `app/Models/Submission.php`: `$hidden = ['file_path']`, `$fillable = ['note']`, hook `deleting` menghapus berkas fisik dari disk `local`, serta relasi `assignment()`, `student()`/`user()`, dan `grade()`.
   - `database/migrations/2026_09_13_070823_create_submissions_table.php`: menegakkan `$table->unique(['assignment_id', 'user_id'])` agar maksimal 1 submission per mahasiswa per tugas.
6. **View / Response:**
   - `resources/views/assignments/show.blade.php` (form unggah & rekap peserta), `resources/views/submissions/show.blade.php` (detail & tombol unduh), atau `StreamedResponse` dari `Storage::disk('local')->download(...)`.

### B. Alur Penilaian Dosen & Notifikasi Asinkron

1. **Route & Middleware:**
   - Web (`routes/web.php`): `POST /submissions/{submission}/grade` (`submissions.grade.store`), middleware `auth` + `role:dosen,admin`.
   - API (`routes/api.php`): `PUT /api/v1/submissions/{submission}/grade`, middleware `auth:sanctum`, `throttle:60,1`.
2. **Controller, FormRequest, & Policy:**
   - Jalur Web (`app/Http/Controllers/GradeController.php::store`) memanggil `ensureGrader()` → `Gate::authorize('create', [Grade::class, $submission])` lalu memvalidasi `score` (`0..max_score`) dan `feedback`.
   - Jalur API (`app/Http/Controllers/Api/SubmissionController.php::grade`) menggunakan `app/Http/Requests/GradeSubmissionRequest.php`.
   - `app/Policies/GradePolicy.php::create()`: hanya mengizinkan `dosen` yang mengampu mata kuliah tersebut (`isTaughtBy($user)`). Admin dan dosen kelas lain ditolak dengan `403 Forbidden`.
3. **Model & Database:**
   - `app/Models/Grade.php`: `$fillable = ['score', 'feedback']`, relasi `submission()` dan `grader()`.
   - `database/migrations/2026_09_13_070833_create_grades_table.php`: `submission_id` memakai `cascadeOnDelete()->unique()` (relasi 1-ke-1 dengan submission), sedangkan `graded_by` memakai `restrictOnDelete()` untuk menjaga integritas jejak audit penilai.
4. **Event → Listener (Queue) → Notification:**
   - `GradeReleased::dispatch($grade)` (`app/Events/GradeReleased.php`) hanya dipicu saat nilai baru dibuat (`$isNew`) atau saat `score`/`feedback` berubah (`wasChanged(['score', 'feedback'])`).
   - `app/Listeners/SendGradeNotification.php` mengimplementasikan `ShouldQueue` (`$tries = 3`, `$backoff = 10`), memanggil `$grade->loadMissing(['submission.student', 'submission.assignment.course'])`, dan mengirim notifikasi ke mahasiswa pemilik.
   - `app/Notifications/GradeReleasedNotification.php` menyimpan payload kanal `database` (`grade_id`, `assignment_id`, `assignment_title`) **tanpa menyertakan angka `score`** demi privasi dan konsistensi data.
5. **View / Response:**
   - `resources/views/submissions/show.blade.php` (satu formulir penilaian di bawah `@can('create', [Grade::class, $submission])`), `resources/views/grades/mine.blade.php` (transkrip nilai mahasiswa), dan `resources/views/grades/course.blade.php` (matriks nilai kelas dosen).

---

## 3. Rangkuman Hasil Evaluasi Uji Pemahaman (5 Poin)

1. **Middleware `role` vs Policy (IDOR):** Middleware `role:dosen,admin` hanya menyaring peran secara umum, sedangkan `GradePolicy::create()` memverifikasi kepemilikan objek (`isTaughtBy($user)`) sehingga Admin maupun Dosen mata kuliah lain tetap ditolak `403 Forbidden`.
2. **Keamanan Mass Assignment & Penyimpanan Privat:** Membatasi `$fillable = ['note']` dan `$hidden = ['file_path']` mencegah pemalsuan pemilik (`user_id`) maupun lokasi berkas (`file_path`); penyimpanan di disk `'local'` memaksa semua unduhan melewati `SubmissionController::download()` yang dilindungi `SubmissionPolicy::view`; penghapusan berkas di blok `catch (Throwable $e)` mencegah *orphan file* jika penyimpanan database gagal.
3. **Perbedaan Jalur Web vs API:** Jalur API (`StoreSubmissionRequest` + `Api\SubmissionController::store`) membatasi status tugas harus `published`, menolak pengiriman ulang (`409`), dan menerima `pdf,doc,docx,zip` hingga 10 MB; sedangkan jalur Web mengizinkan *resubmit* (menimpa berkas lama), membatasi `pdf,doc,docx` hingga 5 MB, dan belum mengecek `status === 'published'` di `SubmissionPolicy::create`.
4. **Constraint Database (`submissions` & `grades`):** `unique(['assignment_id', 'user_id'])` mencegah pengumpulan ganda di level database; `cascadeOnDelete()->unique()` pada `grades.submission_id` menjamin relasi nilai 1-to-1 yang ikut terhapus bila submission/tugas dihapus; `restrictOnDelete()` pada `grades.graded_by` melindungi riwayat penilai dari penghapusan permanen (`forceDelete` / query hapus langsung), sementara `UserController::destroy()` memakai `SoftDeletes` pada model `User`.
5. **Event, Queue, & Privasi Notifikasi:** `GradeReleased` hanya dipicu saat nilai baru atau berubah (`wasChanged`) agar tidak menimbulkan spam; `ShouldQueue` memindahkan pengiriman notifikasi ke *background worker* dan `loadMissing()` memastikan relasi tersedia setelah deserialisasi model; payload `toDatabase()` sengaja tidak menyimpan `score` agar nilai sensitif tidak terbuka di tabel notifikasi dan mahasiswa selalu membaca nilai terbaru via endpoint yang dilindungi `GradePolicy`.

---

## 4. Pertanyaan Lanjutan untuk Ditanyakan ke Pasangan (Tim Backend)

1. **Keselarasan Aturan Web vs API (`SubmissionController::store` vs `StoreSubmissionRequest`):**
   - Apakah perbedaan aturan antara Web (`pdf,doc,docx` maks 5 MB, boleh *resubmit*, tidak cek `status === 'published'` pada `store()`) dan API (`pdf,doc,docx,zip` maks 10 MB, tolak *resubmit* `409`, cek `status === 'published'`) memang disengaja untuk kebutuhan klien berbeda, atau perlu disamakan?
2. **Pembersihan `StoreSubmissionRequest` & `GradeSubmissionRequest` vs Validasi Inline Web:**
   - Mengapa `SubmissionController::store()` dan `GradeController::store()` pada jalur Web masih memakai `$request->validate(...)` secara langsung, sedangkan `Api\SubmissionController` sudah memakai `StoreSubmissionRequest` dan `GradeSubmissionRequest`? Apakah ada rencana menyatukan ke FormRequest agar aturan validasi berada di satu sumber?
3. **Konsistensi Middleware vs Policy di `routes/web.php`:**
   - Pada rute `POST /submissions/{submission}/grade` di `routes/web.php`, middleware ditulis `role:dosen,admin`, padahal `GradePolicy::create()` hanya mengizinkan `dosen` pengampu (bukan `admin`). Apakah `admin` memang sengaja dilarang menilai dan cukup ditulis `role:dosen`, atau memang sengaja dibiarkan ditangani Policy?
4. **Penanganan Dosen Nonaktif (`SoftDeletes`) & `restrictOnDelete()` pada `grades.graded_by`:**
   - Karena `User` memakai `SoftDeletes`, bila suatu saat akun dosen di-soft-delete oleh admin, bagaimana tampilan nama penilai (`$grade->grader->name`) pada halaman `grades/mine` atau `grades/course`—apakah relasi `grader()` di `Grade.php` perlu `withTrashed()` agar nama dosen penilai tetap muncul di arsip nilai lama?

---

## 5. Jawaban Singkat atas Pertanyaan Lanjutan (Hasil Audit Kode)

1. **Perbedaan Aturan Web vs API (`SubmissionController::store` vs `StoreSubmissionRequest`):**  
   - **Jawaban:** Sengaja dibedakan sesuai klien. Jalur Web mengizinkan mahasiswa mengumpulkan ulang berkas (`pdf, doc, docx`, maks `5 MB`) sebelum batas waktu, sedangkan jalur API mengikuti kontrak ketat REST v1 (`pdf, doc, docx, zip`, maks `10 MB`, wajib `published`, dan menolak pengumpulan ulang dengan `409 Conflict`).
   - **File:** `app/Http/Controllers/SubmissionController.php` (L85–L138), `app/Http/Requests/StoreSubmissionRequest.php` (L9–L27), `app/Http/Controllers/Api/SubmissionController.php` (L35–L73).

2. **Validasi Inline Web vs FormRequest API:**  
   - **Jawaban:** Jalur Web memvalidasi langsung lewat `$request->validate(...)` di controller, sedangkan API memakai class `FormRequest` terpisah. Keduanya aman karena berjalan di server setelah cek `Gate::authorize()`, dan bisa disatukan ke `FormRequest` jika nanti dirapikan.
   - **File:** `app/Http/Controllers/SubmissionController.php` (L86–L94), `app/Http/Controllers/GradeController.php` (L202–L205).

3. **Middleware `role:dosen,admin` vs `GradePolicy::create`:**  
   - **Jawaban:** Dipakai sebagai **pertahanan berlapis**. Middleware `role:dosen,admin` menyaring akses awal di route, lalu `GradePolicy::create()` memperketat bahwa hanya **dosen pengampu kelas tersebut** (`isTaughtBy`) yang boleh menilai—jadi Admin pun ditolak `403`.
   - **File:** `routes/web.php` (L469–L472), `app/Policies/GradePolicy.php` (L34–L37).

4. **Relasi `Grade::grader()` dan `SoftDeletes`:**  
   - **Jawaban:** Di `app/Models/Grade.php` (L31–L34), relasi `grader()` belum memakai `->withTrashed()`. Jika akun dosen suatu saat di-soft-delete, `$grade->grader` akan bernilai `null`, sehingga penambahan `->withTrashed()` disarankan bila arsip nama penilai harus tetap tampil.

---



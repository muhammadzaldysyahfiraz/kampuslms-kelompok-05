# Catatan Praktikum Minggu 15 Pemrograman Web: Integrasi & Latihan READ Berpasangan

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. Fitur yang Dipelajari (Bukan Tulisan Sendiri)

**Fitur:** REST API v1 (`/api/v1/*`), Autentikasi Token Laravel Sanctum, FormRequest Otorisasi, dan Kebijakan Otorisasi Berbasis Policy (`CoursePolicy`, `AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`).

Alasan pemilihan fitur ini: Selama semester ini saya berfokus pada lapisan basis data (migrasi, constraint integritas, factory, seeder, dan optimisasi indeks). Untuk UAS dan Checkpoint Minggu 15, saya perlu memahami bagaimana data dari tabel yang saya rancang diakses, divalidasi, dilindungi dari IDOR, dan dikembalikan sebagai JSON melalui lapisan API dan Policy yang ditulis oleh tim backend.

---

## 2. Ringkasan Alur End-to-End yang Dipelajari (`Route → Response`)

### A. Autentikasi API & Format Error Global (`routes/api.php`, `bootstrap/app.php`, `Api\AuthController`)

1. **Routing & Rate Limiting (`routes/api.php:11-35`):**
   - Seluruh endpoint API berada di bawah prefix `/api/v1`.
   - `POST /api/v1/auth/login` bersifat publik dengan pembatasan laju `throttle:5,1` (maksimal 5 percobaan per menit) untuk mencegah *brute-force*.
   - Seluruh endpoint terproteksi berada di dalam grup middleware `['auth:sanctum', 'throttle:60,1']` (maksimal 60 permintaan per menit per pengguna/token).
2. **Proses Login & Pencabutan Token (`app/Http/Controllers/Api/AuthController.php:15-43`):**
   - `login(LoginRequest $request)` mencari user berdasarkan `email` dan memeriksa kata sandi lewat `Hash::check()`. Jika salah, melempar `ValidationException` dengan pesan seragam (`'Email atau kata sandi salah.'`) agar tidak membocorkan apakah email terdaftar (*anti user-enumeration*).
   - Jika cocok, token dibuat lewat `$user->createToken($request->device_name ?? 'api')->plainTextToken` dan dikembalikan bersama `UserResource`.
   - `logout()` menghapus token yang sedang dipakai saja (`$request->user()->currentAccessToken()->delete()`) dan mengembalikan `204 No Content`.
3. **Standarisasi Error JSON (`bootstrap/app.php:32-52`):**
   - `shouldRenderJsonWhen()` memastikan setiap request ke `api/*` atau yang meminta JSON selalu menerima respons JSON (bukan HTML redirect).
   - `ValidationException` di `api/*` dikembalikan sebagai **HTTP 422** (`message` + `errors`), sedangkan `AuthorizationException` dikembalikan sebagai **HTTP 403** (`'Anda tidak memiliki akses ke sumber daya ini.'`).

### B. Alur Penugasan & Pengumpulan Tugas via API (`Api\AssignmentController` & `Api\SubmissionController`)

1. **Daftar & CRUD Tugas (`app/Http/Controllers/Api/AssignmentController.php:17-94`):**
   - `index()`: memeriksa `Gate::authorize('viewAny', Assignment::class)` dan `Gate::authorize('view', $course)` (mahasiswa hanya bisa melihat tugas pada mata kuliah yang diikutinya). Untuk mahasiswa, query otomatis memfilter `status = 'published'`, lalu dipaginasi 15 baris dengan `AssignmentResource::collection(...)`.
   - `store()` & `update()`: memeriksa `Gate::authorize('create', [Assignment::class, $course])` atau `Gate::authorize('update', $assignment)`. Kolom `course_id`, `created_by`, dan `status` diisi eksplisit di luar mass assignment `fill(...)`. Event `AssignmentPublished` hanya dipicu jika status menjadi `'published'`.
2. **Pengumpulan Berkas Privat (`app/Http/Controllers/Api/SubmissionController.php:35-73` & `StoreSubmissionRequest.php`):**
   - **Otorisasi di FormRequest (`StoreSubmissionRequest::authorize()`):** Memeriksa `$this->user()?->can('create', [Submission::class, $assignment])` **dan** `$assignment->status === 'published'`. Jika gagal, `failedAuthorization()` memanggil `abort(403, ...)`.
   - **Validasi Berkas:** Wajib ada berkas bertipe `pdf,doc,docx,zip` maksimal `10240` KB (10 MB).
   - **Cek Duplikasi & Keterlambatan:** Jika mahasiswa sudah pernah mengumpulkan (`$assignment->submissions()->where('user_id', $user->id)->exists()`), endpoint langsung menolak dengan **HTTP 409 Conflict** (`abort(409, ...)`). Jika melewati `due_at` dan `allow_late = false`, ditolak **HTTP 422**.
   - **Penyimpanan Privat & Rollback Berkas:** Berkas disimpan di disk `'local'` (`storage/app/private/submissions/{assignment_id}`). Kolom `assignment_id`, `user_id`, `file_path`, `original_name`, `file_size`, `submitted_at`, dan `is_late` diisi eksplisit. Jika `save()` ke database gagal (`catch (\Throwable $e)`), berkas fisik yang terlanjur tersimpan langsung dihapus (`Storage::disk('local')->delete($path)`) agar tidak meninggalkan *orphan file*.

### C. Penilaian Upsert & Pertahanan Policy (`Api\SubmissionController::grade`, `GradeSubmissionRequest`, `Policies/*`)

1. **Otorisasi Penilai (`app/Http/Requests/GradeSubmissionRequest.php:9-18` & `GradePolicy.php:34-37`):**
   - `GradeSubmissionRequest::authorize()` mendelegasikan izin ke `GradePolicy::create($user, $submission)`, yang mengizinkan **hanya** `role === 'dosen'` **dan** `$submission->assignment->course->isTaughtBy($user)`. Admin dan dosen kelas lain ditolak dengan **403 Forbidden**.
2. **Upsert Nilai & Status HTTP (`Api\SubmissionController::grade()` baris 75-99):**
   - Mengambil `$grade = $submission->grade ?? new Grade()`. Karena tabel `grades` memiliki constraint `unique` pada `submission_id`, pendekatan *upsert* ini aman dipanggil berulang untuk revisi nilai tanpa melanggar constraint database.
   - Hanya `score` (`0` s.d. `max_score` tugas) dan `feedback` yang diambil lewat `$request->safe()->only(...)`, sedangkan `submission_id`, `graded_by`, dan `graded_at` diisi dari sumber tepercaya.
   - Event `GradeReleased` hanya di-dispatch jika nilai baru dibuat (`$isNew`) atau `score`/`feedback` berubah (`wasChanged`).
   - Mengembalikan **201 Created** saat `$grade->wasRecentlyCreated` bernilai `true`, dan **200 OK** saat pembaruan nilai.
3. **Ringkasan Hirarki Policy (`app/Policies/`):**
   - `CoursePolicy`: `view()` memakai `Response::allow()`/`Response::deny()` sesuai peran (`admin` semua, `dosen` kelas yang diajar, `mahasiswa` kelas yang diikuti); `manageContent()` hanya `admin` atau dosen pengampu.
   - `AssignmentPolicy`: `view()` mendelegasikan ke `CoursePolicy::view`, sedangkan `create/update/delete/viewSubmissions` mendelegasikan ke `CoursePolicy::manageContent`.
   - `SubmissionPolicy`: `view()` membatasi mahasiswa hanya pada `$submission->user_id === $user->id` (menutup celah IDOR lintas mahasiswa).

---

## 3. Ringkasan Pemahaman Pribadi (Kesiapan UAS)

1. **Mengapa `PUT /api/v1/submissions/{submission}/grade` menggunakan pola upsert dengan status 201/200?** 
Karena di skema database kolom `grades.submission_id` bersifat `unique` (relasi 1-ke-1). Jika memakai `POST` biasa saat dosen merevisi nilai, database akan melempar `UniqueConstraintViolationException`.
2. **Bagaimana pencegahan *mass assignment* bekerja di API?** 
Controller tidak pernah memakai `$request->all()`; hanya kolom aman yang ada di `$fillable` (seperti `note`, `score`, `feedback`), sementara kolom kepemilikan (`user_id`, `graded_by`, `file_path`, `role`) selalu ditetapkan secara eksplisit oleh server.
3. **Mengapa `StoreSubmissionRequest` dan `GradeSubmissionRequest` memanggil Policy di `authorize()`?** 
Agar otorisasi berjalan sebelum validasi input dieksekusi—pengguna yang tidak berhak langsung tertahan dengan `403` tanpa memproses upload berkas atau membaca aturan validasi.
4. **Apa hubungan antara penyimpanan disk `'local'` dan `SubmissionPolicy::view`?** 
Berkas disimpan di `storage/app/private` sehingga tidak dapat diakses langsung lewat URL `/storage/...`; satu-satunya jalur akses adalah lewat endpoint yang memeriksa `SubmissionPolicy::view`.



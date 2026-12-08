# Catatan Praktikum Minggu 3 Pemrograman Web: Database, Migrasi, Relasi, dan CRUD (M1)

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Analisis Skema & Perilaku Foreign Key

Sebelum menulis berkas migrasi KampusLMS, dilakukan penelusuran rancangan ERD dan aturan integritas data:

1. **Perilaku `onDelete` pada Foreign Key:**
   - `courses.lecturer_id -> users.id` menggunakan **`restrictOnDelete()`**: dosen yang masih mengampu mata kuliah tidak boleh langsung dihapus agar mata kuliah tidak kehilangan penanggung jawabnya (`orphan record`).
   - `course_user.course_id` dan `course_user.user_id` menggunakan **`cascadeOnDelete()`**: jika mata kuliah atau akun peserta dihapus permanen, catatan pendaftaran di tabel pivot ikut bersih.
   - `materials.course_id`, `assignments.course_id`, `submissions.assignment_id`, dan `grades.submission_id` menggunakan **`cascadeOnDelete()`**: entitas turunan mengikuti siklus hidup induknya.
   - `grades.graded_by -> users.id` menggunakan **`restrictOnDelete()`**: riwayat siapa dosen yang memberi nilai tidak boleh hilang begitu saja.
2. **Mengapa `grades.submission_id` bersifat `unique`?**  
   Aturan bisnis KampusLMS menetapkan relasi **1-ke-1** antara pengumpulan tugas (`submissions`) dan nilai (`grades`): satu pengumpulan hanya boleh memiliki satu baris nilai aktif. `unique()` pada tingkat database menjamin tidak ada duplikasi baris nilai meskipun terjadi *race condition* atau request ganda, berbeda dengan index biasa yang hanya mempercepat pencarian tanpa menolak duplikat.

---

## 2. BREAK — Lima Kerusakan Lapisan Data & Mass Assignment

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Menghapus `unique(['course_id', 'user_id'])` dari migrasi `course_user`, lalu mendaftarkan mahasiswa yang sama dua kali | Pendaftaran ganda lolos ke database | Mahasiswa yang sama tercatat dua kali pada mata kuliah yang sama. Constraint `unique` di level database wajib ada sebagai pertahanan terakhir. |
| 2 | Menambahkan `'role'` ke `$fillable` model `User`, lalu mengirim `role=admin` saat pembuatan user | Nilai `role` ikut tersimpan sebagai `admin` | **Mass assignment berhasil:** user baru langsung memiliki `role = 'admin'` meski field `role` tidak ada di formulir HTML. |
| 3 | Mengganti `$fillable` dengan `protected $guarded = [];` lalu mengulangi skenario nomor 2 | Semua kolom terbuka terhadap mass assignment | Seluruh kolom tabel bisa ditimpa melalui input request. Karena itu `$guarded = []` dilarang pada model sensitif. |
| 4 | Mengosongkan method `down()` pada satu migrasi lalu menjalankan `php artisan migrate:refresh` | Rollback gagal atau menyisakan tabel lama | `migrate:refresh` gagal saat mencoba membuat ulang tabel yang belum terhapus. Setiap migrasi wajib memiliki `down()` yang simetris dengan `up()`. |
| 5 | Mengubah `restrictOnDelete()` pada `courses.lecturer_id` menjadi `cascadeOnDelete()`, lalu menghapus dosen | Mata kuliah ikut terhapus otomatis | Seluruh mata kuliah beserta materi, tugas, dan nilai mahasiswa di bawah dosen tersebut ikut terhapus berantai (*data loss*). |

Catatan penting dari percobaan HTTP dengan `curl` + cookie/token CSRF: **token CSRF hanya memastikan request berasal dari sesi formulir aplikasi, tetapi tidak mencegah *mass assignment***. Pencegahan *mass assignment* sepenuhnya bergantung pada `$fillable` di Model dan pemilihan kolom eksplisit di Controller.

---

## 3. Jawaban Checkpoint Minggu 3

1. **Constraint pada migrasi yang ditulis:**  
   Pada `courses`: `code` bersifat `unique()`, `lecturer_id` memakai `foreignId()->constrained('users')->restrictOnDelete()`. Pada `course_user`: `unique(['course_id', 'user_id'])` mencegah pendaftaran ganda. Pada `grades`: `submission_id` bersifat `unique()` dan `graded_by` memakai `restrictOnDelete()`.
2. **Kenapa `course_user` punya unique composite?**  
   Agar satu mahasiswa tidak bisa didaftarkan lebih dari satu kali ke mata kuliah yang sama. Jika constraint ini dihapus, operasi enroll berulang akan menghasilkan baris duplikat di tabel pivot.
3. **Apa itu mass assignment dan pencegahannya?**  
   *Mass assignment* terjadi saat input request dimasukkan langsung ke `Model::create($request->all())` sehingga penyerang dapat menyisipkan kolom terlarang seperti `role=admin`. Pencegahannya adalah mendefinisikan `$fillable` yang ketat di Model dan tidak pernah melempar `$request->all()` ke query pembuatan/pembaruan data.
4. **Kenapa `role` tidak boleh ada di `$fillable`?**  
   Agar tidak dapat dimanipulasi lewat input form atau JSON request. Di `UserController`, `role` ditetapkan secara eksplisit (`$user->role = $validated['role'];`) setelah melalui validasi dan otorisasi admin.
5. **Kenapa `lecturer_id` memakai `restrictOnDelete` sementara `materials.course_id` memakai `cascadeOnDelete`?**  
   Menghapus dosen tidak boleh diam-diam menghapus mata kuliah yang mungkin masih memiliki data akademik aktif (`restrictOnDelete`). Sebaliknya, materi adalah bagian langsung dari suatu mata kuliah; jika mata kuliah dihapus, materi di dalamnya ikut dihapus (`cascadeOnDelete`).
6. **Reversibilitas migrasi (`php artisan migrate:refresh`):**  
   Seluruh berkas migrasi di `database/migrations/` memiliki method `down()` untuk rollback tabel dengan urutan terbalik yang aman.

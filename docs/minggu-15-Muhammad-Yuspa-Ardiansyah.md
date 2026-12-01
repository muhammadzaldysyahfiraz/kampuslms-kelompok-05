# Catatan Praktikum Minggu 15 Pemrograman Web

| Identitas | Keterangan |
|:--|:--|
| Nama Mahasiswa | Muhammad Yuspa Ardiansyah |
| NIM | 10241052 |
| Kelompok | 05 |
| Fokus Peran | Backend Developer (integrasi, middleware, queue, dan notifikasi) |

---

## 1. Fitur yang Dibaca

Saya menelusuri alur pengumpulan tugas, penilaian dosen, dan notifikasi nilai. Alur ini menunjukkan bagaimana route, controller, policy, database, dan queue bekerja bersama. Fokusnya bukan hanya melihat respons berhasil, tetapi juga memeriksa siapa yang boleh mengakses data dan apa yang terjadi saat proses berjalan.

## 2. Alur Backend dari Request sampai Response

### A. Pengumpulan Tugas

1. **Route**
   - Web: `POST /assignments/{assignment}/submissions`, nama route `assignments.submissions.store`, di dalam grup autentikasi pada `routes/web.php`.
   - API: `POST /api/v1/assignments/{assignment}/submissions`, dilindungi `auth:sanctum` dan `throttle:60,1` pada `routes/api.php`.
2. **Pemeriksaan akses**
   - `SubmissionController::store()` memanggil `Gate::authorize('create', ...)`.
   - `SubmissionPolicy::create()` mengizinkan mahasiswa yang terdaftar pada mata kuliah tugas tersebut.
   - Saat melihat atau mengunduh submission, `SubmissionPolicy::view()` memastikan mahasiswa hanya mengakses submission miliknya; dosen harus mengampu mata kuliah terkait.
3. **Perbedaan aturan Web dan API**

   | Bagian | Web | API |
   |:--|:--|:--|
   | Validasi berkas | PDF, DOC, DOCX; maksimal 5 MB | PDF, DOC, DOCX, ZIP; maksimal 10 MB |
   | Status tugas | `store()` tidak memeriksa bahwa tugas berstatus `published` | `StoreSubmissionRequest::authorize()` mensyaratkan status `published` |
   | Pengumpulan ulang | Memperbarui submission mahasiswa yang sudah ada | Menolak submission yang sudah ada dengan status `409` |
   | Hasil | Redirect kembali ke halaman sebelumnya | `SubmissionResource` dengan status `201` |

   Pada kedua jalur, berkas disimpan di disk privat `local`. Web mengganti berkas lama setelah penyimpanan baru berhasil; jika penyimpanan database gagal, berkas baru dibersihkan. Jalur API juga menghapus berkas baru jika penyimpanan database gagal.
4. **Model dan database**
   - `Submission::$fillable` hanya mengizinkan `note`; `file_path` disembunyikan dari serialisasi.
   - Constraint unik `assignment_id` dan `user_id` mencegah lebih dari satu baris submission untuk mahasiswa yang sama pada tugas yang sama.
   - `Submission` menghapus berkas terkait saat model dihapus.

### B. Penilaian dan Notifikasi Nilai

1. **Route dan pemeriksaan akses**
   - Web: `POST /submissions/{submission}/grade`, dengan middleware `role:dosen,admin`.
   - API: `PUT /api/v1/submissions/{submission}/grade`, dengan `auth:sanctum` dan `throttle:60,1`.
   - `GradePolicy::create()` hanya mengizinkan dosen yang mengampu mata kuliah submission. Jadi, meskipun middleware route Web mencantumkan `admin`, Policy tetap menolak admin untuk memberi nilai.
2. **Validasi dan penyimpanan nilai**
   - Web: `GradeController::store()` memeriksa Policy, lalu memvalidasi nilai dari `0` sampai batas nilai tugas.
   - API: `GradeSubmissionRequest` melakukan pemeriksaan Policy dan validasi nilai; `feedback` dibatasi maksimal 2.000 karakter.
   - `Grade::$fillable` hanya memuat `score` dan `feedback`. `submission_id` dan `graded_by` diisi dari objek yang sudah diperiksa, bukan dari input bebas pengguna.
   - Database memastikan satu nilai per submission melalui constraint unik pada `grades.submission_id`. Penghapusan submission ikut menghapus nilainya; penghapusan fisik pengguna penilai dibatasi oleh `restrictOnDelete()`.
3. **Event, queue, dan notifikasi**
   - `GradeReleased` dikirim saat nilai baru dibuat atau `score`/`feedback` berubah.
   - `SendGradeNotification` adalah listener antrean (`ShouldQueue`), dengan tiga percobaan dan jeda 10 detik. Listener mengirim notifikasi kepada mahasiswa pemilik submission.
   - `GradeReleasedNotification` menyimpan `grade_id`, `assignment_id`, dan `assignment_title`; angka nilai dan feedback tidak dimasukkan ke payload notifikasi.

## 3. Hal Penting yang Saya Pahami

1. **Middleware dan Policy punya tugas berbeda.** Middleware membatasi akses berdasarkan peran umum. Policy memeriksa hak pengguna terhadap objek tertentu, misalnya apakah dosen memang mengampu kelas tersebut. Karena itu, pengecekan Policy tetap diperlukan walaupun route sudah memakai middleware peran.
2. **Berkas dan kolom sensitif perlu dibatasi.** Penyimpanan privat membuat unduhan melewati controller dan Policy. `$fillable` membatasi kolom yang bisa diisi mass assignment, sementara `$hidden` mencegah jalur berkas ikut terserialisasi.
3. **Web dan API belum sepenuhnya seragam.** Batas ukuran dan jenis berkas, aturan tugas terbit, pengumpulan ulang, serta validasi panjang feedback berbeda. Perbedaan ini perlu disepakati atau disamakan agar perilakunya mudah dijelaskan.
4. **Constraint database menjadi lapisan penjaga tambahan.** Pemeriksaan di controller membantu memberi respons yang sesuai, sedangkan constraint unik menjaga data tetap konsisten walaupun ada request yang bersamaan. Migrasi tabel terkait juga memiliki `down()` untuk membatalkan perubahan skema.
5. **Queue memisahkan proses utama dari notifikasi.** Penyimpanan nilai tidak perlu menunggu pengiriman notifikasi selesai. Test juga memastikan notifikasi hanya diterima pemilik submission dan payload tidak memuat nilai atau feedback.

## 4. Bukti Pengujian di Repositori

| Berkas test | Hal yang diperiksa |
|:--|:--|
| `tests/Feature/WeekFifteenIntegrationResilienceTest.php` | Alur penuh 20 mahasiswa: 18 submission, 18 penilaian, notifikasi, rekap nilai, serta kondisi queue worker berhenti. |
| `tests/Feature/WeekTenNotificationTest.php` | Listener masuk ke queue, notifikasi hanya ke mahasiswa pemilik, payload tanpa nilai/feedback, dan event nilai dari Web maupun API. |
| `tests/Feature/WeekFourteenCoverageTest.php` | Penolakan akses mahasiswa yang tidak terdaftar dan penolakan penilaian oleh dosen yang bukan pengampu. |

Test-test tersebut menggunakan `RefreshDatabase` untuk menyiapkan kondisi database yang terisolasi. Alur uji integrasi Minggu 15 juga memeriksa hasil nyata seperti jumlah submission dan nilai rata-rata kelas, bukan hanya status HTTP.

## 5. Pertanyaan untuk Diskusi dengan Pasangan

1. Apakah aturan submission Web dan API memang sengaja berbeda, terutama status tugas `published`, jenis/ukuran berkas, dan perilaku pengumpulan ulang?
2. Apakah middleware route penilaian Web masih perlu mencantumkan `admin` jika `GradePolicy` hanya mengizinkan dosen pengampu? Apakah validasi `feedback` Web juga perlu diberi batas seperti API?
3. Jika akun dosen di-soft-delete, apakah nama dosen tetap perlu terlihat pada arsip nilai? Relasi `Grade::grader()` saat ini tidak memuat pengguna yang sudah di-soft-delete, sedangkan `restrictOnDelete()` hanya berlaku untuk penghapusan fisik.

## 6. Lokasi Kode Utama

- Route Web dan API: `routes/web.php`, `routes/api.php`
- Upload dan unduh submission: `app/Http/Controllers/SubmissionController.php`
- Aturan upload API: `app/Http/Requests/StoreSubmissionRequest.php`
- Penilaian Web dan API: `app/Http/Controllers/GradeController.php`, `app/Http/Controllers/Api/SubmissionController.php`
- Otorisasi: `app/Policies/SubmissionPolicy.php`, `app/Policies/GradePolicy.php`
- Event, listener, dan notifikasi: `app/Events/GradeReleased.php`, `app/Listeners/SendGradeNotification.php`, `app/Notifications/GradeReleasedNotification.php`
- Constraint database: `database/migrations/2026_09_13_070823_create_submissions_table.php`, `database/migrations/2026_09_13_070833_create_grades_table.php`
- Bukti test: `tests/Feature/WeekFifteenIntegrationResilienceTest.php`, `tests/Feature/WeekTenNotificationTest.php`, `tests/Feature/WeekFourteenCoverageTest.php`

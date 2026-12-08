# Catatan Praktikum Minggu 11 Pemrograman Web: Optimisasi Performa & Indexing Basis Data

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Pengukuran Awal Aplikasi (`docs/performa.md`)

Pengukuran performa dilakukan menggunakan data uji realistis (**36 pengguna**, **5 mata kuliah**, **18 tugas**, dan **125 submissions**), sebagaimana dicatat lengkap pada [`docs/performa.md`](performa.md):

| Halaman | Query Sebelum | Query Sesudah | Waktu Sebelum | Waktu Sesudah | Catatan Utama |
|---|---:|---:|---:|---:|---|
| Daftar Mata Kuliah (`/courses`) | 6 | 6 | 194.9 ms | 182.7 ms | Pagination 15 baris |
| Detail Mata Kuliah (`/courses/{id}`) | ERROR 500 (`preventLazyLoading`) | 11 | Gagal | 45.6 ms | Eager-load `materials.course` & `assignments.course` |
| Daftar Tugas (`/assignments/{id}`) | 15 | 13 | 68.2 ms | 55.4 ms | Pindahkan cek `$isEnrolled` dari Blade ke Controller |
| Rekap Nilai Kelas (`/dosen/courses/{id}/grades`) | 87 (awal w10) | **10** | 1.400 ms | **40.9 ms** | Target modul `< 15 query` tercapai dengan matriks in-memory |
| Dashboard Mahasiswa | 49 | 18 | 99.3 ms | 38.2 ms | Cache agregasi & relasi selektif |
| Dashboard Dosen | 51 | 19 | 80.2 ms | 36.5 ms | Eliminasi relasi siswa berlebih |

Halaman terburuk sebelum optimisasi adalah **Rekap Nilai** (mencapai 87 query / 1.400 ms di awal w10) karena memuat pengumpulan dan nilai di dalam iterasi ganda mahasiswa × tugas, serta **Detail Mata Kuliah** yang sempat memicu pelanggaran `Model::preventLazyLoading()` saat `@can` di Blade mengakses `$material->course`.

---

## 2. BREAK — Tujuh Percobaan Performa

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Mengaktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider` | N+1 tersembunyi langsung melempar exception | Langsung menangkap *lazy loading* tersembunyi di `courses/show.blade.php` saat `MaterialPolicy` mengakses `$material->course`. |
| 2 | Menghapus `with()` pada controller daftar | Jumlah query melonjak sebanding dengan jumlah baris | Terjadi pola query `SELECT ... WHERE id = ?` berulang untuk setiap baris relasi. |
| 3 | Mengganti `withCount('students')` menjadi `count($course->students)` | Memuat seluruh model `User` mahasiswa hanya untuk dihitung | Memori membengkak karena seluruh baris objek `User` dihidrasi di PHP, padahal `withCount()` hanya menjalankan `COUNT(*)` di SQL. |
| 4 | Memeriksa `EXPLAIN` sebelum ada index pada kolom filter seperti `submissions.user_id` | Query melakukan pemindaian penuh | `EXPLAIN` menunjukkan `type = ALL` (full table scan); setelah indeks `idx_submissions_user_id` ditambahkan, `type` berubah menjadi `ref`. |
| 5 | Menjalankan `php artisan config:cache` lalu memanggil `env('APP_NAME')` di luar `config/` | Mengembalikan `null` | Setelah `config:cache` aktif, Laravel tidak lagi membaca `.env` saat runtime; seluruh konfigurasi harus dibaca lewat `config(...)`. |
| 6 | Memasang cache 10 menit pada nilai mahasiswa tanpa invalidasi saat nilai diubah | Mahasiswa melihat nilai lama | Terbukti **data sensitif/transaksional (nilai, pengumpulan, status deadline) tidak boleh di-cache** karena stale data merugikan pengguna. |

---

## 3. Jawaban Checkpoint Minggu 11

1. **Halaman mana yang terburuk sebelum optimisasi dan kenapa?**  
   Halaman **Rekap Nilai** (mencapai 87 query / 1.400 ms di awal w10) karena mengambil submission dan nilai per sel matriks mahasiswa × tugas secara berulang, serta **Detail Mata Kuliah** yang sempat gagal `preventLazyLoading()` akibat relasi `course` pada `Material` belum di-eager load.
2. **Apa beda `withCount('students')` dan `count($course->students)`?**  
   `withCount('students')` menjalankan sub-query `SELECT COUNT(*)` di SQL dan hanya mengembalikan angka integer (`students_count`), sedangkan `count($course->students)` menarik seluruh baris data mahasiswa dari database ke memori PHP hanya untuk dihitung panjang array-nya.
3. **Kenapa indeks `idx_submissions_user_id` diperlukan padahal sudah ada unique `(assignment_id, user_id)`?**  
   Indeks komposit B-Tree bekerja dari kolom paling kiri (`assignment_id`). Query yang hanya memfilter `WHERE user_id = ?` tidak dapat memanfaatkan indeks tersebut secara optimal tanpa indeks tersendiri pada `user_id`.
4. **Sebutkan satu data yang tidak boleh di-cache dan alasannya:**  
   Nilai mahasiswa (`grades`) dan status pengumpulan (`submissions`), karena perubahan oleh dosen/mahasiswa harus langsung terlihat secara real-time tanpa risiko *stale data*.
5. **Apa yang terjadi pada `env()` setelah `config:cache`?**  
   `env()` di luar folder `config/` akan mengembalikan `null` karena Laravel hanya membaca berkas konfigurasi ter-cache (`bootstrap/cache/config.php`) dan tidak lagi memuat `.env`.

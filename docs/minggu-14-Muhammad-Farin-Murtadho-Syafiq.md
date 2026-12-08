# Catatan Praktikum Minggu 14 Pemrograman Web: Debugging dan Testing Basis Data

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Membaca Kegagalan Test & Log Query

Penelusuran alur debugging dan pengujian otomatis pada KampusLMS:

1. **Menjalankan Suite Test (`php artisan test`):**  
   Membaca hasil eksekusi test per berkas pada `tests/Feature/` dengan lingkungan SQLite `:memory:` dan trait `RefreshDatabase`.
2. **Membaca Stack Trace Kegagalan:**  
   Saat satu test dibuat gagal, output PHPUnit menunjuk langsung ke baris assertion pada berkas di `tests/Feature/` beserta baris penyebab di `app/` atau `database/`.
3. **Menelusuri `storage/logs/laravel.log` & `DB::listen()`:**  
   Untuk error runtime seperti `QueryException` atau pelanggaran `preventLazyLoading()`, stack trace ditelusuri dari atas hingga menemukan pemanggilan pertama di folder `app/`. `DB::listen()` / `DB::getQueryLog()` digunakan untuk menghitung jumlah query yang dieksekusi oleh suatu operasi.

---

## 2. BREAK — Tujuh Percobaan Testing & Debugging

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Menulis test yang hanya memeriksa `assertStatus(200)` lalu mengosongkan isi method controller | Test tetap hijau meski fitur rusak | **Test yang menipu:** `assertStatus(200)` hanya membuktikan halaman merespons, bukan membuktikan data tersimpan atau tampil dengan benar. |
| 2 | Menghapus `Gate::authorize()` dari satu controller lalu menjalankan test | Test otorisasi harus gagal | Jika suite test tidak merah saat `Gate::authorize()` dihapus, artinya jalur penolakan (403) belum terlindungi oleh test. |
| 3 | Menghapus `RefreshDatabase` lalu menjalankan test dua kali | Test kedua gagal karena data sisa dari test pertama | Terjadi bentrok `UNIQUE constraint failed` (`email` atau `code` duplikat). `RefreshDatabase` menjaga isolasi tiap test. |
| 4 | Menulis test yang bergantung pada data seeder di lingkungan kosong CI | Gagal di CI karena tabel kosong | Test harus membangkitkan datanya sendiri lewat **Model Factory** tanpa bergantung pada seeder. |
| 5 | Menghapus `Storage::fake()` pada test upload | Berkas uji menumpuk di `storage/app/private` | Memenuhi disk lokal; test upload wajib memakai `Storage::fake('local')`. |
| 6 | Merusak method `down()` pada satu migrasi lalu menjalankan test | `RefreshDatabase` gagal me-reset skema | Membuktikan migrasi wajib reversibel agar CI dan `RefreshDatabase` berjalan normal. |
| 7 | Meninggalkan `dd()` di dalam controller saat `php artisan test` | Eksekusi test terhenti/berantakan | `dd()` membuang output mentah dan menghentikan proses PHP sebelum assertion selesai. |

---

## 3. BUILD — Kontribusi Test Suite Basis Data (`WeekFourteenDatabaseTest.php`)

Pada Minggu 14, saya menulis suite pengujian khusus lapisan basis data di `tests/Feature/WeekFourteenDatabaseTest.php` yang mencakup tiga pengujian utama (dengan `RefreshDatabase` dan `Schema::enableForeignKeyConstraints()`):

1. **`test_seederless_database_factories_can_generate_all_models_without_seeder`:**  
   Memastikan seluruh factory (`User`, `Course`, `Assignment`, `Material`, `Submission`, `Grade`) mampu membangkitkan data lengkap beserta relasinya secara mandiri pada database kosong tanpa bergantung pada seeder (termasuk pemanggilan otonom `Grade::factory()->create()`). Bug kegagalan factory di database kosong ini juga dicatat pada `docs/debugging.md`.
2. **`test_database_cascade_and_restrict_integrity_constraints`:**  
   - Menguji **`restrictOnDelete`** pada `courses.lecturer_id`: memanggil `$dosen->forceDelete()` saat dosen masih mengampu mata kuliah dan memastikan database melempar `QueryException`.
   - Menguji **`cascadeOnDelete`** pada `courses`: menghapus mata kuliah dan memastikan `assignments`, `materials`, `submissions`, serta baris pivot `course_user` ikut terhapus, sementara akun `users` (dosen & mahasiswa) tetap aman.
3. **`test_query_profiling_and_eager_loading_prevents_n_plus_one_on_course_listing`:**  
   Membuat 5 mata kuliah masing-masing dengan dosen dan 3 mahasiswa terdaftar, lalu mengukur query `Course::with('lecturer')->withCount('students')->get()` memakai `DB::enableQueryLog()` dan memastikan total query yang dieksekusi **konstan ($\le 2$ kueri)** tanpa N+1.

---

## 4. Jawaban Checkpoint Minggu 14

1. **Kenapa test yang hanya `assertStatus(200)` sering tidak bermakna?**  
   Status 200 hanya menandakan HTTP request tidak melempar exception, tetapi tidak membuktikan apakah controller benar-benar memproses, menyimpan, atau menyaring data sesuai aturan bisnis.
2. **Kenapa test jalur ditolak lebih penting daripada test jalur sukses?**  
   Kegagalan fungsi pada jalur sukses biasanya cepat disadari pengguna, sedangkan celah keamanan pada jalur ditolak (IDOR, akses lintas peran, eskalasi hak akses) sering tidak terlihat sampai dieksploitasi.
3. **Apa fungsi `RefreshDatabase` dan hubungannya dengan migrasi reversibel?**  
   `RefreshDatabase` memastikan skema database bersih dan terisolasi untuk setiap test (menggunakan transaksi/migrasi ulang), sehingga kegagalan `down()` atau urutan migrasi langsung terdeteksi.
4. **Apa contoh bug yang didokumentasikan di `docs/debugging.md`?**  
   Ketergantungan Model Factory pada data seeder yang menyebabkan test gagal di database kosong CI sebelum dilengkapi *closure fallback* dan diverifikasi oleh `WeekFourteenDatabaseTest`.
5. **Kenapa `dd()` tidak boleh masuk PR, sementara `Log::info()` boleh?**  
   `dd()` menghentikan eksekusi aplikasi (`exit`) dan mencetak dump variabel ke respons HTTP pengguna, sedangkan `Log::info()` mencatat informasi diagnostik terkurasi ke berkas log tanpa mengganggu alur respons.

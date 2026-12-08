# Catatan Praktikum Minggu 9 Pemrograman Web: Upload File Privat dan Pengumpulan Tugas

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Telusuri Satu Berkas

Penelusuran alur penyimpanan dan pengunduhan berkas materi/submission pada KampusLMS:

1. **Lokasi Berkas Fisik:**  
   Berkas yang diunggah disimpan pada disk `'local'` yang berakar di `storage/app/private/` (misalnya `storage/app/private/materials/{course_id}/...` atau `storage/app/private/submissions/{assignment_id}/...`).
2. **Perbandingan `file_path` di Database vs Lokasi Fisik:**  
   Kolom `file_path` di tabel `materials` dan `submissions` menyimpan path relatif terhadap root disk `'local'` (sehingga tidak mengandung path absolut server), sedangkan nama asli berkas dicatat di `original_name` dan ukurannya di `file_size`.
3. **Akses Langsung lewat Browser:**  
   Mencoba membuka URL berkas secara langsung lewat browser gagal (`404 Not Found`) karena `storage/app/private` tidak dipetakan ke `public/`.
4. **Perbedaan Disk `local` dan `public` (`config/filesystems.php`):**  
   Disk `local` mengarah ke `storage/app/private` (tidak dapat diakses publik secara langsung), sedangkan disk `public` mengarah ke `storage/app/public` yang dirancang untuk diekspos ke web.
5. **Efek `php artisan storage:link`:**  
   Perintah ini membuat *symbolic link* dari `public/storage` ke `storage/app/public`. Berkas materi berbayar/internal kelas maupun berkas jawaban mahasiswa **tidak boleh** diletakkan di `storage/app/public`, karena siapa pun di internet bisa mengunduhnya tanpa login hanya dengan menebak URL.

---

## 2. BREAK — Delapan Kerusakan Upload & Storage

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Memindahkan berkas submission ke `storage/app/public` lalu mengakses URL-nya tanpa login | Berkas terbuka langsung tanpa autentikasi | **Kebocoran data:** tugas mahasiswa dapat diunduh dari jendela penyamaran tanpa sesi login. |
| 2 | Menghapus `Gate::authorize()` dari endpoint download lalu mengakses submission mahasiswa lain | Endpoint mengirim file tanpa cek izin | Terjadi IDOR berkas: mahasiswa A dapat mengunduh jawaban mahasiswa B. |
| 3 | Memakai `storeAs()` dengan nama asli (`tugas.pdf`) untuk dua mahasiswa berbeda di tugas yang sama | Berkas kedua menimpa berkas pertama | Mahasiswa pertama kehilangan berkas aslinya dan tertimpa oleh berkas mahasiswa kedua. Nama fisik harus acak/unik (`store()`). |
| 4 | Mengunggah file PHP yang diganti ekstensinya menjadi `.pdf` dengan validasi `extensions` vs `mimes` | `extensions` hanya cek akhiran nama; `mimes` cek isi/MIME | Validasi `extensions:pdf` meloloskan file berbahaya yang hanya diganti namanya; `mimes` memeriksa *magic bytes*/MIME type asli berkas. |
| 5 | Mengubah `max:5120` menjadi `max:5`, lalu mengunggah berkas 1 MB | Validasi menolak file 1 MB | Satuan `max` pada aturan file Laravel adalah **kilobyte (KB)**, jadi `max:5` berarti 5 KB (bukan 5 MB). |
| 6 | Mengatur `upload_max_filesize=1M` di PHP dan mengunggah berkas 3 MB dengan validasi `max:5120` | PHP menolak sebelum Laravel membaca request | Muncul `PostTooLargeException` / penolakan di lapisan PHP sebelum validasi Form Request berjalan. |
| 7 | Mengganti `updateOrCreate` menjadi `create` lalu mengumpulkan tugas dua kali | Constraint unik di database menolak baris kedua | `unique(['assignment_id', 'user_id'])` dari migrasi Minggu 3 melempar `QueryException` dan menyelamatkan tabel dari duplikasi pengumpulan. |
| 8 | Menghapus baris submission langsung lewat SQL | Berkas fisik di `storage/app/private` tertinggal | Terjadi *orphan file* yang memenuhi disk karena penghapusan tidak melewati logika pembersihan storage di controller/model. |

---

## 3. BUILD — Alur Berkas KampusLMS

- Materi (`materials`) dan pengumpulan tugas (`submissions`) menyimpan `file_path`, `original_name`, dan `file_size` dengan berkas fisik berada di disk privat `'local'` (`storage/app/private`).
- Unduhan wajib melewati controller + `Gate::authorize('view', ...)` (`MaterialPolicy` dan `SubmissionPolicy`).
- Pengumpulan tugas menghitung `is_late` di sisi server berdasarkan `now()->greaterThan($assignment->due_at)` dan menolak pengumpulan terlambat jika `allow_late` bernilai `false`.
- Jika penyimpanan database gagal setelah file terunggah, berkas fisik dibersihkan agar tidak meninggalkan *orphan file*.

---

## 4. Jawaban Checkpoint Minggu 9

1. **Kenapa submission tidak boleh disimpan di `storage/app/public`?**  
   Karena `public/storage` terhubung langsung ke folder tersebut, sehingga file di dalamnya dapat diakses langsung lewat HTTP oleh siapa saja tanpa melewati middleware `auth` maupun Policy.
2. **Kenapa nama berkas fisik dibuat acak?**  
   Untuk mencegah tabrakan nama (*overwrite* antar mahasiswa yang sama-sama mengunggah `tugas.pdf`), menghindari celah *path traversal* dari nama file berbahaya, dan mencegah tebakan URL.
3. **Apa beda validasi `mimes` dan `extensions`?**  
   `extensions` hanya melihat akhiran string nama berkas, sedangkan `mimes` memeriksa isi berkas (*MIME type*) sehingga lebih aman terhadap penyamaran file skrip menjadi `.pdf`.
4. **`max:5120` berarti berapa MB dan apa yang membatasinya di server?**  
   `5120` KB = **5 MB**. Batas ini dapat dibatalkan oleh konfigurasi `upload_max_filesize` dan `post_max_size` di `php.ini` atau batas body web server (Nginx/Apache).
5. **Apa yang mencegah mahasiswa mengunduh submission mahasiswa lain?**  
   Endpoint download memanggil `SubmissionPolicy::view()`, yang hanya mengizinkan admin, dosen pengampu mata kuliah terkait, atau mahasiswa dengan `$submission->user_id === $user->id`.
6. **Kenapa `is_late` dihitung di server, bukan dikirim dari browser?**  
   Jam dan input dari browser dapat dimanipulasi oleh pengguna. Server menggunakan waktu server (`APP_TIMEZONE=Asia/Jakarta`) sebagai sumber kebenaran tunggal.

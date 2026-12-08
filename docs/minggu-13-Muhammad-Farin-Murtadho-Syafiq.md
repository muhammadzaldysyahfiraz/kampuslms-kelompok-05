# Catatan Praktikum Minggu 13 Pemrograman Web: Kolaborasi Git, Keamanan Riwayat, dan Peer Review

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Audit Riwayat Git Kelompok (`README.md`)

Berdasarkan rekap `git shortlog -sne --no-merges HEAD` dan `git shortlog -sne HEAD` yang terdokumentasi di `README.md`:

1. **Jumlah Commit Atas Nama Pribadi:**  
   Tercatat **8 commit non-merge** (5 dengan alias `muhammadfarin18` dan 3 dengan alias `BerserkerGats <farin.raihan@gmail.com>`) serta **19 total commit** termasuk merge Pull Request (`Muhammad Farin Murtadho Syafiq`), dari total **142 commit non-merge** (247 total commit) di repositori kelompok.
2. **Evaluasi Sebaran & Konsistensi:**  
   Kontribusi commit terpusat pada fase pembangunan migrasi/seeder, optimisasi indeks performa, serta pembaruan dokumentasi. Pada beberapa minggu yang berfokus pada UI Blade atau deployment, commit memang lebih banyak dilakukan oleh anggota Frontend/Backend lain, sementara bagian database ditangani dalam PR terfokus.
3. **Evaluasi Pesan Commit & Ukuran PR:**  
   Commit yang menggabungkan beberapa berkas migrasi atau dokumentasi sekaligus lebih baik dipecah per unit logis (misalnya `feat(db): tambah indeks performa`, `test(db): tambah uji integritas cascade/restrict`) dengan format **Conventional Commits** (`feat:`, `fix:`, `docs:`, `test:`) agar mudah ditelusuri saat *peer review* maupun *rollback*.

---

## 2. BREAK — Enam Percobaan Alur Kerja Git

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Mencoba commit berkas `.env` **palsu** di branch percobaan | CI/gitignore harus mencegahnya | `.gitignore` mengabaikan `.env`; jika dipaksa (`git add -f`) dan di-push, pipeline CI harus memeriksa dan menolak keberadaan `.env`. |
| 2 | Menghapus `.env` dengan `git rm --cached .env` lalu commit ulang | Berkas hilang dari commit terbaru, tetapi jejak lama tetap ada | **Pelajaran krusial:** berkas tetap tersimpan di riwayat commit sebelumnya! Jika kredensial asli sempat ter-push, seluruh rahasia (`APP_KEY`, password DB) wajib dianggap bocor dan segera dirotasi. |
| 3 | Dua anggota mengubah baris berdekatan di `routes/web.php` lalu merge | Terjadi *merge conflict* | Konflik diselesaikan secara manual dengan memeriksa kedua perubahan agar tidak ada definisi route yang terhapus tidak sengaja. |
| 4 | Mencoba push langsung ke branch `main` | Ditolak oleh *branch protection* | Perubahan ke `main` wajib melalui Pull Request dan lolos CI. |
| 5 | Membuka PR yang status CI-nya merah lalu mencoba merge | Tombol merge terkunci | Branch protection menahan merge selama `php artisan test` belum hijau. |
| 6 | Membuat commit percobaan dengan `git commit --author="..."` | Metadata author Git dapat diubah secara lokal | Membuktikan bahwa identitas commit Git dapat dipalsukan, sehingga penilaian individu tidak bisa hanya mengandalkan jumlah commit melainkan lewat pemahaman kode saat interview. |


---

## 3. BUILD — Peer Review & Standarisasi Kolaborasi Kelompok

- **Standarisasi Repositori Kelompok:**
  - Templat Pull Request dipasang di `.github/pull_request_template.md`.
  - Tabel pembagian kerja dan rincian kontribusi Git pada `README.md` dirapikan secara jujur sesuai `git shortlog`.
  - Temuan *peer review* yang masuk ke Kelompok 05 ditindaklanjuti dan dikunci dengan test regresi (`tests/Feature/WeekThirteenPeerReviewFixTest.php` dan `WeekThirteenDashboardScopeTest.php`).
- **Fokus Peer Review (3 Kategori Temuan: Keamanan, Performa, Struktur):**
  - **Keamanan:** Memeriksa titik otorisasi (`Gate::authorize` / Policy) dan risiko mass assignment pada controller/model.
  - **Performa:** Memeriksa potensi N+1 query (`with()` / `withCount()`), kelengkapan pagination, dan indeks pada kolom filter/foreign key.
  - **Struktur/Keterbacaan:** Memeriksa apakah query database masih bocor ke Blade view atau ada duplikasi logika yang bisa dirapikan ke controller/Form Request.

---

## 4. Jawaban Checkpoint Minggu 13

1. **Kenapa `git rm --cached .env` tidak cukup kalau `.env` sudah pernah ter-push?**  
   Karena commit lama di riwayat Git masih menyimpan isi `.env` tersebut dan bisa dilihat siapa saja yang mengkloning atau membuka riwayat repo. Solusi wajibnya adalah mengganti/merotasi seluruh kredensial dan `APP_KEY` yang sempat terekspos.
2. **Kenapa PR sebaiknya kecil dan fokus satu fitur?**  
   PR kecil lebih cepat dan teliti untuk direview, meminimalkan konflik merge, serta memudahkan pelacakan penyebab jika terjadi regresi di CI atau produksi.
3. **Kenapa penilaian kontribusi tidak bisa hanya berdasarkan jumlah commit?**  
   Selain karena metadata author Git dapat diubah, satu commit besar berisi skema migrasi inti bisa bernilai teknis lebih tinggi daripada puluhan commit kecil perbaikan typo. Karena itu pemahaman saat interview menjadi penentu utama.

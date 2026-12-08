# Catatan Praktikum Minggu 10 Pemrograman Web: Event, Queue, Notifikasi, dan Penilaian (M3)

---

**Nama Mahasiswa:** Muhammad Farin Murtadho Syafiq  
**NIM:** 10241046  

---

## 1. READ — Ikuti Satu Job di Queue Database

Penelusuran alur pengiriman notifikasi asinkron saat dosen menerbitkan tugas baru atau memberi nilai:

1. **Saat Worker Mati & Tugas Baru Dibuat:**  
   Tabel `jobs` di database langsung terisi satu baris baru dengan kolom `queue = 'default'`, `attempts = 0`, dan `available_at`.
2. **Isi Kolom `payload`:**  
   Kolom `payload` berisi JSON ter-serialisasi yang memuat `displayName` listener (misalnya listener `ShouldQueue` untuk `AssignmentPublished` / `GradeReleased`) beserta ID model yang diserialisasi oleh trait `SerializesModels`.
3. **Menjalankan `php artisan queue:work`:**  
   Worker mengambil baris dari `jobs`, memproses listener/notification, lalu menghapus baris tersebut dari `jobs` setelah sukses.
4. **Isi Tabel `notifications`:**  
   Baris pada tabel `notifications` bertambah sesuai jumlah mahasiswa terdaftar di mata kuliah terkait (untuk `AssignmentPublished`) atau satu baris untuk mahasiswa pemilik submission (untuk `GradeReleased`).
5. **Pemeriksaan Kolom `data` Notifikasi:**  
   Kolom `data` hanya menyimpan informasi aman seperti `course_id`, `assignment_id`, judul tugas, dan tautan—**tidak** menyertakan angka `score` atau isi `feedback` penilaian.

---

## 2. BREAK — Delapan Kerusakan Queue & Notifikasi

| # | Yang Dicoba | Prediksi Sebelum Mencoba | Pengamatan & Kesimpulan |
|---|---|---|---|
| 1 | Mengatur `QUEUE_CONNECTION=database` tanpa menjalankan `queue:work`, lalu membuat tugas baru | Request HTTP sukses, tapi notifikasi tidak terkirim | **Kegagalan senyap tanpa error di layar:** job menumpuk di tabel `jobs` karena tidak ada worker yang memprosesnya. |
| 2 | Menghapus `implements ShouldQueue` dari Listener untuk kelas dengan 40 mahasiswa | Request HTTP terasa lambat | Pengiriman notifikasi berjalan sinkron di dalam request utama, memperlambat respons halaman dosen. |
| 3 | Mengatur `QUEUE_CONNECTION=sync` | Listener langsung dieksekusi saat request berlangsung | Berguna saat debugging lokal, tetapi menghilangkan keuntungan pemrosesan asinkron di latar belakang. |
| 4 | Membuat Notification melempar exception saat worker berjalan | Worker mencoba ulang lalu memindahkan job ke `failed_jobs` | Job dicoba hingga batas `$tries`, lalu dicatat ke tabel `failed_jobs` lengkap dengan stack trace exception. |
| 5 | Menghentikan worker di tengah pemrosesan job | Job tidak hilang | Setelah `retry_after` terlewati atau worker berhenti bersih, job tetap aman di tabel `jobs` untuk diproses ulang. |
| 6 | Memasukkan angka `score` ke payload notifikasi lalu memeriksa tabel `notifications` | Nilai mahasiswa tersimpan terbuka di kolom `data` | Membuka risiko kebocoran data nilai di log/tabel notifikasi maupun tampilan ringkas. |
| 7 | Memanggil endpoint "tandai dibaca" menggunakan ID notifikasi milik pengguna lain | Tanpa cek kepemilikan, status `read_at` orang lain berubah | Terjadi IDOR notifikasi; harus dibatasi hanya pada notifikasi milik `$request->user()`. |

---

## 3. Jawaban Checkpoint Minggu 10

1. **Apa yang terjadi kalau queue worker mati saat notifikasi dikirim?**  
   Aplikasi web tetap merespons sukses karena controller hanya memasukkan job ke tabel `jobs`. Namun notifikasi tidak masuk ke tabel `notifications` sampai worker dijalankan kembali.
2. **Kenapa kegagalan itu tidak menghasilkan pesan error dan cara mendeteksinya di produksi?**  
   Karena proses HTTP selesai segera setelah `dispatch` ke tabel `jobs`. Di produksi, hal ini dipantau melalui jumlah antrean di tabel `jobs`, tabel `failed_jobs`, log Laravel, serta memastikan Supervisor atau Cron worker berjalan aktif.
3. **Apa beda `QUEUE_CONNECTION=sync` dan `database`?**  
   `sync` mengeksekusi job langsung di dalam siklus request HTTP (berguna untuk pengujian sederhana/lokal), sedangkan `database` menyimpan job ke tabel `jobs` untuk diproses asinkron di latar belakang oleh `queue:work`.
4. **Akibat jika `ShouldQueue` dihapus dari Listener:**  
   Seluruh pengiriman notifikasi dieksekusi secara sinkron saat dosen menekan tombol simpan, sehingga waktu tunggu halaman meningkat seiring bertambahnya jumlah mahasiswa.
5. **Kenapa nilai mahasiswa tidak boleh masuk payload notifikasi?**  
   Notifikasi hanya berfungsi sebagai pemberi tahu peristiwa ("Nilai tugas X telah dirilis"). Menyimpan skor di kolom `data` notifikasi memperluas permukaan kebocoran data sensitif.
6. **Apa yang mencegah mahasiswa menandai notifikasi orang lain?**  
   Query di controller mengambil notifikasi melalui relasi `$request->user()->notifications()`, sehingga ID notifikasi milik pengguna lain otomatis menghasilkan `404 Not Found`.

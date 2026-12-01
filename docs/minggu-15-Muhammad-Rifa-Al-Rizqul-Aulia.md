# Catatan Praktikum Minggu 15 Pemrograman Web: Integrasi & Latihan READ Berpasangan

---

**Nama Mahasiswa:** Muhammad Rifa Al Rizqul Aulia  
**NIM:** 10241050  
**Kelompok:** 05  
**Pasangan Latihan READ:** Muhammad Yuspa Ardiansyah (`10241052` — Backend: Auth, Middleware, Queue & Deployment/CI)  
**Fokus Peran:** Frontend Developer 2 (Halaman Error Kustom, Empty State Bagian 2, Finalisasi `README.md`, & Latihan READ Lintas Bagian)

---

## 1. Fitur yang Dipelajari (Bukan Tulisan Sendiri)

**Fitur:** Autentikasi Sesi Web, Middleware Pembatasan Peran (`EnsureUserHasRole`) & Reverse Proxy (`trustProxies`), Antrean Notifikasi Asinkron (*Event & Queue*), serta Pipeline Deployment Produksi (Docker/Railway) & CI.

Alasan memilih bagian ini: Sebagai pengembang frontend yang sehari-hari bekerja di lapisan Blade, memahami bagaimana request pengguna diautentikasi, disaring oleh middleware di belakang reverse proxy Railway, diproses secara asinkron di *queue worker*, hingga dideploy lewat `docker/entrypoint.sh` sangat krusial agar siap menjawab pertanyaan lintas-lapisan saat Checkpoint Minggu 15 maupun Interview UAS.

---

## 2. Ringkasan Alur End-to-End yang Dipelajari

### A. Autentikasi Web & Perlindungan Sesi (`app/Http/Controllers/AuthController.php`)

1. **Tampil Formulir Login (`showLogin()`):**
   - Jika `Auth::check()` bernilai `true`, pengguna langsung diarahkan ke `route('dashboard')` agar pengguna yang sudah login tidak kembali ke halaman login.
2. **Proses Login (`login()`):**
   - Memvalidasi `email` (`required|string|email`) dan `password` (`required|string`).
   - Memanggil `Auth::attempt($credentials, $remember)`. Jika gagal, melempar `ValidationException` dengan **satu pesan seragam** (*"Email atau kata sandi yang Anda masukkan salah."*) untuk mencegah *user enumeration* (penyerang tidak bisa menebak apakah email terdaftar atau tidak).
   - Jika berhasil, memanggil `$request->session()->regenerate()` untuk mencegah serangan *session fixation*, lalu `redirect()->intended(route('dashboard'))`.
3. **Proses Logout (`logout()`):**
   - Memanggil `Auth::logout()`, `$request->session()->invalidate()`, dan `$request->session()->regenerateToken()` agar ID sesi dan token CSRF lama tidak dapat digunakan ulang.

### B. Middleware Peran & Konfigurasi Reverse Proxy (`bootstrap/app.php` & `EnsureUserHasRole.php`)

1. **Alias Middleware `'role'` (`bootstrap/app.php:18-20`):**
   - Di Laravel 12 tidak ada lagi `app/Http/Kernel.php`; alias middleware didaftarkan langsung pada `Application::configure()->withMiddleware(...)`.
   - `EnsureUserHasRole::handle()` (`app/Http/Middleware/EnsureUserHasRole.php:11-31`) mengecek apakah `$request->user()` ada (jika tidak → `abort(401)`), lalu mencocokkan `$user->role` dengan daftar `$roles` menggunakan `in_array(..., true)` (perbandingan ketat; jika tidak cocok → `abort(403)`).
2. **Trust Proxies untuk Railway (`bootstrap/app.php:30`):**
   - `$middleware->trustProxies(at: '*')` wajib dipasang karena Railway menghentikan TLS di *edge reverse proxy* dan meneruskan request via HTTP dengan header `X-Forwarded-Proto: https` dan `X-Forwarded-For`.
   - Tanpa konfigurasi ini, seluruh pengguna dianggap datang dari satu IP proxy (sehingga `throttle:5,1` pada `/login` memblokir semua pengguna sekaligus) dan aset/redirect berpotensi dihasilkan dengan skema `http://` (*mixed content*).
3. **Exception Rendering JSON (`bootstrap/app.php:32-52`):**
   - Request yang mengarah ke `api/*` atau meminta JSON otomatis mendapatkan respons JSON (`422` untuk validasi dan `403` untuk `AuthorizationException`), bukan halaman HTML.

### C. Event & Queue Notifikasi Tugas Baru (`SendAssignmentNotification.php`)

1. Saat tugas diterbitkan, event `AssignmentPublished` dipicu.
2. Listener `SendAssignmentNotification` (`app/Listeners/SendAssignmentNotification.php`) mengimplementasikan `ShouldQueue` dengan `$tries = 3` dan `$backoff = 10`.
3. Di dalam `handle()`, listener memanggil `$assignment->loadMissing('course')` (penting karena setelah deserialisasi dari tabel `jobs`, relasi belum tentu ikut termuat), mengambil daftar mahasiswa terdaftar pada mata kuliah terkait (`where('role', 'mahasiswa')`), lalu mengirim `NewAssignmentNotification` via `Notification::send(...)`.
4. Jika 3 percobaan tetap gagal, method `failed()` mencatat kegagalan ke `Log::error(...)` agar dapat ditelusuri tanpa menjatuhkan request utama mahasiswa/dosen.
5. **Ketahanan saat Queue Worker mati (BREAK #8):** Karena `QUEUE_CONNECTION=database`, request menyimpan tugas/pengumpulan tetap sukses dan job hanya mengantre di tabel `jobs` hingga worker menyala lagi.

### D. Pipeline Deployment Produksi & CI (`docker/entrypoint.sh` & `.github/workflows/ci.yml`)

1. **Entrypoint Produksi (`docker/entrypoint.sh`):**
   - Menyesuaikan port dinamis Railway (`$PORT`), menyiapkan izin direktori `storage/` & `bootstrap/cache`, dan menjalankan `php artisan migrate --force` dengan mekanisme retry (maks. 10 percobaan jeda 3 detik) saat MySQL baru menyala.
   - **Seeding Aman:** `db:seed --force` hanya dijalankan jika `User::count() == 0` (*first boot*).
   - **Fail-Fast Keamanan Akun Demo (`entrypoint.sh:52-60`):** Pada `APP_ENV=production`, container **sengaja berhenti (`exit 1`)** jika salah satu dari `DEMO_ADMIN_PASSWORD`, `DEMO_DOSEN_PASSWORD`, atau `DEMO_MAHASISWA_PASSWORD` kosong, sehingga akun demo tidak pernah aktif dengan password default `'password'`.
   - Menjalankan `config:cache`, `route:cache`, `view:cache`, `event:cache`, lalu menyerahkan proses utama ke `supervisord` (Apache + 2 proses `queue:work`).
2. **GitHub Actions CI (`.github/workflows/ci.yml`):**
   - Menjalankan instalasi Composer + build Vite (`npm ci && npm run build`), memastikan `.env` tidak ter-track di Git, menjalankan `migrate:fresh --seed --force`, menguji reversibilitas migrasi lewat `migrate:refresh --force`, dan menjalankan `php artisan test`.

---

## 3. Ringkasan Pemahaman Pribadi (Kesiapan UAS)

1. **Kenapa pesan gagal login seragam?** Mencegah *user enumeration*; penyerang tidak bisa membedakan akun yang terdaftar vs tidak terdaftar.
2. **Kenapa `Middleware role` tidak cukup tanpa `Policy`?** Middleware `role` hanya memeriksa peran umum (misal: apakah dia `dosen`?), sedangkan `Policy` memeriksa kepemilikan objek spesifik (misal: apakah dia dosen pengampu mata kuliah tersebut?).
3. **Kenapa `config:cache` membuat panggilan `env()` di luar `config/` berbahaya?** Setelah `config:cache`, Laravel tidak lagi memuat `.env` saat runtime sehingga `env()` di controller/view akan mengembalikan `null`; seluruh konfigurasi wajib dibaca via `config(...)`.
4. **Apa efeknya jika queue worker mati?** Aplikasi utama tetap berjalan (simpan tugas/nilai tidak gagal), hanya pengiriman notifikasi tertunda di tabel `jobs` sampai worker hidup kembali.

---

## 4. Pertanyaan yang Belum Terjawab / Perlu Dikonfirmasi ke Ardiansyah

1. **Konfigurasi `supervisord.conf` & Restart Queue Worker:**
   - Pada `docker/entrypoint.sh`, proses diserahkan ke `supervisord` setelah container baru start. Saat deploy ulang di Railway, apakah container lama otomatis berhenti sehingga worker baru selalu memakai kode terbaru, atau pernah ditemui kasus *stale worker* yang masih memerlukan `php artisan queue:restart`?
2. **Sinkronisasi `throttle` Login di Belakang `trustProxies(at: '*')`:**
   - Dengan `$middleware->trustProxies(at: '*')`, apakah header `X-Forwarded-For` di Railway sudah terverifikasi mengembalikan IP klien yang berbeda antar HP/jaringan saat uji coba di produksi, atau masih perlu membatasi daftar header proxy tertentu?
3. **Monitoring Job Gagal (`failed_jobs`) di Produksi:**
   - Jika `SendAssignmentNotification` atau `SendGradeNotification` gagal setelah 3 kali retry di Railway, bagaimana prosedur pengecekan cepat yang disarankan tim backend saat demo UAS (apakah lewat Railway CLI `php artisan queue:failed` atau langsung inspeksi log `storage/logs/laravel.log`)?

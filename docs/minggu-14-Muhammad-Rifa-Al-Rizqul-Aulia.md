# Catatan Praktikum Minggu 14 — Debugging dan Feature Testing

---

**Nama Mahasiswa:** Muhammad Rifa Al Rizqul Aulia  
**NIM:** 10241050  
**Kelompok:** 05  
**Fokus Peran:** Frontend Developer — Cakupan Feature Test Web, Perbaikan `AuditPagesTest`, & Pemetaan Keamanan (`docs/keamanan.md`)

---

## 1. Ringkasan Pekerjaan Minggu 14

Pada Minggu 14, fokus pengerjaan saya adalah melengkapi cakupan **feature test** jalur web di seluruh peran (`guest`, `admin`, `dosen`, `mahasiswa`), memperbaiki `AuditPagesTest` agar tidak bergantung pada assertion dangkal, serta menautkan setiap titik rawan IDOR pada [docs/keamanan.md](keamanan.md) ke test regresi yang membuktikannya tertutup.

Commit terkait pada repositori:
- `87650f2` — `test(w14): lengkapi feature test cakupan minggu 14 dan perbaiki AuditPagesTest`
- `9131ef7` — `docs(w14): lengkapi rujukan WeekFourteenCoverageTest di docs/keamanan.md`

---

## 2. READ — Membaca Kegagalan Test & Stack Trace

1. Menjalankan `php artisan test` untuk memeriksa status baseline seluruh feature test yang berjalan pada SQLite `:memory:` (`phpunit.xml`), sehingga sepenuhnya terpisah dari database lokal dan produksi.
2. Menelusuri kegagalan `AuditPagesTest.php` — ditemukan ketidakcocokan assertion halaman dengan alur otorisasi terbaru; saat membaca stack trace, fokus pemeriksaan diarahkan ke baris pertama yang menunjuk kode di `app/` dan `tests/`, bukan `vendor/`.
3. Memverifikasi bahwa setiap test memakai `RefreshDatabase`, membuat data mandiri lewat Model Factories (tidak bergantung pada seeder), serta memakai `Storage::fake('local')` dan `Notification::fake()` agar tidak meninggalkan berkas fisik di `storage/` maupun efek samping antar-test.

---

## 3. BREAK & FIX — Menghindari "Test yang Menipu"

Sesuai materi Minggu 14, test yang hanya memeriksa `assertStatus(200)` tidak menjamin keamanan maupun kebenaran fitur. Oleh karena itu, seluruh 10 test yang ditambahkan pada `tests/Feature/WeekFourteenCoverageTest.php` memverifikasi **kode status persis (`302`, `403`, `404`) sekaligus efek nyata di database dan penyimpanan lokal**:

| # | Nama Test (`WeekFourteenCoverageTest`) | Jalur yang Diuji | Assertion Bermakna |
|:-:|:---|:---|:---|
| 1 | `test_guest_is_redirected_to_login_for_protected_web_routes_and_downloads` | Akses tamu ke rute terproteksi & unduhan berkas | `assertRedirect(route('login'))` |
| 2 | `test_admin_can_update_course_while_lecturer_and_student_cannot_create_update_or_delete_courses` | CRUD mata kuliah lintas peran | Admin berhasil (`assertDatabaseHas`), dosen & mahasiswa ditolak `403` |
| 3 | `test_student_web_courses_index_and_show_are_scoped_to_enrolled_courses` | Cakupan daftar & detail mata kuliah mahasiswa | Hanya mata kuliah terdaftar tampil (`assertSee` / `assertDontSee`), kelas lain `403` |
| 4 | `test_other_lecturer_cannot_upload_update_or_delete_material_in_another_lecturers_course` | IDOR unggah/ubah/hapus materi oleh dosen lain | `assertForbidden()` & baris + berkas materi tetap utuh |
| 5 | `test_course_lecturer_can_update_and_delete_own_material_cleaning_up_old_file` | Ubah & hapus materi oleh dosen pengampu | Berkas lama terhapus di `Storage::disk('local')` (`assertMissing`) |
| 6 | `test_nested_material_binding_rejects_material_from_another_course` | Scoped route model binding lintas mata kuliah | `assertNotFound()` (`404`) saat pasangan `{course}` & `{material}` tidak cocok |
| 7 | `test_other_lecturer_cannot_update_or_delete_assignment_via_web` | IDOR ubah/hapus tugas oleh dosen lain | `assertForbidden()` & data tugas tetap ada di database |
| 8 | `test_non_enrolled_student_cannot_submit_assignment` | Pengumpulan tugas oleh mahasiswa tidak terdaftar | `assertForbidden()` & `assertDatabaseMissing('submissions', ...)` |
| 9 | `test_web_grading_succeeds_for_course_lecturer_and_forbids_other_lecturer_and_student` | Penilaian web oleh dosen pengampu vs dosen lain/mahasiswa | Dosen pengampu sukses + `assertDatabaseHas('grades')`, peran lain `403` |
| 10 | `test_non_admin_cannot_access_or_create_users_in_admin_routes` | Akses manajemen pengguna oleh non-admin | `assertForbidden()` & akun baru tidak tercatat |

Selain itu, saya memperbaiki `tests/Feature/AuditPagesTest.php` agar memeriksa tampilan & akses seluruh halaman utama lintas peran dengan benar, serta melengkapi kolom **Feature test** pada [docs/keamanan.md](keamanan.md).

---

## 4. BUILD — Verifikasi Test & CI

- Seluruh pengujian dijalankan via `php artisan test --compact` dan berstatus hijau.
- Workflow [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) menjalankan `migrate:fresh --seed --force`, uji reversibilitas `migrate:refresh --force`, serta `php artisan test` otomatis pada setiap push dan Pull Request ke `main`.
- Tiga+ bug nyata beserta langkah diagnosis dan test regresinya telah didokumentasikan pada [docs/debugging.md](debugging.md).

---

## 5. Ringkasan Jawaban Checkpoint Minggu 14

1. **Mengapa test yang hanya `assertStatus(200)` menipu?** Karena tidak memverifikasi isi respons, perubahan database, maupun penolakan akses; controller yang dikosongkan pun bisa tetap meloloskan test tersebut.
2. **Mengapa test jalur ditolak (`403`/`404`) lebih penting daripada jalur sukses?** Karena satu celah otorisasi (IDOR) dapat membocorkan data nilai atau berkas mahasiswa lain tanpa memicu error, dan test jalur ditolak membuktikan `Gate::authorize()` / Policy benar-benar aktif.
3. **Apa peran `RefreshDatabase`?** Mengisolasi database tiap test agar tidak saling mengotori; karena mengandalkan migrasi bersih, seluruh berkas migrasi wajib reversible (`up()` & `down()`).
4. **Mengapa `dd()` dilarang masuk PR sedangkan `Log::info()` diperbolehkan?** `dd()` menghentikan eksekusi dan mencetak data internal langsung ke layar pengguna/merusak test, sedangkan `Log::info()` mencatat secara aman ke berkas log server tanpa memutus respons (dengan syarat tidak mencatat kredensial/token).

<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeekFifteenFrontendPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_custom_error_views_render_cleanly_without_leaking_internals(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);

        // 404 nyata melalui HTTP
        $this->actingAs($student)
            ->get('/halaman-yang-tidak-pernah-ada-w15')
            ->assertNotFound()
            ->assertSee('Error 404')
            ->assertSee('Tersesat di Koridor Kampus')
            ->assertSee('Kembali ke dashboard');

        // 403 nyata melalui HTTP (mahasiswa mengakses manajemen pengguna admin)
        $this->actingAs($student)
            ->get(route('users.index'))
            ->assertForbidden()
            ->assertSee('Error 403')
            ->assertSee('Anda Tidak Memiliki Izin')
            ->assertSee('Kembali ke dashboard');

        // 419 kustom (sesi kedaluwarsa) untuk pengguna login maupun tamu
        $this->actingAs($student);
        $html419Auth = view('errors.419')->render();
        $this->assertStringContainsString('Error 419', $html419Auth);
        $this->assertStringContainsString('Sesi Halaman Telah Berakhir', $html419Auth);
        $this->assertStringContainsString('Muat ulang halaman', $html419Auth);
        $this->assertStringContainsString('Kembali ke dashboard', $html419Auth);
        $this->assertStringNotContainsString('VerifyCsrfToken', $html419Auth);

        // 500 kustom (standalone, aman tanpa bocoran stack trace / kredensial)
        auth()->logout();
        $html500 = view('errors.500')->render();
        $this->assertStringContainsString('Error 500', $html500);
        $this->assertStringContainsString('Terjadi Kendala di Sisi Server', $html500);
        $this->assertStringContainsString('Coba muat ulang', $html500);
        $this->assertStringContainsString('Kembali ke beranda', $html500);
        $this->assertStringNotContainsString('Stack trace', $html500);
        $this->assertStringNotContainsString('SQLSTATE', $html500);
    }

    public function test_empty_states_on_submissions_assignments_and_grades_pages_are_clear(): void
    {
        $lecturer = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $emptyCourse = Course::factory()->create([
            'lecturer_id' => $lecturer->id,
            'status' => 'active',
        ]);

        $assignment = Assignment::factory()->create([
            'course_id' => $emptyCourse->id,
            'created_by' => $lecturer->id,
            'status' => 'published',
            'due_at' => now()->addDays(3),
        ]);

        // Mahasiswa tanpa submission
        $this->actingAs($student)
            ->get(route('mahasiswa.submissions.index'))
            ->assertOk()
            ->assertSee('Belum Ada Pengumpulan Tugas')
            ->assertSee('Lihat Daftar Mata Kuliah');

        // Mahasiswa tanpa riwayat nilai
        $this->actingAs($student)
            ->get(route('mahasiswa.grades.index'))
            ->assertOk()
            ->assertSee('Belum Ada Riwayat Tugas atau Nilai');

        // Dosen melihat tugas pada kelas tanpa mahasiswa terdaftar
        $this->actingAs($lecturer)
            ->get(route('assignments.show', $assignment))
            ->assertOk()
            ->assertSee('Belum Ada Mahasiswa Terdaftar')
            ->assertSee('Kelola Peserta Mata Kuliah');

        // Dosen membuka rekap nilai kelas tanpa mahasiswa (pastikan tidak division by zero)
        $this->actingAs($lecturer)
            ->get(route('dosen.courses.grades.index', $emptyCourse))
            ->assertOk()
            ->assertSee('Belum Ada Mahasiswa Terdaftar');
    }

    public function test_long_filenames_and_long_titles_render_safely_across_views(): void
    {
        $lecturer = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $longCourseName = str_repeat('PemrogramanWebLanjut', 10); // 200 karakter tanpa spasi
        $longFileName = str_repeat('laporan_praktikum_minggu_15_', 5).'final_revisi.pdf';

        $course = Course::factory()->create([
            'name' => $longCourseName,
            'lecturer_id' => $lecturer->id,
            'status' => 'active',
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $material = Material::factory()->create([
            'course_id' => $course->id,
            'uploaded_by' => $lecturer->id,
            'type' => 'file',
            'file_path' => 'materials/dummy.pdf',
            'original_name' => $longFileName,
            'file_size' => 102400,
            'mime_type' => 'application/pdf',
        ]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'status' => 'published',
            'due_at' => now()->addDays(2),
        ]);

        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'file_path' => 'submissions/dummy.pdf',
            'original_name' => $longFileName,
            'file_size' => 204800,
        ]);

        $this->actingAs($student)
            ->get(route('materials.show', $material))
            ->assertOk()
            ->assertSee($longFileName)
            ->assertSee('break-all', false);

        $this->actingAs($student)
            ->get(route('assignments.show', $assignment))
            ->assertOk()
            ->assertSee($longFileName)
            ->assertSee('break-all', false);

        $this->actingAs($student)
            ->get(route('submissions.show', $submission))
            ->assertOk()
            ->assertSee($longFileName)
            ->assertSee('break-all', false);

        $this->actingAs($student)
            ->get(route('mahasiswa.submissions.index'))
            ->assertOk()
            ->assertSee($longFileName)
            ->assertSee('title="'.$longFileName.'"', false);

        $this->actingAs($lecturer)
            ->get(route('dosen.courses.grades.index', $course))
            ->assertOk()
            ->assertSee($longCourseName);
    }
}

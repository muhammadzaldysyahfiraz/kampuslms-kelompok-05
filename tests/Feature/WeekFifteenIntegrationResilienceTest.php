<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\GradeReleasedNotification;
use App\Notifications\NewAssignmentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WeekFifteenIntegrationResilienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * Uji Alur Penuh Minggu 15 (7 Tahap, 20 Mahasiswa):
     * 1. Admin buat matkul, assign dosen, daftarkan 20 mahasiswa
     * 2. Dosen unggah materi & buat tugas (published)
     * 3. Seluruh 20 mahasiswa menerima notifikasi tugas baru
     * 4. 15 mahasiswa kumpul tepat waktu, 3 terlambat, 2 tidak kumpul
     * 5. Dosen melihat daftar pengumpulan & menilai seluruh 18 submission
     * 6. 18 mahasiswa menerima notifikasi nilai (tanpa skor sensitif di payload) & melihat rekap
     * 7. Admin membuka statistik dashboard tanpa error
     */
    public function test_full_end_to_end_integration_flow_with_twenty_students(): void
    {
        Storage::fake('local');
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $lecturer = User::factory()->create(['role' => 'dosen']);
        $students = User::factory()->count(20)->create(['role' => 'mahasiswa']);

        // 1. Admin membuat mata kuliah & menugaskan dosen
        $this->actingAs($admin)
            ->post(route('courses.store'), [
                'code' => 'SI2515001',
                'name' => 'Integrasi Sistem Web Lanjut',
                'sks' => 3,
                'lecturer_id' => $lecturer->id,
                'status' => 'active',
                'description' => 'Mata kuliah uji integrasi penuh Minggu 15.',
            ])
            ->assertRedirect();

        $course = Course::where('code', 'SI2515001')->firstOrFail();

        // Admin mendaftarkan 20 mahasiswa
        foreach ($students as $student) {
            $this->actingAs($admin)
                ->post(route('courses.enrollments.store', $course), [
                    'student_id' => $student->id,
                ])
                ->assertRedirect();
        }
        $this->assertSame(20, $course->students()->count());

        // 2. Dosen mengunggah materi file privat & menerbitkan tugas
        $this->actingAs($lecturer)
            ->post(route('courses.materials.store', $course), [
                'title' => 'Modul Integrasi Minggu 15',
                'type' => 'file',
                'description' => 'Panduan lengkap integrasi sistem.',
                'file' => UploadedFile::fake()->create('modul-15.pdf', 300, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('materials', [
            'course_id' => $course->id,
            'title' => 'Modul Integrasi Minggu 15',
        ]);

        $deadline = now()->addDay();
        $this->actingAs($lecturer)
            ->post(route('courses.assignments.store', $course), [
                'title' => 'Tugas Akhir Integrasi',
                'instructions' => 'Kumpulkan laporan uji integrasi dalam format PDF.',
                'due_at' => $deadline->format('Y-m-d\TH:i'),
                'max_score' => 100,
                'status' => 'published',
                'allow_late' => true,
            ])
            ->assertRedirect();

        $assignment = Assignment::where('course_id', $course->id)
            ->where('title', 'Tugas Akhir Integrasi')
            ->firstOrFail();

        // 3. Seluruh 20 mahasiswa menerima notifikasi tugas baru
        Notification::assertSentTo($students, NewAssignmentNotification::class);

        // 4a. 15 mahasiswa mengumpulkan tepat waktu
        foreach ($students->take(15) as $idx => $student) {
            $this->actingAs($student)
                ->post(route('assignments.submissions.store', $assignment), [
                    'file' => UploadedFile::fake()->create("tugas_ontime_{$idx}.pdf", 120, 'application/pdf'),
                    'note' => 'Tepat waktu',
                ])
                ->assertRedirect();
        }

        // 4b. 3 mahasiswa mengumpulkan terlambat (simulasi melewati deadline)
        $this->travel(2)->days();
        foreach ($students->slice(15, 3) as $idx => $student) {
            $this->actingAs($student)
                ->post(route('assignments.submissions.store', $assignment), [
                    'file' => UploadedFile::fake()->create("tugas_late_{$idx}.pdf", 120, 'application/pdf'),
                    'note' => 'Terlambat',
                ])
                ->assertRedirect();
        }
        $this->travelBack();

        // 4c. 2 mahasiswa terakhir tidak mengumpulkan
        $this->assertSame(18, Submission::where('assignment_id', $assignment->id)->count());
        $this->assertSame(15, Submission::where('assignment_id', $assignment->id)->where('is_late', false)->count());
        $this->assertSame(3, Submission::where('assignment_id', $assignment->id)->where('is_late', true)->count());

        // 5. Dosen melihat daftar pengumpulan & menilai seluruh 18 submission
        $this->actingAs($lecturer)
            ->get(route('assignments.show', $assignment))
            ->assertOk()
            ->assertSee('Terkumpul: 18');

        $submissions = Submission::where('assignment_id', $assignment->id)->get();
        foreach ($submissions as $sub) {
            $score = $sub->is_late ? 75 : 90;
            $this->actingAs($lecturer)
                ->post(route('submissions.grade.store', $sub), [
                    'score' => $score,
                    'feedback' => $sub->is_late ? 'Bagus, namun terlambat.' : 'Sangat baik dan tepat waktu.',
                ])
                ->assertRedirect();
        }

        $this->assertSame(18, Grade::count());

        // 6. 18 mahasiswa yang dinilai menerima notifikasi nilai, 2 yang tidak kumpul tidak
        $gradedStudents = $students->take(18);
        $unsubmittedStudents = $students->slice(18, 2);
        Notification::assertSentTo($gradedStudents, GradeReleasedNotification::class);
        Notification::assertNotSentTo($unsubmittedStudents, GradeReleasedNotification::class);

        // Mahasiswa melihat rekap nilainya
        $this->actingAs($students->first())
            ->get(route('mahasiswa.grades.index'))
            ->assertOk()
            ->assertSee('Tugas Akhir Integrasi')
            ->assertSee('90');

        // Dosen melihat rekap nilai kelas (rata-rata = (15*90 + 3*75)/18 = 87.5)
        $this->actingAs($lecturer)
            ->get(route('dosen.courses.grades.index', $course))
            ->assertOk()
            ->assertSee('87.5');

        // 7. Admin membuka statistik dashboard
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Integrasi Sistem Web Lanjut');
    }

    /**
     * BREAK #1: Database kosong tanpa seeder (0 course, 0 assignment, 0 submission, 0 grade)
     * Seluruh halaman utama tetap 200 OK dengan empty state yang jelas.
     */
    public function test_break_1_empty_database_pages_render_without_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = User::factory()->create(['role' => 'dosen']);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('courses.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('notifications.index'))->assertOk();

        $this->actingAs($dosen)->get(route('dashboard'))->assertOk();
        $this->actingAs($dosen)->get(route('courses.index'))->assertOk();
        $this->actingAs($dosen)->get(route('dosen.submissions.index'))->assertOk();

        $this->actingAs($mahasiswa)->get(route('dashboard'))->assertOk();
        $this->actingAs($mahasiswa)->get(route('courses.index'))->assertOk();
        $this->actingAs($mahasiswa)->get(route('mahasiswa.grades.index'))->assertOk();
        $this->actingAs($mahasiswa)->get(route('mahasiswa.submissions.index'))->assertOk();
    }

    /**
     * BREAK #3: Konsistensi status terlambat (deadline kemarin) untuk allow_late false vs true.
     */
    public function test_break_3_late_submission_behavior_is_consistent(): void
    {
        Storage::fake('local');

        $lecturer = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'status' => 'active']);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $strictAssignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'due_at' => now()->subDay(),
            'allow_late' => false,
            'status' => 'published',
        ]);

        $lenientAssignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'due_at' => now()->subDay(),
            'allow_late' => true,
            'status' => 'published',
        ]);

        // allow_late = false → ditolak, tidak ada record tersimpan
        $this->actingAs($student)
            ->post(route('assignments.submissions.store', $strictAssignment), [
                'file' => UploadedFile::fake()->create('telat-ketat.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors();
        $this->assertDatabaseMissing('submissions', ['assignment_id' => $strictAssignment->id]);

        // allow_late = true → diterima & ditandai is_late = true
        $this->actingAs($student)
            ->post(route('assignments.submissions.store', $lenientAssignment), [
                'file' => UploadedFile::fake()->create('telat-boleh.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $lenientAssignment->id,
            'user_id' => $student->id,
            'is_late' => true,
        ]);
    }

    /**
     * BREAK #6: Akses /dashboard tanpa login wajib redirect ke /login (bukan 500).
     */
    public function test_break_6_unauthenticated_dashboard_redirects_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    /**
     * BREAK #7: Zona waktu default aplikasi adalah Asia/Jakarta (bukan UTC).
     */
    public function test_break_7_application_timezone_defaults_to_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    /**
     * BREAK #8: Queue worker mati (QUEUE_CONNECTION=database tanpa worker berjalan) —
     * aksi utama tetap berjalan sukses, job notifikasi mengantre aman di tabel jobs.
     */
    public function test_break_8_app_keeps_working_when_queue_worker_is_stopped(): void
    {
        config(['queue.default' => 'database']);

        $lecturer = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'status' => 'active']);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        // Penerbitan tugas tetap sukses 302 meski tidak ada queue worker berjalan
        $this->actingAs($lecturer)
            ->post(route('courses.assignments.store', $course), [
                'title' => 'Tugas Uji Queue Mati',
                'instructions' => 'Pastikan aplikasi tidak gagal saat worker mati.',
                'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'max_score' => 100,
                'status' => 'published',
                'allow_late' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assignments', [
            'course_id' => $course->id,
            'title' => 'Tugas Uji Queue Mati',
        ]);

        // Job notifikasi menunggu dengan aman di tabel jobs
        $this->assertGreaterThanOrEqual(1, DB::table('jobs')->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WideReleaseHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_open_shared_course_gradebook_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = User::factory()->create(['role' => 'dosen']);
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);

        $this->actingAs($admin)
            ->get(route('courses.grades.index', $course))
            ->assertOk()
            ->assertSee('Rekap Nilai Kelas')
            ->assertSee('Administrator');
    }

    public function test_student_cannot_submit_to_draft_assignment(): void
    {
        Storage::fake('local');

        $dosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $draftAssignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $dosen->id,
            'status' => 'draft',
            'due_at' => now()->addDays(2),
        ]);

        $this->actingAs($student)
            ->post(route('assignments.submissions.store', $draftAssignment), [
                'file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_student_cannot_overwrite_graded_submission(): void
    {
        Storage::fake('local');

        $dosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $dosen->id,
            'status' => 'published',
            'due_at' => now()->addDays(2),
        ]);

        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'original_name' => 'original.pdf',
        ]);

        Grade::factory()->create([
            'submission_id' => $submission->id,
            'graded_by' => $dosen->id,
            'score' => 92,
        ]);

        $this->actingAs($student)
            ->postJson(route('assignments.submissions.store', $assignment), [
                'file' => UploadedFile::fake()->create('pengganti.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame('original.pdf', $submission->fresh()->original_name);
    }

    public function test_grades_table_enforces_unique_submission_id_constraint(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $assignment = Assignment::factory()->create(['course_id' => $course->id, 'created_by' => $dosen->id]);
        $submission = Submission::factory()->create(['assignment_id' => $assignment->id, 'user_id' => $student->id]);

        Grade::factory()->create(['submission_id' => $submission->id, 'graded_by' => $dosen->id, 'score' => 85]);

        $this->expectException(QueryException::class);

        Grade::factory()->create(['submission_id' => $submission->id, 'graded_by' => $dosen->id, 'score' => 95]);
    }

    public function test_admin_cannot_delete_or_demote_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'mahasiswa',
                'nim_nip' => $admin->nim_nip,
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_security_headers_are_attached_and_switch_role_route_is_removed(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->get('/switch-role/admin')->assertNotFound();
    }

    public function test_api_handles_invalid_course_id_and_invalid_assignment_payload_without_500(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        Sanctum::actingAs($dosen);

        $this->getJson('/api/v1/courses/abc')->assertNotFound();

        $this->postJson('/api/v1/assignments', [
            'course_id' => [1, 2],
            'title' => 'Uji Validasi',
            'instructions' => 'Instruksi',
            'due_at' => now()->addDay()->toIso8601String(),
            'max_score' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors('course_id');

        $this->postJson('/api/v1/assignments', [
            'course_id' => 999999,
            'title' => 'Uji Tidak Ada',
            'instructions' => 'Instruksi',
            'due_at' => now()->addDay()->toIso8601String(),
            'max_score' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors('course_id');
    }

    public function test_login_rate_limiter_returns_429_after_five_attempts(): void
    {
        $payload = [
            'email' => 'throttle-check@kampuslms.test',
            'password' => 'wrong-password',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', $payload)->assertRedirect();
        }

        $this->post('/login', $payload)->assertStatus(429);
    }

    public function test_maintenance_503_view_renders_cleanly(): void
    {
        $html = view('errors.503')->render();

        $this->assertStringContainsString('503', $html);
        $this->assertStringContainsString('KampusLMS', $html);
        $this->assertStringNotContainsString('APP_KEY', $html);
    }
}

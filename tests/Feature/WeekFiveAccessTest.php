<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeekFiveAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function courseFor(User $lecturer): Course
    {
        return Course::factory()->create([
            'lecturer_id' => $lecturer->id,
        ]);
    }

    private function assignmentFor(Course $course, User $creator): Assignment
    {
        return Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $creator->id,
        ]);
    }

    private function submissionFor(Assignment $assignment, User $student): Submission
    {
        return Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);
    }

    public function test_guest_gets_401_for_protected_course_routes(): void
    {
        $this->getJson('/courses')->assertUnauthorized();
    }

    public function test_student_cannot_open_course_management_form(): void
    {
        $student = $this->userWithRole('mahasiswa');
        $course = $this->courseFor($this->userWithRole('dosen'));

        $this->actingAs($student)
            ->getJson("/courses/{$course->id}/edit")
            ->assertForbidden();
    }

    public function test_lecturer_cannot_edit_another_lecturers_course(): void
    {
        $lecturerA = $this->userWithRole('dosen');
        $lecturerB = $this->userWithRole('dosen');
        $courseB = $this->courseFor($lecturerB);

        $this->actingAs($lecturerA)
            ->putJson("/courses/{$courseB->id}", [
                'code' => 'SI9999001',
                'name' => 'Course tidak boleh diubah',
                'description' => 'Percobaan IDOR',
                'sks' => 3,
                'lecturer_id' => $lecturerB->id,
                'status' => 'active',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('courses', [
            'id' => $courseB->id,
            'name' => $courseB->name,
            'lecturer_id' => $lecturerB->id,
        ]);
    }

    public function test_lecturer_cannot_manage_course_even_when_assigned_to_it(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $course = $this->courseFor($lecturer);

        $this->actingAs($lecturer)
            ->put("/courses/{$course->id}", [
                'code' => 'SI9999002',
                'name' => 'Course dosen sendiri',
                'description' => 'Perubahan yang diizinkan',
                'sks' => 3,
                'lecturer_id' => $lecturer->id,
                'status' => 'active',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => $course->name,
            'lecturer_id' => $lecturer->id,
        ]);
    }

    public function test_only_admin_can_create_a_course(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $otherLecturer = $this->userWithRole('dosen');

        $this->actingAs($lecturer)
            ->post('/courses', [
                'code' => 'SI9999003',
                'name' => 'Course baru dosen',
                'description' => 'Uji kepemilikan',
                'sks' => 3,
                'lecturer_id' => $otherLecturer->id,
                'status' => 'active',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('courses', ['code' => 'SI9999003']);

        $this->actingAs($this->userWithRole('admin'))
            ->post('/courses', [
                'code' => 'SI9999003',
                'name' => 'Course dibuat admin',
                'description' => 'Course dikelola admin',
                'sks' => 3,
                'lecturer_id' => $otherLecturer->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseHas('courses', [
            'code' => 'SI9999003',
            'lecturer_id' => $otherLecturer->id,
        ]);
    }

    public function test_student_can_view_own_submission_but_not_another_students_submission(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $studentA = $this->userWithRole('mahasiswa');
        $studentB = $this->userWithRole('mahasiswa');
        $course = $this->courseFor($lecturer);
        $assignment = $this->assignmentFor($course, $lecturer);
        $submissionA = $this->submissionFor($assignment, $studentA);
        $submissionB = $this->submissionFor($assignment, $studentB);

        $this->actingAs($studentA)
            ->get("/submissions/{$submissionA->id}")
            ->assertOk()
            ->assertSee($assignment->title);

        $this->actingAs($studentA)
            ->getJson("/submissions/{$submissionB->id}")
            ->assertForbidden();
    }

    public function test_course_lecturer_and_admin_can_view_submission(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $admin = $this->userWithRole('admin');
        $student = $this->userWithRole('mahasiswa');
        $course = $this->courseFor($lecturer);
        $assignment = $this->assignmentFor($course, $lecturer);
        $submission = $this->submissionFor($assignment, $student);

        $this->actingAs($lecturer)
            ->get("/submissions/{$submission->id}")
            ->assertOk();

        $this->actingAs($admin)
            ->get("/submissions/{$submission->id}")
            ->assertOk();
    }

    public function test_nested_assignment_binding_rejects_assignment_from_another_course(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $student = $this->userWithRole('mahasiswa');
        $unenrolledStudent = $this->userWithRole('mahasiswa');
        $courseA = $this->courseFor($lecturer);
        $courseB = $this->courseFor($lecturer);
        $courseB->students()->attach($student->id, ['enrolled_at' => now()]);
        $assignmentB = $this->assignmentFor($courseB, $lecturer);

        $this->actingAs($student)
            ->getJson("/courses/{$courseA->id}/assignments/{$assignmentB->id}")
            ->assertNotFound();

        $this->actingAs($unenrolledStudent)
            ->getJson("/courses/{$courseB->id}/assignments/{$assignmentB->id}")
            ->assertForbidden();

        $this->actingAs($student)
            ->getJson("/courses/{$courseB->id}/assignments/{$assignmentB->id}")
            ->assertOk()
            ->assertJsonPath('assignment.id', $assignmentB->id);
    }

    /** Dosen yang bukan pengampu tidak boleh mengubah atau menghapus tugas. */
    public function test_other_lecturer_cannot_update_or_delete_assignments_in_web(): void
    {
        $owner = $this->userWithRole('dosen');
        $otherLecturer = $this->userWithRole('dosen');
        $course = $this->courseFor($owner);
        $assignment = $this->assignmentFor($course, $owner);

        $this->actingAs($otherLecturer)
            ->putJson(route('assignments.update', $assignment), [])
            ->assertForbidden();

        $this->actingAs($otherLecturer)
            ->deleteJson(route('assignments.destroy', $assignment))
            ->assertForbidden();

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'title' => $assignment->title,
        ]);
    }

    /** URL nested harus cocok dengan mata kuliah pemilik materi. */
    public function test_nested_material_binding_rejects_material_from_another_course(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $student = $this->userWithRole('mahasiswa');
        $courseA = $this->courseFor($lecturer);
        $courseB = $this->courseFor($lecturer);
        $courseB->students()->attach($student->id, ['enrolled_at' => now()]);
        $material = Material::factory()->create([
            'course_id' => $courseB->id,
            'uploaded_by' => $lecturer->id,
        ]);

        $this->actingAs($student)
            ->getJson("/courses/{$courseA->id}/materials/{$material->id}")
            ->assertNotFound();

        $this->actingAs($student)
            ->getJson("/courses/{$courseB->id}/materials/{$material->id}")
            ->assertOk()
            ->assertJsonPath('material.id', $material->id);
    }

    public function test_only_admin_can_manage_users(): void
    {
        $student = $this->userWithRole('mahasiswa');

        $this->actingAs($student)
            ->getJson('/users')
            ->assertForbidden();

        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk();
    }

    /** Hanya admin yang dapat mengubah atau menghapus data mata kuliah. */
    public function test_non_admin_cannot_update_or_delete_courses_and_admin_can(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $student = $this->userWithRole('mahasiswa');
        $admin = $this->userWithRole('admin');
        $course = $this->courseFor($lecturer);

        foreach ([$lecturer, $student] as $actor) {
            $this->actingAs($actor)
                ->putJson(route('courses.update', $course), [])
                ->assertForbidden();

            $this->actingAs($actor)
                ->deleteJson(route('courses.destroy', $course))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('courses', ['id' => $course->id]);

        $this->actingAs($admin)
            ->put(route('courses.update', $course), [
                'code' => 'SI9999010',
                'name' => 'Mata Kuliah Diperbarui',
                'description' => 'Perubahan oleh admin.',
                'sks' => 3,
                'lecturer_id' => $lecturer->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Mata Kuliah Diperbarui',
        ]);

        $this->actingAs($admin)
            ->delete(route('courses.destroy', $course))
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    /** POST user dari dosen/mahasiswa ditolak sebelum data dibuat; admin diizinkan. */
    public function test_non_admin_cannot_create_users_and_admin_can(): void
    {
        foreach (['dosen', 'mahasiswa'] as $role) {
            $actor = $this->userWithRole($role);
            $email = "blocked-{$role}@kampuslms.test";
            $payload = [
                'name' => 'Pengguna Tidak Berwenang',
                'email' => $email,
                'password' => 'password123',
                'role' => 'mahasiswa',
            ];

            $this->actingAs($actor)
                ->postJson(route('admin.users.store'), $payload)
                ->assertForbidden();

            $this->actingAs($actor)
                ->postJson(route('users.store'), $payload)
                ->assertForbidden();

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        $admin = $this->userWithRole('admin');
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Pengguna Baru',
                'email' => 'admin-created@kampuslms.test',
                'password' => 'password123',
                'role' => 'mahasiswa',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'admin-created@kampuslms.test',
            'role' => 'mahasiswa',
        ]);
    }

    public function test_only_admin_or_assigned_lecturer_can_enroll_a_student(): void
    {
        $admin = $this->userWithRole('admin');
        $lecturer = $this->userWithRole('dosen');
        $otherLecturer = $this->userWithRole('dosen');
        $student = $this->userWithRole('mahasiswa');
        $course = $this->courseFor($lecturer);

        $this->actingAs($student)
            ->postJson("/dosen/courses/{$course->id}/enrollments", ['student_id' => $student->id])
            ->assertForbidden();

        $this->actingAs($otherLecturer)
            ->postJson("/dosen/courses/{$course->id}/enrollments", ['student_id' => $student->id])
            ->assertForbidden();

        $this->actingAs($lecturer)
            ->postJson("/dosen/courses/{$course->id}/enrollments", ['student_id' => $student->id])
            ->assertCreated()
            ->assertJsonPath('student_id', $student->id);

        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/admin/courses/{$course->id}/enrollments/{$student->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
        ]);
    }

    public function test_student_cannot_open_a_draft_assignment_by_direct_or_nested_url(): void
    {
        $lecturer = $this->userWithRole('dosen');
        $student = $this->userWithRole('mahasiswa');
        $course = $this->courseFor($lecturer);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        $draft = $this->assignmentFor($course, $lecturer);
        $draft->update(['status' => 'draft']);

        $this->actingAs($student)
            ->getJson("/assignments/{$draft->id}")
            ->assertNotFound();

        $this->actingAs($student)
            ->getJson("/courses/{$course->id}/assignments/{$draft->id}")
            ->assertNotFound();
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $this->assertFalse((new User)->isFillable('role'));
    }
}

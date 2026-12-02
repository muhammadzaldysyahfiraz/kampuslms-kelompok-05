<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LearningResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_course_lecturer_can_create_and_delete_learning_resource(): void
    {
        $lecturer = User::factory()->create(['role' => 'dosen']);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'status' => 'active']);

        $this->actingAs($lecturer)
            ->post(route('courses.resources.store', $course), [
                'title' => 'Dokumentasi Laravel 12 Eloquent',
                'url' => 'https://laravel.com/docs/12.x/eloquent',
                'category' => 'dokumentasi',
                'description' => 'Referensi resmi relasi dan eager loading.',
            ])
            ->assertRedirect(route('courses.show', $course));

        $resource = LearningResource::where('course_id', $course->id)->firstOrFail();
        $this->assertSame('Dokumentasi Laravel 12 Eloquent', $resource->title);
        $this->assertSame($lecturer->id, $resource->created_by);

        $this->actingAs($lecturer)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Dokumentasi Laravel 12 Eloquent')
            ->assertSee('0 mahasiswa sudah membaca');

        $this->actingAs($lecturer)
            ->delete(route('resources.destroy', $resource))
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseMissing('learning_resources', ['id' => $resource->id]);
    }

    public function test_enrolled_student_can_toggle_read_marker_on_learning_resource(): void
    {
        $lecturer = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'status' => 'active']);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $resource = LearningResource::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
            'title' => 'Artikel Optimisasi Query SQL',
        ]);

        // Tandai sudah dibaca
        $this->actingAs($student)
            ->post(route('resources.toggle-read', $resource))
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('learning_resource_reads', [
            'learning_resource_id' => $resource->id,
            'user_id' => $student->id,
        ]);

        $this->actingAs($student)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('1/1 Dibaca')
            ->assertSee('Sudah Dibaca');

        // Batalkan penanda sudah dibaca
        $this->actingAs($student)
            ->post(route('resources.toggle-read', $resource))
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseMissing('learning_resource_reads', [
            'learning_resource_id' => $resource->id,
            'user_id' => $student->id,
        ]);
    }

    public function test_other_lecturer_and_unregistered_student_are_forbidden_from_managing_or_toggling(): void
    {
        $lecturerA = User::factory()->create(['role' => 'dosen']);
        $lecturerB = User::factory()->create(['role' => 'dosen']);
        $outsiderStudent = User::factory()->create(['role' => 'mahasiswa']);

        $course = Course::factory()->create(['lecturer_id' => $lecturerA->id, 'status' => 'active']);
        $resource = LearningResource::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturerA->id,
        ]);

        // Dosen lain tidak boleh menambah atau menghapus
        $this->actingAs($lecturerB)
            ->post(route('courses.resources.store', $course), [
                'title' => 'Disusupkan',
                'url' => 'https://example.com',
                'category' => 'artikel',
            ])
            ->assertForbidden();

        $this->actingAs($lecturerB)
            ->delete(route('resources.destroy', $resource))
            ->assertForbidden();

        // Mahasiswa tidak terdaftar tidak boleh menandai sudah dibaca (anti-IDOR)
        $this->actingAs($outsiderStudent)
            ->post(route('resources.toggle-read', $resource))
            ->assertForbidden();

        // Mahasiswa tidak boleh membuat atau menghapus sumber belajar
        $this->actingAs($outsiderStudent)
            ->post(route('courses.resources.store', $course), [
                'title' => 'Tidak Boleh',
                'url' => 'https://example.com',
                'category' => 'artikel',
            ])
            ->assertForbidden();
    }

    public function test_invalid_url_scheme_is_rejected_by_validation(): void
    {
        $lecturer = User::factory()->create(['role' => 'dosen']);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id, 'status' => 'active']);

        $this->actingAs($lecturer)
            ->post(route('courses.resources.store', $course), [
                'title' => 'URL XSS Berbahaya',
                'url' => 'javascript:alert(1)',
                'category' => 'artikel',
            ])
            ->assertSessionHasErrors('url');

        $this->assertDatabaseMissing('learning_resources', ['title' => 'URL XSS Berbahaya']);
    }
}

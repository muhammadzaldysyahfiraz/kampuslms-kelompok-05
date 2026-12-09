<?php

namespace Tests\Unit;

use App\Models\Grade;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class ModelSecurityContractTest extends TestCase
{
    public function test_user_role_is_excluded_from_mass_assignment(): void
    {
        $user = new User;

        $this->assertNotContains('role', $user->getFillable());
        $this->assertContains('password', $user->getHidden());
    }

    public function test_private_file_paths_are_hidden_and_not_mass_assignable(): void
    {
        $material = new Material;
        $submission = new Submission;

        $this->assertContains('file_path', $material->getHidden());
        $this->assertNotContains('file_path', $material->getFillable());
        $this->assertNotContains('course_id', $material->getFillable());
        $this->assertNotContains('uploaded_by', $material->getFillable());

        $this->assertContains('file_path', $submission->getHidden());
        $this->assertNotContains('file_path', $submission->getFillable());
        $this->assertNotContains('assignment_id', $submission->getFillable());
        $this->assertNotContains('user_id', $submission->getFillable());
    }

    public function test_grade_foreign_keys_are_excluded_from_mass_assignment(): void
    {
        $grade = new Grade;

        $this->assertNotContains('submission_id', $grade->getFillable());
        $this->assertNotContains('graded_by', $grade->getFillable());
        $this->assertNotContains('graded_at', $grade->getFillable());
        $this->assertContains('score', $grade->getFillable());
        $this->assertContains('feedback', $grade->getFillable());
    }
}

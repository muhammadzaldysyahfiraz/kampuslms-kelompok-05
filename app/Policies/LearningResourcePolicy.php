<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\LearningResource;
use App\Models\User;

class LearningResourcePolicy
{
    public function create(User $user, Course $course): bool
    {
        return $user->role === 'admin' || ($user->role === 'dosen' && $course->isTaughtBy($user));
    }

    public function delete(User $user, LearningResource $learningResource): bool
    {
        return $user->role === 'admin' || ($user->role === 'dosen' && $learningResource->course->isTaughtBy($user));
    }

    public function toggleRead(User $user, LearningResource $learningResource): bool
    {
        return $user->role === 'mahasiswa' && $learningResource->course->hasStudent($user);
    }
}

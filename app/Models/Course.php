<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'sks',
        'lecturer_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Kumpulkan jalur berkas sebelum cascadeOnDelete, lalu hapus fisik setelah transaksi DB commit.
        static::deleting(function (Course $course) {
            $paths = $course->materials()->whereNotNull('file_path')->pluck('file_path')->all();

            $submissionPaths = Submission::query()
                ->whereHas('assignment', fn ($q) => $q->where('course_id', $course->id))
                ->whereNotNull('file_path')
                ->pluck('file_path')
                ->all();

            $allPaths = array_values(array_unique(array_merge($paths, $submissionPaths)));

            if (! empty($allPaths)) {
                DB::afterCommit(function () use ($allPaths) {
                    Storage::disk('local')->delete($allPaths);
                });
            }
        });
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('enrolled_at')
            ->withTimestamps();
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function learningResources(): HasMany
    {
        return $this->hasMany(LearningResource::class);
    }

    // Mengecek apakah user adalah dosen pengampu mata kuliah
    public function isTaughtBy(User $user): bool
    {
        return $this->lecturer_id === $user->id;
    }

    // Mengecek apakah user terdaftar sebagai mahasiswa mata kuliah
    public function hasStudent(User $user): bool
    {
        return $this->students()->whereKey($user->id)->exists();
    }
}

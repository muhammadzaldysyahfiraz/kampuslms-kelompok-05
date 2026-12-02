<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        // Hapus berkas fisik materi dan submission sebelum cascadeOnDelete di level database menghapus baris anak (Minggu 9).
        static::deleting(function (Course $course) {
            foreach ($course->materials()->get() as $material) {
                if ($material->file_path) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($material->file_path);
                }
            }

            foreach ($course->assignments()->with('submissions')->get() as $assignment) {
                foreach ($assignment->submissions as $submission) {
                    if ($submission->file_path) {
                        \Illuminate\Support\Facades\Storage::disk('local')->delete($submission->file_path);
                    }
                }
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

<?php

namespace App\Http\Requests;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $courseId = $this->input('course_id');

        if (! is_scalar($courseId) || $courseId === '') {
            return true;
        }

        $course = Course::find($courseId);

        if (! $course) {
            return true;
        }

        return $this->user()?->can('create', [Assignment::class, $course]) ?? false;
    }

    protected function failedAuthorization(): void
    {
        abort(403, 'Anda tidak memiliki akses ke sumber daya ini.');
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['required', 'string'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'between:1,100'],
            'allow_late' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:draft,published'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Mata kuliah wajib dipilih.',
            'course_id.integer' => 'ID mata kuliah tidak valid.',
            'course_id.exists' => 'Mata kuliah tidak ditemukan.',
            'title.required' => 'Judul tugas wajib diisi.',
            'instructions.required' => 'Instruksi tugas wajib diisi.',
            'due_at.required' => 'Tenggat waktu wajib diisi.',
            'due_at.date' => 'Tenggat harus berupa tanggal yang valid.',
            'max_score.required' => 'Nilai maksimum wajib diisi.',
            'max_score.between' => 'Nilai maksimum harus antara 1 sampai 100.',
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\LearningResource;
use App\Models\LearningResourceRead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LearningResourceController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('create', [LearningResource::class, $course]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'category' => ['required', Rule::in(array_keys(LearningResource::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Judul sumber belajar wajib diisi.',
            'url.required' => 'Tautan URL sumber belajar wajib diisi.',
            'url.url' => 'Tautan harus berupa URL http:// atau https:// yang valid.',
            'category.in' => 'Kategori sumber belajar tidak valid.',
        ]);

        $resource = new LearningResource($validated);
        $resource->course_id = $course->id;
        $resource->created_by = $request->user()->id;
        $resource->save();

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Sumber belajar tambahan berhasil ditambahkan.');
    }

    public function destroy(LearningResource $learningResource): RedirectResponse
    {
        $learningResource->loadMissing('course');
        Gate::authorize('delete', $learningResource);

        $course = $learningResource->course;
        $learningResource->delete();

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Sumber belajar tambahan berhasil dihapus.');
    }

    public function toggleRead(Request $request, LearningResource $learningResource): RedirectResponse
    {
        $learningResource->loadMissing('course');
        Gate::authorize('toggleRead', $learningResource);

        $user = $request->user();

        $message = DB::transaction(function () use ($learningResource, $user) {
            $existing = LearningResourceRead::where('learning_resource_id', $learningResource->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->delete();

                return 'Penanda "sudah dibaca" dibatalkan.';
            }

            $read = new LearningResourceRead(['read_at' => now()]);
            $read->learning_resource_id = $learningResource->id;
            $read->user_id = $user->id;
            $read->save();

            return 'Sumber belajar ditandai sudah dibaca.';
        });

        return redirect()
            ->route('courses.show', $learningResource->course)
            ->with('success', $message);
    }
}

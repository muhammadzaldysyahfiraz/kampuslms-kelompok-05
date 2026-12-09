<?php

namespace App\Http\Controllers\Api;

use App\Events\GradeReleased;
use App\Http\Controllers\Controller;
use App\Http\Requests\GradeSubmissionRequest;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\GradeResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\Grade;
use App\Models\Submission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubmissionController extends Controller
{
    public function index(Request $request, Assignment $assignment)
    {
        Gate::authorize('viewSubmissions', $assignment);

        $submissions = $assignment->submissions()
            ->with(['student', 'grade'])
            ->latest('id')
            ->paginate(15);

        return SubmissionResource::collection($submissions);
    }

    public function store(StoreSubmissionRequest $request, Assignment $assignment)
    {
        $user = $request->user();

        if ($assignment->submissions()->where('user_id', $user->id)->exists()) {
            abort(409, 'Anda sudah mengumpulkan tugas ini.');
        }

        $isLate = now()->greaterThan($assignment->due_at);

        if ($isLate && ! $assignment->allow_late) {
            throw ValidationException::withMessages([
                'file' => ['Tenggat pengumpulan sudah lewat dan tugas ini tidak menerima keterlambatan.'],
            ]);
        }

        $file = $request->file('file');
        $path = $file->store("submissions/{$assignment->id}", 'local');
        abort_if($path === false, 500, 'Berkas gagal disimpan ke penyimpanan privat server.');

        $safeName = $this->sanitizeFilename($file->getClientOriginalName(), 'submission.pdf');

        try {
            $submission = DB::transaction(function () use ($assignment, $user, $path, $safeName, $file, $request, $isLate) {
                $submission = new Submission(['note' => $request->validated('note')]);

                $submission->assignment_id = $assignment->id;
                $submission->user_id = $user->id;
                $submission->file_path = $path;
                $submission->original_name = $safeName;
                $submission->file_size = $file->getSize();
                $submission->submitted_at = now();
                $submission->is_late = $isLate;
                $submission->save();

                return $submission;
            });
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($path);
            abort(409, 'Anda sudah mengumpulkan tugas ini.');
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return (new SubmissionResource($submission->load('student')))
            ->response()
            ->setStatusCode(201);
    }

    public function grade(GradeSubmissionRequest $request, Submission $submission)
    {
        // Kepemilikan sudah dicek di GradeSubmissionRequest::authorize().
        $wasCreated = false;
        $shouldNotify = false;

        $grade = DB::transaction(function () use ($request, $submission, &$wasCreated, &$shouldNotify) {
            $grade = Grade::where('submission_id', $submission->id)->lockForUpdate()->first();
            $isNew = $grade === null;
            $grade ??= new Grade;

            // Hanya score dan feedback yang fillable.
            $grade->fill($request->safe()->only(['score', 'feedback']));

            // Tiga kolom ini tidak fillable, diisi dari sumber tepercaya.
            $grade->submission_id = $submission->id;
            $grade->graded_by = $request->user()->id;
            $grade->graded_at = now();
            $grade->save();

            $wasCreated = $grade->wasRecentlyCreated;
            $shouldNotify = $isNew || $grade->wasChanged(['score', 'feedback']);

            return $grade;
        });

        if ($shouldNotify) {
            GradeReleased::dispatch($grade);
        }

        // 201 saat nilai baru dibuat, 200 saat diperbarui.
        return (new GradeResource($grade->load('grader')))
            ->response()
            ->setStatusCode($wasCreated ? 201 : 200);
    }

    private function sanitizeFilename(string $rawName, string $fallback): string
    {
        $clean = basename(str_replace(['\\', '/'], '/', $rawName));
        $clean = Str::ascii($clean);
        $clean = preg_replace('/[^\w.\- ]+/', '_', $clean) ?? '';
        $clean = trim($clean, " .\t\n\r\0\x0B");

        if ($clean === '' || $clean === '.' || $clean === '..') {
            return $fallback;
        }

        return Str::limit($clean, 255, '');
    }
}

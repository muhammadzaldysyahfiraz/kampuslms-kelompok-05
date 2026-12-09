<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $currentUser = $request->user();
        $activeRole = $currentUser->role;

        $accessibleCourses = match ($activeRole) {
            'admin' => Course::query(),
            'dosen' => $currentUser->taughtCourses(),
            'mahasiswa' => $currentUser->courses(),
            default => Course::query()->whereRaw('1 = 0'),
        };

        $courseIds = (clone $accessibleCourses)->pluck('courses.id')->all();

        $courses = (clone $accessibleCourses)
            ->with(['lecturer', 'materials', 'assignments'])
            ->where('status', 'active')
            ->latest('courses.id')
            ->take(3)
            ->get();

        if ($courses->isEmpty()) {
            $courses = (clone $accessibleCourses)
                ->with(['lecturer', 'materials', 'assignments'])
                ->latest('courses.id')
                ->take(3)
                ->get();
        }

        $allCourses = (clone $accessibleCourses)
            ->with('lecturer')
            ->withCount(['students', 'materials', 'assignments'])
            ->orderBy('code')
            ->get();

        $totalCourses = $allCourses->count();
        $activeCoursesCount = $allCourses->where('status', 'active')->count();
        $draftCoursesCount = $allCourses->where('status', 'draft')->count();
        $archivedCoursesCount = $allCourses->where('status', 'archived')->count();
        $totalLecturers = $allCourses->pluck('lecturer_id')->filter()->unique()->count();

        $totalStudents = empty($courseIds)
            ? 0
            : DB::table('course_user')->whereIn('course_id', $courseIds)->distinct()->count('user_id');
        $totalAssignments = empty($courseIds)
            ? 0
            : Assignment::whereIn('course_id', $courseIds)->count();
        $totalMaterials = empty($courseIds)
            ? 0
            : Material::whereIn('course_id', $courseIds)->count();
        $totalSubmissions = empty($courseIds)
            ? 0
            : Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))->count();

        // Nilai default lintas peran agar kontrak variabel view tetap konsisten tanpa query tak perlu
        $studentActiveSks = 0;
        $studentUnsubmittedCount = 0;
        $studentGradedCount = 0;
        $studentAverageScore = null;
        $studentTasks = collect();

        $ungradedSubmissionsCount = 0;
        $gradedSubmissionsCount = 0;
        $publishedAssignmentsCount = 0;
        $draftAssignmentsCount = 0;
        $lecturerAssignmentsProgress = collect();
        $pendingSubmissions = collect();
        $lecturerCourses = collect();

        $totalUsersCount = 0;
        $totalMahasiswaUsersCount = 0;
        $totalDosenUsersCount = 0;
        $totalEnrollmentsCount = 0;
        $systemAssignments = collect();
        $recentUsers = collect();
        $topStudents = collect();

        if ($activeRole === 'mahasiswa') {
            $studentActiveSks = $allCourses->where('status', 'active')->sum('sks');

            if (! empty($courseIds)) {
                $studentTasks = Assignment::with(['course', 'submissions' => function ($q) use ($currentUser) {
                    $q->where('user_id', $currentUser->id)->with('grade');
                }])
                    ->whereIn('course_id', $courseIds)
                    ->where('status', 'published')
                    ->orderBy('due_at', 'asc')
                    ->limit(30)
                    ->get()
                    ->sortBy(fn ($hw) => [
                        $hw->submissions->isNotEmpty() ? 1 : 0,
                        $hw->due_at ? $hw->due_at->timestamp : PHP_INT_MAX,
                    ])
                    ->values()
                    ->take(6);

                $studentUnsubmittedCount = Assignment::whereIn('course_id', $courseIds)
                    ->where('status', 'published')
                    ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $currentUser->id))
                    ->count();

                $gradeStats = Grade::query()
                    ->whereHas('submission', fn ($q) => $q
                        ->where('user_id', $currentUser->id)
                        ->whereHas('assignment', fn ($aq) => $aq->whereIn('course_id', $courseIds))
                    )
                    ->selectRaw('COUNT(*) as graded_count, AVG(score) as avg_score')
                    ->first();

                $studentGradedCount = (int) ($gradeStats?->graded_count ?? 0);
                $studentAverageScore = $studentGradedCount > 0 ? round((float) $gradeStats->avg_score, 1) : null;
            }
        } elseif ($activeRole === 'dosen') {
            $lecturerCourses = $currentUser->taughtCourses()
                ->withCount(['materials', 'assignments', 'students'])
                ->get();

            if (! empty($courseIds)) {
                $pendingQuery = Submission::with(['assignment.course', 'student', 'grade'])
                    ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds));

                $pendingSubmissions = (clone $pendingQuery)->whereDoesntHave('grade')->latest()->take(4)->get();
                if ($pendingSubmissions->isEmpty()) {
                    $pendingSubmissions = $pendingQuery->latest()->take(4)->get();
                }

                $ungradedSubmissionsCount = Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
                    ->whereDoesntHave('grade')
                    ->count();
                $gradedSubmissionsCount = Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
                    ->whereHas('grade')
                    ->count();
                $publishedAssignmentsCount = Assignment::whereIn('course_id', $courseIds)
                    ->where('status', 'published')
                    ->count();
                $draftAssignmentsCount = Assignment::whereIn('course_id', $courseIds)
                    ->where('status', 'draft')
                    ->count();
                $lecturerAssignmentsProgress = Assignment::with(['course' => fn ($q) => $q->withCount('students')])
                    ->withCount('submissions')
                    ->whereIn('course_id', $courseIds)
                    ->orderBy('due_at', 'asc')
                    ->take(4)
                    ->get();
            }
        } elseif ($activeRole === 'admin') {
            $globalCounts = Cache::remember('dashboard.global_counts', now()->addMinutes(10), function () {
                return [
                    'users' => User::count(),
                    'mahasiswa' => User::where('role', 'mahasiswa')->count(),
                    'dosen' => User::where('role', 'dosen')->count(),
                    'enrollments' => DB::table('course_user')->count(),
                ];
            });

            $totalUsersCount = $globalCounts['users'];
            $totalMahasiswaUsersCount = $globalCounts['mahasiswa'];
            $totalDosenUsersCount = $globalCounts['dosen'];
            $totalEnrollmentsCount = $globalCounts['enrollments'];

            $systemAssignments = Assignment::with('course')
                ->withCount('submissions')
                ->latest()
                ->take(4)
                ->get();

            $recentUsers = User::latest()->take(5)->get();

            $topStudents = User::where('role', 'mahasiswa')
                ->withCount('submissions')
                ->orderByDesc('submissions_count')
                ->orderBy('name')
                ->take(4)
                ->get();
        }

        // Panel Kanan: Jadwal & Tenggat Waktu Terdekat
        $urgentAssignment = null;
        $upcomingSchedule = collect();

        if (! empty($courseIds)) {
            $urgentAssignment = Assignment::with('course')
                ->whereIn('course_id', $courseIds)
                ->where('status', 'published')
                ->where('due_at', '>=', now())
                ->orderBy('due_at', 'asc')
                ->first();

            if (! $urgentAssignment) {
                $urgentAssignment = Assignment::with('course')
                    ->whereIn('course_id', $courseIds)
                    ->when($activeRole === 'mahasiswa', fn ($q) => $q->where('status', 'published'))
                    ->orderBy('due_at', 'asc')
                    ->first();
            }

            $upcomingSchedule = Assignment::with('course')
                ->whereIn('course_id', $courseIds)
                ->where('status', 'published')
                ->when($urgentAssignment, fn ($q) => $q->where('id', '!=', $urgentAssignment->id))
                ->where('due_at', '>=', now())
                ->orderBy('due_at', 'asc')
                ->take(3)
                ->get();

            if ($upcomingSchedule->isEmpty()) {
                $upcomingSchedule = Assignment::with('course')
                    ->whereIn('course_id', $courseIds)
                    ->when($activeRole === 'mahasiswa', fn ($q) => $q->where('status', 'published'))
                    ->when($urgentAssignment, fn ($q) => $q->where('id', '!=', $urgentAssignment->id))
                    ->orderBy('due_at', 'asc')
                    ->take(3)
                    ->get();
            }
        }

        $homeworks = $studentTasks;

        return view('dashboard', compact(
            'courses',
            'allCourses',
            'totalCourses',
            'activeCoursesCount',
            'draftCoursesCount',
            'archivedCoursesCount',
            'totalEnrollmentsCount',
            'totalLecturers',
            'totalStudents',
            'totalAssignments',
            'totalMaterials',
            'totalSubmissions',
            'studentActiveSks',
            'studentUnsubmittedCount',
            'studentGradedCount',
            'studentAverageScore',
            'ungradedSubmissionsCount',
            'gradedSubmissionsCount',
            'publishedAssignmentsCount',
            'draftAssignmentsCount',
            'lecturerAssignmentsProgress',
            'totalUsersCount',
            'totalMahasiswaUsersCount',
            'totalDosenUsersCount',
            'topStudents',
            'homeworks',
            'studentTasks',
            'pendingSubmissions',
            'systemAssignments',
            'upcomingSchedule',
            'urgentAssignment',
            'currentUser',
            'lecturerCourses',
            'recentUsers',
            'activeRole'
        ));
    }
}

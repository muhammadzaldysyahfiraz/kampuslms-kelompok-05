<?php 

use Illuminate\Support\Facades\Route; // Mengimpor facade Route Laravel.
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController; // Mengimpor CourseController.
use App\Http\Controllers\UserController; // Mengimpor UserController.
use App\Http\Controllers\SubmissionController; // Mengimpor SubmissionController untuk route submission.
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LearningResourceController;
use App\Http\Controllers\NotificationController;

Route::get('/', function () { // Membuat route halaman utama.
    return auth()->check() // Memeriksa apakah user sudah login.
        ? redirect()->route('dashboard') // Jika sudah login, arahkan ke dashboard.
        : redirect()->route('login'); // Jika belum login, arahkan ke halaman login.
})->name('home'); // Memberikan nama home pada route utama.

Route::get('/tentang', function () { // Membuat route halaman tentang.
    return view('tentang'); // Mengembalikan view tentang.
})->name('tentang'); // Memberikan nama tentang pada route.

// Autentikasi Pengguna Sesi Web (Pekan 07)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Rute pembantu demonstrasi & uji keamanan (Live Pentest) — HANYA untuk
// lingkungan lokal dan testing. Di produksi, definisi rute ini tidak
// dieksekusi sama sekali (pertahanan lapis pertama: rute tidak terdaftar),
// dan bila karena route cache basi masih terdaftar, closure menolak dengan
// 404 (pertahanan lapis kedua). Ini menutup celah eskalasi hak akses:
// sebelumnya siapa pun di internet bisa membuka /switch-role/admin dan
// langsung login sebagai admin tanpa kredensial.
if (app()->environment(['local', 'testing'])) {
    Route::get('/switch-role/{role}', function (string $role) {
        // Pertahanan runtime: jika environment berubah setelah rute ter-cache
        // (mis. container produksi memuat route:cache dari build lokal),
        // tetap tolak akses.
        abort_unless(app()->environment(['local', 'testing']), 404);

        $email = match ($role) {
            'admin' => 'admin@kampuslms.test',
            'dosen' => 'dosen@kampuslms.test',
            'mahasiswa' => 'mahasiswa@kampuslms.test',
            default => abort(404),
        };
        $user = \App\Models\User::where('email', $email)->firstOrFail();
        auth()->login($user);
        request()->session()->regenerate();
        return redirect()->route('dashboard');
    })->name('switch-role');
}

Route::get('/dashboard', function () { // Membuat route dashboard.
    $currentUser = request()->user();
    $activeRole = $currentUser?->role ?? 'mahasiswa';
    $accessibleCourses = match ($activeRole) {
        'admin' => \App\Models\Course::query(),
        'dosen' => $currentUser ? $currentUser->taughtCourses() : \App\Models\Course::query(),
        'mahasiswa' => $currentUser ? $currentUser->courses() : \App\Models\Course::query(),
        default => \App\Models\Course::query(),
    };
    $courseIds = (clone $accessibleCourses)->select('courses.id');

    $courses = (clone $accessibleCourses)->with(['lecturer', 'materials', 'assignments']) // Mengambil course beserta relasi dashboard.
        ->where('status', 'active') // Membatasi course aktif.
        ->latest('courses.id') // Mengurutkan course terbaru lebih dulu.
        ->take(3) // Membatasi tiga course.
        ->get(); // Menjalankan query.

    if ($courses->isEmpty()) {
        $courses = (clone $accessibleCourses)->with(['lecturer', 'materials', 'assignments'])->latest('courses.id')->take(3)->get();
    }

    $allCourses = (clone $accessibleCourses)->with('lecturer')->withCount(['students', 'materials', 'assignments'])->orderBy('code')->get();
    $totalCourses = (clone $accessibleCourses)->count();
    $totalLecturers = (clone $accessibleCourses)->distinct()->count('lecturer_id');
    // Hitung mahasiswa unik langsung di database, tanpa memuat seluruh modelnya.
    $totalStudents = \Illuminate\Support\Facades\DB::table('course_user')
        ->whereIn('course_id', $courseIds)
        ->distinct()
        ->count('user_id');
    $totalAssignments = \App\Models\Assignment::whereIn('course_id', $courseIds)->count();
    $totalMaterials = \App\Models\Material::whereIn('course_id', $courseIds)->count();
    $totalSubmissions = \App\Models\Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))->count();

    // Peringkat dihitung dari jumlah pengumpulan tugas nyata (bukan skor dekoratif).
    $topStudents = \App\Models\User::where('role', 'mahasiswa') // Mengambil mahasiswa.
        ->withCount('submissions') // Menghitung submission mahasiswa.
        ->orderByDesc('submissions_count') // Mengurutkan dari pengumpulan terbanyak.
        ->orderBy('name') // Menstabilkan urutan saat jumlah sama.
        ->take(4) // Membatasi empat mahasiswa.
        ->get(); // Menjalankan query.

    if (auth()->check()) { // Memeriksa jika user sudah login.
        $currentUser = auth()->user(); // Mengambil user yang sedang terautentikasi.
        $activeRole = $currentUser->role; // Menyesuaikan role aktif dengan user yang login.
    } elseif ($activeRole === 'dosen') { // Memeriksa role dosen.
        $currentUser = \App\Models\User::where('role', 'dosen')->first(); // Mengambil user dosen pertama.
    } elseif ($activeRole === 'admin') { // Memeriksa role admin.
        $currentUser = \App\Models\User::where('role', 'admin')->first(); // Mengambil user admin pertama.
    } else { // Menangani mahasiswa atau role lain.
        $currentUser = \App\Models\User::where('role', 'mahasiswa')->first(); // Mengambil mahasiswa pertama.
    } // Mengakhiri percabangan role.

    $currentUser = $currentUser ?? (object)[ // Menyediakan fallback user jika data tidak ditemukan.
        'name' => 'Muhammad Rifa Al Rizqul Aulia', // Nama fallback.
        'email' => '10241050@student.itk.ac.id', // Email fallback.
        'role' => $activeRole, // Menentukan role fallback.
        'nim_nip' => '10241050' // NIM/NIP fallback.
    ]; // Menutup data fallback.

    // Opsi B: Data Penugasan Adaptif Sesuai Peran Pengguna (Mencegah Repetisi)
    // 1. Mahasiswa: Status pengerjaan & pengumpulan tugas mandiri (hanya tugas terbit)
    $studentTasks = \App\Models\Assignment::with(['course', 'submissions' => function ($q) use ($currentUser) {
        if (isset($currentUser->id)) {
            $q->where('user_id', $currentUser->id)->with('grade');
        }
    }])
        ->whereIn('course_id', $courseIds)
        ->where('status', 'published')
        ->orderBy('due_at', 'asc')
        ->get()
        ->sortBy(fn ($hw) => [
            $hw->submissions->isNotEmpty() ? 1 : 0,
            $hw->due_at ? \Carbon\Carbon::parse($hw->due_at)->timestamp : PHP_INT_MAX,
        ])
        ->values()
        ->take(6);

    // 2. Dosen: Antrean tugas mahasiswa hanya dari mata kuliah yang diampu dosen tersebut
    $lecturerCourseIds = \App\Models\Course::where('lecturer_id', $currentUser->id ?? 0)->pluck('id');
    if ($lecturerCourseIds->isEmpty()) {
        $pendingSubmissions = collect();
    } else {
        $pendingSubmissionsQuery = \App\Models\Submission::with(['assignment.course', 'student', 'grade'])
            ->whereHas('assignment', function ($q) use ($lecturerCourseIds) {
                $q->whereIn('course_id', $lecturerCourseIds);
            });
        $pendingSubmissions = (clone $pendingSubmissionsQuery)->whereDoesntHave('grade')->latest()->take(4)->get();
        if ($pendingSubmissions->isEmpty()) {
            $pendingSubmissions = $pendingSubmissionsQuery->latest()->take(4)->get();
        }
    }

    // 3. Admin: Log sistem pengumpulan penugasan lintas kelas
    $systemAssignments = \App\Models\Assignment::with('course')
        ->withCount('submissions')
        ->latest()
        ->take(4)
        ->get();

    $homeworks = $studentTasks; // Menjaga kompatibilitas variabel homeworks.

    // Metrik Actionable per Peran (Anti-Vanity Metrics)
    $activeCoursesCount = (clone $accessibleCourses)->where('status', 'active')->count();
    $studentActiveSks = $allCourses->where('status', 'active')->sum('sks');
    $studentUnsubmittedCount = \App\Models\Assignment::whereIn('course_id', $courseIds)
        ->where('status', 'published')
        ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $currentUser->id ?? 0))
        ->count();
    $studentGrades = \App\Models\Grade::whereHas('submission', fn ($q) => $q
        ->where('user_id', $currentUser->id ?? 0)
        ->whereHas('assignment', fn ($aq) => $aq->whereIn('course_id', $courseIds))
    )->get();
    $studentGradedCount = $studentGrades->count();
    $studentAverageScore = $studentGradedCount > 0 ? round($studentGrades->avg('score'), 1) : null;

    $ungradedSubmissionsCount = \App\Models\Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
        ->whereDoesntHave('grade')
        ->count();
    $gradedSubmissionsCount = \App\Models\Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
        ->whereHas('grade')
        ->count();
    $publishedAssignmentsCount = \App\Models\Assignment::whereIn('course_id', $courseIds)
        ->where('status', 'published')
        ->count();
    $draftAssignmentsCount = \App\Models\Assignment::whereIn('course_id', $courseIds)
        ->where('status', 'draft')
        ->count();
    $lecturerAssignmentsProgress = \App\Models\Assignment::with(['course' => fn ($q) => $q->withCount('students')])
        ->withCount('submissions')
        ->whereIn('course_id', $courseIds)
        ->orderBy('due_at', 'asc')
        ->take(4)
        ->get();

    // Statistik global: sama untuk semua pengguna, jarang berubah, dan aman basi
    // beberapa menit. Dibersihkan otomatis lewat event model (lihat User::booted).
    $globalCounts = \Illuminate\Support\Facades\Cache::remember('dashboard.global_counts', now()->addMinutes(10), function () {
        return [
            'users' => \App\Models\User::count(),
            'mahasiswa' => \App\Models\User::where('role', 'mahasiswa')->count(),
            'dosen' => \App\Models\User::where('role', 'dosen')->count(),
            'enrollments' => \Illuminate\Support\Facades\DB::table('course_user')->count(),
        ];
    });
    $totalUsersCount = $globalCounts['users'];
    $totalMahasiswaUsersCount = $globalCounts['mahasiswa'];
    $totalDosenUsersCount = $globalCounts['dosen'];
    $draftCoursesCount = (clone $accessibleCourses)->where('status', 'draft')->count();
    $archivedCoursesCount = (clone $accessibleCourses)->where('status', 'archived')->count();
    $totalEnrollmentsCount = $globalCounts['enrollments'];

    // Panel Kanan: Murni Jadwal & Tenggat Waktu Terdekat (Tanpa Duplikasi dengan Urgent Assignment)
    $urgentAssignment = \App\Models\Assignment::with('course')
        ->whereIn('course_id', $courseIds)
        ->where('status', 'published')
        ->where('due_at', '>=', now())
        ->orderBy('due_at', 'asc')
        ->first();

    if (! $urgentAssignment) {
        $urgentAssignment = \App\Models\Assignment::with('course')
            ->whereIn('course_id', $courseIds)
            ->when($activeRole === 'mahasiswa', fn ($q) => $q->where('status', 'published'))
            ->orderBy('due_at', 'asc')
            ->first();
    }

    $upcomingSchedule = \App\Models\Assignment::with('course')
        ->whereIn('course_id', $courseIds)
        ->where('status', 'published')
        ->when($urgentAssignment, fn ($q) => $q->where('id', '!=', $urgentAssignment->id))
        ->where('due_at', '>=', now())
        ->orderBy('due_at', 'asc')
        ->take(3)
        ->get();

    if ($upcomingSchedule->isEmpty()) {
        $upcomingSchedule = \App\Models\Assignment::with('course')
            ->whereIn('course_id', $courseIds)
            ->when($activeRole === 'mahasiswa', fn ($q) => $q->where('status', 'published'))
            ->when($urgentAssignment, fn ($q) => $q->where('id', '!=', $urgentAssignment->id))
            ->orderBy('due_at', 'asc')
            ->take(3)
            ->get();
    }

    $lecturerCourses = $currentUser && method_exists($currentUser, 'taughtCourses')
        ? $currentUser->taughtCourses()->with(['materials', 'assignments', 'students'])->get()
        : \App\Models\Course::where('lecturer_id', $currentUser->id ?? 0)->with(['materials', 'assignments', 'students'])->get(); // Mengambil course yang diampu user aktif tanpa membocorkan course dosen lain.

    $recentUsers = $activeRole === 'admin' ? \App\Models\User::latest()->take(5)->get() : collect(); // Mengambil user terbaru untuk admin.

    return view('dashboard', compact( // Mengirim data dashboard ke view.
        'courses', // Mengirim course.
        'allCourses', // Mengirim semua course.
        'totalCourses', // Mengirim total course.
        'activeCoursesCount', // Mengirim jumlah course aktif.
        'draftCoursesCount', // Mengirim jumlah course draft.
        'archivedCoursesCount', // Mengirim jumlah course arsip.
        'totalEnrollmentsCount', // Mengirim total pendaftaran kelas.
        'totalLecturers', // Mengirim total dosen.
        'totalStudents', // Mengirim total mahasiswa.
        'totalAssignments', // Mengirim total assignment.
        'totalMaterials', // Mengirim total material.
        'totalSubmissions', // Mengirim total submission.
        'studentActiveSks', // Mengirim total SKS aktif mahasiswa.
        'studentUnsubmittedCount', // Mengirim jumlah tugas belum dikumpul mahasiswa.
        'studentGradedCount', // Mengirim jumlah tugas mahasiswa yang sudah dinilai.
        'studentAverageScore', // Mengirim rata-rata nilai tugas mahasiswa.
        'ungradedSubmissionsCount', // Mengirim jumlah berkas yang belum dinilai dosen.
        'gradedSubmissionsCount', // Mengirim jumlah berkas yang sudah dinilai dosen.
        'publishedAssignmentsCount', // Mengirim jumlah tugas terbit.
        'draftAssignmentsCount', // Mengirim jumlah tugas draft.
        'lecturerAssignmentsProgress', // Mengirim progres pengumpulan per tugas dosen.
        'totalUsersCount', // Mengirim total seluruh akun.
        'totalMahasiswaUsersCount', // Mengirim total akun mahasiswa.
        'totalDosenUsersCount', // Mengirim total akun dosen.
        'topStudents', // Mengirim leaderboard mahasiswa.
        'homeworks', // Mengirim homework.
        'studentTasks', // Mengirim status tugas mahasiswa.
        'pendingSubmissions', // Mengirim antrean nilai dosen.
        'systemAssignments', // Mengirim rekap penugasan admin.
        'upcomingSchedule', // Mengirim jadwal.
        'urgentAssignment', // Mengirim deadline terdekat.
        'currentUser', // Mengirim user aktif.
        'lecturerCourses', // Mengirim course dosen.
        'recentUsers', // Mengirim user terbaru.
        'activeRole' // Mengirim role aktif.
    )); // Menutup pengiriman data view.
})->middleware('auth')->name('dashboard'); // Memberikan nama dashboard dan mewajibkan autentikasi.

// Rute registrasi terpusat oleh Admin (Minggu 07)
Route::get('/register', function () {
    return redirect()->route('login')->with('info', 'Pendaftaran akun dilakukan secara terpusat oleh Administrator.');
})->name('register');

// Seluruh route di bawah ini membutuhkan pengguna yang sudah terautentikasi.
Route::middleware('auth')->group(function () {
    // Pusat Pemberitahuan / Notifikasi Mahasiswa, Dosen, dan Admin (Minggu 10)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Rute manajemen course: didefinisikan sebelum route model binding courses/{course}
    // agar URL /courses/create tidak tertangkap sebagai parameter {course} (mencegah 404).
    Route::middleware('role:admin,dosen')->group(function () {
        Route::get('courses/create', [CourseController::class, 'create'])->name('courses.create');
        Route::post('courses', [CourseController::class, 'store'])->name('courses.store');
        Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
        Route::match(['put', 'patch'], 'courses/{course}', [CourseController::class, 'update'])->name('courses.update');
        Route::delete('courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');
    });

    // Detail dan daftar mata kuliah umum
    Route::resource('courses', CourseController::class)
        ->only(['index', 'show']);

    // Kelola pendaftaran peserta mata kuliah (Admin atau Dosen Pengampu)
    Route::post('courses/{course}/enrollments', [EnrollmentController::class, 'store'])
        ->name('courses.enrollments.store');
    Route::delete('courses/{course}/enrollments/{student}', [EnrollmentController::class, 'destroy'])
        ->name('courses.enrollments.destroy');

    // Fitur Diferensiasi #17: Kurasi Sumber Belajar Tambahan & Penanda "Sudah Dibaca"
    Route::middleware('role:admin,dosen')->group(function () {
        Route::post('courses/{course}/learning-resources', [LearningResourceController::class, 'store'])
            ->name('courses.resources.store');
        Route::delete('learning-resources/{learningResource}', [LearningResourceController::class, 'destroy'])
            ->name('resources.destroy');
    });
    Route::post('learning-resources/{learningResource}/toggle-read', [LearningResourceController::class, 'toggleRead'])
        ->middleware('role:mahasiswa')
        ->name('resources.toggle-read');

    // CRUD metadata untuk halaman Blade. Gate di controller tetap memeriksa
    // bahwa dosen hanya mengelola materi/tugas course yang ia ampu.
    Route::middleware('role:admin,dosen')->scopeBindings()->group(function () {
        Route::resource('courses.materials', \App\Http\Controllers\MaterialController::class)
            ->except(['show'])->shallow();
        Route::resource('courses.assignments', \App\Http\Controllers\AssignmentController::class)
            ->except(['show'])->shallow();
    });

    // Detail dapat dibuka semua role yang login; Policy memeriksa akses objek.
    Route::get('materials/{material}', [\App\Http\Controllers\MaterialController::class, 'show'])
        ->name('materials.show');
    Route::get('materials/{material}/download', [\App\Http\Controllers\MaterialController::class, 'download'])
        ->name('materials.download');
    Route::get('assignments/{assignment}', [\App\Http\Controllers\AssignmentController::class, 'show'])
        ->name('assignments.show');

    // Kompatibilitas URI lama untuk course management. Akses tetap dibatasi role
    // dan kepemilikan objek diperiksa lagi di CourseController.
    Route::middleware('role:admin')->group(function () {
        Route::resource('courses', CourseController::class)
            ->except(['index', 'show']);
    });

    // Kompatibilitas route pengguna lama; tetap hanya admin yang dapat mengakses.
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class);
    });

    // AREA ADMIN: pengelolaan pengguna dan seluruh course.
    Route::prefix('admin')->name('admin.')
        ->middleware('role:admin')->group(function () {
            Route::resource('users', UserController::class);
            Route::resource('courses', CourseController::class);
            Route::get('courses/{course}/enrollments', [EnrollmentController::class, 'index'])
                ->name('courses.enrollments.index');
            Route::post('courses/{course}/enrollments', [EnrollmentController::class, 'store'])
                ->name('courses.enrollments.store');
            Route::delete('courses/{course}/enrollments/{student}', [EnrollmentController::class, 'destroy'])
                ->name('courses.enrollments.destroy');
            Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
            Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
            Route::get('grades', [GradeController::class, 'indexAdmin'])->name('grades.index');
            Route::get('grades/{grade}', [GradeController::class, 'show'])->name('grades.show');
            Route::resource('notifications', NotificationController::class)->only(['index', 'show', 'destroy']);
            Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])
                ->name('notifications.read');

            Route::scopeBindings()->group(function () {
                Route::resource('courses.materials', \App\Http\Controllers\MaterialController::class)
                    ->shallow();
                Route::resource('courses.assignments', \App\Http\Controllers\AssignmentController::class)
                    ->shallow();
            });
        });

    // AREA DOSEN: course yang dikelola dibatasi lagi berdasarkan lecturer_id
    // di CourseController; nested resources menggunakan scoped model binding.
    Route::prefix('dosen')->name('dosen.')
        ->middleware('role:dosen')->group(function () {
            Route::resource('courses', CourseController::class)->only(['index', 'show']);
            Route::get('courses/{course}/enrollments', [EnrollmentController::class, 'index'])
                ->name('courses.enrollments.index');
            Route::post('courses/{course}/enrollments', [EnrollmentController::class, 'store'])
                ->name('courses.enrollments.store');
            Route::delete('courses/{course}/enrollments/{student}', [EnrollmentController::class, 'destroy'])
                ->name('courses.enrollments.destroy');
            Route::get('courses/{course}/grades', [GradeController::class, 'indexForCourse'])
                ->name('courses.grades.index');
            Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
            Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
            Route::post('submissions/{submission}/grade', [GradeController::class, 'store'])
                ->name('submissions.grade.store');
            Route::get('grades/{grade}', [GradeController::class, 'show'])->name('grades.show');
            Route::match(['put', 'patch'], 'grades/{grade}', [GradeController::class, 'update'])
                ->name('grades.update');
            Route::delete('grades/{grade}', [GradeController::class, 'destroy'])->name('grades.destroy');
            Route::resource('notifications', NotificationController::class)->only(['index', 'show', 'destroy']);
            Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])
                ->name('notifications.read');

            Route::scopeBindings()->group(function () {
                Route::resource('courses.materials', \App\Http\Controllers\MaterialController::class)
                    ->shallow();
                Route::resource('courses.assignments', \App\Http\Controllers\AssignmentController::class)
                    ->shallow();
            });
        });

    // AREA MAHASISWA: hanya daftar/detail course dan materi/tugas.
    Route::prefix('mahasiswa')->name('mahasiswa.')
        ->middleware('role:mahasiswa')->group(function () {
            Route::resource('courses', CourseController::class)
                ->only(['index', 'show']);
            Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
            Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
            Route::get('grades', [GradeController::class, 'indexMine'])->name('grades.index');
            Route::get('grades/{grade}', [GradeController::class, 'show'])->name('grades.show');
            Route::resource('notifications', NotificationController::class)->only(['index', 'show', 'destroy']);
            Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])
                ->name('notifications.read');

            Route::scopeBindings()->group(function () {
                Route::resource('courses.materials', \App\Http\Controllers\MaterialController::class)
                    ->only(['index', 'show'])->shallow();
                Route::resource('courses.assignments', \App\Http\Controllers\AssignmentController::class)
                    ->only(['index', 'show'])->shallow();
            });
        });

    // Route nested eksplisit untuk memperagakan scopeBindings() pada URL
    // /courses/{course}/assignments/{assignment} dan materi.
    Route::scopeBindings()->group(function () {
        Route::get('/courses/{course}/assignments/{assignment}', [
            \App\Http\Controllers\AssignmentController::class, 'showNested',
        ])->middleware('role:admin,dosen,mahasiswa')
            ->name('courses.assignments.scoped-show');

        Route::get('/courses/{course}/materials/{material}', [
            \App\Http\Controllers\MaterialController::class, 'showNested',
        ])->middleware('role:admin,dosen,mahasiswa')
            ->name('courses.materials.scoped-show');
    });

    // Pengumpulan tugas oleh mahasiswa (Minggu 9)
    Route::post('/assignments/{assignment}/submissions', [
        SubmissionController::class, 'store',
    ])->name('assignments.submissions.store');

    // Submission detail: mahasiswa pemilik, dosen pengampu, atau admin.
    Route::get('/submissions/{submission}', [
        SubmissionController::class, 'show',
    ])->middleware('role:mahasiswa,dosen,admin')
        ->name('submissions.show');

    // Unduh berkas submission privat (Minggu 9)
    Route::get('/submissions/{submission}/download', [
        SubmissionController::class, 'download',
    ])->middleware('role:mahasiswa,dosen,admin')
        ->name('submissions.download');

    // Hapus pengumpulan tugas
    Route::delete('/submissions/{submission}', [
        SubmissionController::class, 'destroy',
    ])->middleware('role:mahasiswa,dosen,admin')
        ->name('submissions.destroy');

    // Penilaian submission oleh dosen pengampu / admin
    Route::post('/submissions/{submission}/grade', [
        GradeController::class, 'store',
    ])->middleware('role:dosen,admin')
        ->name('submissions.grade.store');
});
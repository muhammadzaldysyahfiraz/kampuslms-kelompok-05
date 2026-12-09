<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LearningResourceController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('/tentang', function () {
    return view('tentang');
})->name('tentang');

// Autentikasi Pengguna Sesi Web
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// Rute registrasi terpusat oleh Admin
Route::get('/register', function () {
    return redirect()->route('login')->with('info', 'Pendaftaran akun dilakukan secara terpusat oleh Administrator.');
})->name('register');

// Seluruh route di bawah ini membutuhkan pengguna yang sudah terautentikasi.
Route::middleware('auth')->group(function () {
    // Pusat Notifikasi Mahasiswa, Dosen, dan Admin
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Rute manajemen course (khusus Admin): didefinisikan sebelum courses/{course}
    // agar URL /courses/create tidak tertangkap sebagai parameter {course}.
    Route::middleware('role:admin')->group(function () {
        Route::resource('courses', CourseController::class)->except(['index', 'show']);
        Route::resource('users', UserController::class);
    });

    // Detail dan daftar mata kuliah umum
    Route::resource('courses', CourseController::class)->only(['index', 'show']);

    // Rekap Nilai Kelas bersama (Admin & Dosen Pengampu; Policy memverifikasi kepemilikan MK)
    Route::get('courses/{course}/grades', [GradeController::class, 'indexForCourse'])
        ->middleware('role:admin,dosen')
        ->name('courses.grades.index');

    // Kelola pendaftaran peserta mata kuliah (Admin atau Dosen Pengampu)
    Route::middleware('role:admin,dosen')->group(function () {
        Route::post('courses/{course}/enrollments', [EnrollmentController::class, 'store'])
            ->name('courses.enrollments.store');
        Route::delete('courses/{course}/enrollments/{student}', [EnrollmentController::class, 'destroy'])
            ->name('courses.enrollments.destroy');
    });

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
    Route::middleware('role:admin,dosen')->group(function () {
        Route::resource('courses.materials', MaterialController::class)
            ->except(['show', 'store'])->shallow();
        Route::post('courses/{course}/materials', [MaterialController::class, 'store'])
            ->middleware('throttle:uploads')
            ->name('courses.materials.store');
        Route::resource('courses.assignments', AssignmentController::class)
            ->except(['show'])->shallow();
    });

    // Detail dapat dibuka semua role yang login; Policy memeriksa akses objek.
    Route::get('materials/{material}', [MaterialController::class, 'show'])
        ->name('materials.show');
    Route::get('materials/{material}/download', [MaterialController::class, 'download'])
        ->middleware('throttle:uploads')
        ->name('materials.download');
    Route::get('assignments/{assignment}', [AssignmentController::class, 'show'])
        ->name('assignments.show');

    // AREA ADMIN: pengelolaan pengguna dan seluruh course.
    Route::prefix('admin')->name('admin.')
        ->middleware('role:admin')->group(function () {
            Route::resource('users', UserController::class);
            Route::resource('courses', CourseController::class);
            Route::get('courses/{course}/grades', [GradeController::class, 'indexForCourse'])
                ->name('courses.grades.index');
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

            Route::resource('courses.materials', MaterialController::class)->shallow();
            Route::resource('courses.assignments', AssignmentController::class)->shallow();
        });

    // AREA DOSEN: course yang dikelola dibatasi lagi berdasarkan lecturer_id di Policy.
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

            Route::resource('courses.materials', MaterialController::class)->shallow();
            Route::resource('courses.assignments', AssignmentController::class)->shallow();
        });

    // AREA MAHASISWA: hanya daftar/detail course dan materi/tugas.
    Route::prefix('mahasiswa')->name('mahasiswa.')
        ->middleware('role:mahasiswa')->group(function () {
            Route::resource('courses', CourseController::class)->only(['index', 'show']);
            Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
            Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
            Route::get('grades', [GradeController::class, 'indexMine'])->name('grades.index');
            Route::get('grades/{grade}', [GradeController::class, 'show'])->name('grades.show');
            Route::resource('notifications', NotificationController::class)->only(['index', 'show', 'destroy']);
            Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])
                ->name('notifications.read');

            Route::resource('courses.materials', MaterialController::class)->only(['index', 'show'])->shallow();
            Route::resource('courses.assignments', AssignmentController::class)->only(['index', 'show'])->shallow();
        });

    // Route nested eksplisit untuk memperagakan scopeBindings() pada URL
    // /courses/{course}/assignments/{assignment} dan materi.
    Route::scopeBindings()->group(function () {
        Route::get('/courses/{course}/assignments/{assignment}', [
            AssignmentController::class, 'showNested',
        ])->middleware('role:admin,dosen,mahasiswa')
            ->name('courses.assignments.scoped-show');

        Route::get('/courses/{course}/materials/{material}', [
            MaterialController::class, 'showNested',
        ])->middleware('role:admin,dosen,mahasiswa')
            ->name('courses.materials.scoped-show');
    });

    // Pengumpulan tugas oleh mahasiswa
    Route::post('/assignments/{assignment}/submissions', [
        SubmissionController::class, 'store',
    ])->middleware(['role:mahasiswa', 'throttle:uploads'])
        ->name('assignments.submissions.store');

    // Submission detail: mahasiswa pemilik, dosen pengampu, atau admin.
    Route::get('/submissions/{submission}', [
        SubmissionController::class, 'show',
    ])->middleware('role:mahasiswa,dosen,admin')
        ->name('submissions.show');

    // Unduh berkas submission privat
    Route::get('/submissions/{submission}/download', [
        SubmissionController::class, 'download',
    ])->middleware(['role:mahasiswa,dosen,admin', 'throttle:uploads'])
        ->name('submissions.download');

    // Hapus pengumpulan tugas
    Route::delete('/submissions/{submission}', [
        SubmissionController::class, 'destroy',
    ])->middleware('role:admin,dosen')
        ->name('submissions.destroy');

    // Penilaian submission oleh dosen pengampu (sesuai GradePolicy)
    Route::post('/submissions/{submission}/grade', [
        GradeController::class, 'store',
    ])->middleware('role:dosen')
        ->name('submissions.grade.store');
});

<?php

namespace App\Providers;

use App\Models\Grade;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Carbon::setLocale(config('app.locale', 'id'));

        // Di lingkungan pengembangan, akses relasi tanpa eager loading melempar
        // exception (N+1 jadi terlihat). Di produksi tetap berjalan agar pengguna
        // tidak melihat halaman rusak.
        Model::preventLazyLoading(! app()->isProduction());

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('uploads', function (Request $request) {
            $key = $request->user()?->id ? 'user|'.$request->user()->id : 'ip|'.$request->ip();

            return Limit::perMinute(30)->by($key);
        });

        // Role akun login adalah sumber kebenaran. Tamu TIDAK boleh memicu query DB apa pun.
        View::composer('*', function ($view) {
            $activeUser = auth()->user();
            $activeRole = $activeUser?->role ?? 'guest';

            $view->with('activeRole', $activeRole);
            $view->with('activeUser', $activeUser);
        });

        // Satu definisi navigasi & ringkasan notifikasi untuk desktop & mobile; hak akses dicek lewat Policy.
        View::composer('components.layout', function ($view) {
            $activeUser = auth()->user();
            $activeRole = $activeUser?->role ?? 'guest';
            $isAuthenticated = $activeUser !== null;

            $navItems = array_values(array_filter([
                [
                    'label' => 'Dashboard',
                    'url' => route('dashboard'),
                    'active' => request()->routeIs('dashboard'),
                    'visible' => $isAuthenticated,
                ],
                [
                    'label' => $activeRole === 'dosen' ? 'Mata Kuliah Diampu' : 'Mata Kuliah',
                    'url' => route('courses.index'),
                    'active' => request()->routeIs('courses.*'),
                    'visible' => $isAuthenticated,
                ],
                [
                    'label' => 'Nilai Saya',
                    'url' => route('mahasiswa.grades.index'),
                    'active' => request()->routeIs('mahasiswa.grades.*'),
                    'visible' => Gate::allows('viewMine', Grade::class),
                ],
                [
                    'label' => 'Pengguna',
                    'url' => route('users.index'),
                    'active' => request()->routeIs('users.*'),
                    'visible' => Gate::allows('viewAny', User::class),
                ],
                [
                    'label' => 'Tentang Kelompok',
                    'url' => route('tentang'),
                    'active' => request()->routeIs('tentang'),
                    'visible' => true,
                ],
            ], fn (array $item) => $item['visible']));

            $unreadNotificationsCount = 0;
            $recentNotifications = collect();

            if ($isAuthenticated) {
                $unreadNotificationsCount = $activeUser->unreadNotifications()->count();
                $recentNotifications = $activeUser->notifications()->latest()->take(5)->get();
            }

            $view->with([
                'navItems' => $navItems,
                'unreadNotificationsCount' => $unreadNotificationsCount,
                'recentNotifications' => $recentNotifications,
            ]);
        });
    }
}

@props(['scene' => null])

@php
    // Tentukan variasi komposisi ilustrasi berdasarkan rute halaman aktif
    if (! $scene) {
        if (request()->routeIs('dashboard', 'notifications.*', 'admin.notifications.*', 'dosen.notifications.*', 'mahasiswa.notifications.*')) {
            $scene = 'dashboard';
        } elseif (request()->routeIs('courses.*', 'admin.courses.*', 'dosen.courses.*', 'mahasiswa.courses.*', 'grades.*', 'mahasiswa.grades.*', 'admin.grades.*', 'dosen.grades.*')) {
            $scene = 'courses';
        } elseif (request()->routeIs('assignments.*', 'admin.assignments.*', 'dosen.assignments.*', 'mahasiswa.assignments.*', 'submissions.*', 'admin.submissions.*', 'dosen.submissions.*', 'mahasiswa.submissions.*')) {
            $scene = 'assignments';
        } elseif (request()->routeIs('materials.*', 'admin.materials.*', 'dosen.materials.*', 'mahasiswa.materials.*')) {
            $scene = 'materials';
        } elseif (request()->routeIs('users.*', 'admin.users.*')) {
            $scene = 'users';
        } elseif (request()->routeIs('tentang')) {
            $scene = 'tentang';
        } elseif (request()->routeIs('login', 'password.*')) {
            $scene = 'auth';
        } else {
            $scene = 'dashboard';
        }
    }
@endphp

<div id="notion-campus-backdrop" data-scene="{{ $scene }}" aria-hidden="true">
    @if ($scene === 'auth')
        <x-diorama.scenes.auth />
    @elseif ($scene === 'dashboard')
        <x-diorama.scenes.dashboard />
    @elseif ($scene === 'courses')
        <x-diorama.scenes.courses />
    @elseif ($scene === 'assignments')
        <x-diorama.scenes.assignments />
    @elseif ($scene === 'materials')
        <x-diorama.scenes.materials />
    @elseif ($scene === 'users')
        <x-diorama.scenes.users />
    @elseif ($scene === 'tentang')
        <x-diorama.scenes.tentang />
    @else
        <x-diorama.scenes.error />
    @endif
</div>

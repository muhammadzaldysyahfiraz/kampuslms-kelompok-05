<x-layout title="Sesi Berakhir" scene="error">

    <div class="min-h-[70vh] flex flex-col items-center justify-center text-center px-4 py-12 relative z-10">

        {{-- Open Doodles Coffee (Sesi halaman berakhir setelah tidak aktif) --}}
        <div class="relative mb-2">
            <x-diorama.doodle name="coffee" size="240" class="w-44 sm:w-52 h-auto mx-auto filter drop-shadow-xs" />
            <div class="w-40 h-2 mx-auto rounded-full mt-1 pointer-events-none" style="background: radial-gradient(ellipse at center, rgba(47, 52, 55, 0.2) 0%, rgba(47, 52, 55, 0) 70%);"></div>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-mono font-medium bg-amber-50 border border-amber-200 text-amber-800 mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
            Error 419 <span aria-hidden="true">·</span> Sesi Kedaluwarsa
        </span>

        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mb-2">
            Sesi Halaman Telah Berakhir
        </h1>

        <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto font-normal mb-8 leading-relaxed">
            Halaman terlalu lama tidak aktif atau sesi keamanan formulir Anda telah habis. Silakan muat ulang halaman lalu ulangi tindakan Anda, atau kembali ke dashboard.
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3">
            <button type="button" onclick="window.location.reload()" class="btn-primary cursor-pointer">
                <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Muat ulang halaman</span>
            </button>

            @auth
                <a href="{{ route('dashboard') }}" class="btn-outline">
                    <svg class="w-4 h-4 text-slate-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span>Kembali ke dashboard</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-outline">
                    <svg class="w-4 h-4 text-slate-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    <span>Kembali ke halaman masuk</span>
                </a>
            @endauth
        </div>

    </div>

</x-layout>

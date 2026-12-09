<x-layout title="Manajemen Pengguna">

    {{-- Header Halaman & Aksi Tambah --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                Manajemen Pengguna
            </h1>
            <p class="text-xs text-slate-600 mt-0.5 font-normal">
                Kelola akun administrator, dosen pengampu, dan mahasiswa terdaftar di KampusLMS.
            </p>
        </div>

        <a href="{{ route('users.create') }}" class="btn-primary flex-shrink-0 w-fit text-xs py-2">
            <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
            </svg>
            <span>Tambah Pengguna</span>
        </a>
    </div>

    {{-- Search & Filter Controls Bar --}}
    <div class="lms-card p-3 mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('users.index') }}" class="relative flex-1">
            @if(request('role'))
                <input type="hidden" name="role" value="{{ request('role') }}">
            @endif
            <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <input 
                type="text" 
                name="q"
                value="{{ request('q') }}"
                id="user-search-input" 
                placeholder="Cari nama, email, atau NIM/NIP pengguna..." 
                aria-label="Cari nama, email, atau NIM/NIP pengguna"
                class="w-full pl-8.5 pr-16 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-900 placeholder:text-slate-500 focus:outline-none focus:border-slate-900 focus:bg-white transition-colors"
            >
            <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-md bg-[#111111] text-white text-[11px] font-semibold cursor-pointer">
                Cari
            </button>
        </form>

        <div class="flex flex-wrap items-center gap-1" id="role-filter-buttons" role="group" aria-label="Filter berdasarkan peran pengguna">
            @php $curRole = request('role'); @endphp
            <a href="{{ route('users.index', array_filter(['q' => request('q')])) }}" 
               class="role-filter-btn px-2.5 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-all {{ empty($curRole) ? 'bg-[#111111] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Semua
            </a>
            <a href="{{ route('users.index', array_filter(['q' => request('q'), 'role' => 'mahasiswa'])) }}" 
               class="role-filter-btn px-2.5 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-all {{ $curRole === 'mahasiswa' ? 'bg-[#111111] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Mahasiswa
            </a>
            <a href="{{ route('users.index', array_filter(['q' => request('q'), 'role' => 'dosen'])) }}" 
               class="role-filter-btn px-2.5 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-all {{ $curRole === 'dosen' ? 'bg-[#111111] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Dosen
            </a>
            <a href="{{ route('users.index', array_filter(['q' => request('q'), 'role' => 'admin'])) }}" 
               class="role-filter-btn px-2.5 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-all {{ $curRole === 'admin' ? 'bg-[#111111] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Admin
            </a>
        </div>
    </div>

    {{-- Tabel Pengguna Modern Utilitarian --}}
    <div class="lms-card overflow-hidden mb-6">
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="section-title">
                Daftar akun pengguna
            </h3>
            <span class="text-xs text-slate-600 font-mono">
                Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }} · {{ $users->total() }} total
            </span>
        </div>

        @if ($users->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" id="users-table" aria-label="Tabel daftar akun pengguna">
                    <thead class="bg-slate-50/50 text-[11px] font-semibold text-slate-600 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Pengguna</th>
                            <th scope="col" class="px-5 py-2.5">Peran</th>
                            <th scope="col" class="px-5 py-2.5">NIM / NIP</th>
                            <th scope="col" class="px-5 py-2.5">Terdaftar</th>
                            <th scope="col" class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700" id="users-tbody">
                        @foreach ($users as $user)
                            <tr class="user-row hover:bg-slate-50 transition-colors" data-role="{{ strtolower($user->role) }}">
                                
                                {{-- Kolom Pengguna (Avatar + Nama + Email) --}}
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2.5 max-w-[210px] sm:max-w-[280px]">
                                        <div class="w-7 h-7 rounded bg-slate-100 border border-slate-200 text-slate-800 font-bold text-[11px] flex items-center justify-center flex-shrink-0 font-mono" aria-hidden="true">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('users.show', $user) }}" title="{{ $user->name }}" class="font-semibold text-slate-900 hover:text-slate-700 block truncate focus:outline-none focus:underline">
                                                {{ $user->name }}
                                            </a>
                                            <p class="text-[11px] text-slate-600 font-mono truncate" title="{{ $user->email }}">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kolom Role --}}
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if ($user->role === 'admin')
                                        <span class="status status-admin"><span class="status-dot" aria-hidden="true"></span>Admin</span>
                                    @elseif ($user->role === 'dosen')
                                        <span class="status status-dosen"><span class="status-dot" aria-hidden="true"></span>Dosen</span>
                                    @else
                                        <span class="status status-mahasiswa"><span class="status-dot" aria-hidden="true"></span>Mahasiswa</span>
                                    @endif
                                </td>

                                {{-- Kolom NIM / NIP --}}
                                <td class="px-5 py-3 font-mono text-[11px] text-slate-800 whitespace-nowrap">
                                    {{ $user->nim_nip ?? '-' }}
                                </td>

                                {{-- Kolom Tanggal Dibuat --}}
                                <td class="px-5 py-3 text-slate-600 font-mono text-[11px] whitespace-nowrap">
                                    {{ $user->created_at->translatedFormat('d M Y') }}
                                </td>

                                {{-- Kolom Aksi --}}
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('users.show', $user) }}" class="px-2 py-1 rounded text-xs font-semibold text-slate-800 hover:text-slate-950 hover:bg-slate-100 transition-colors" aria-label="Lihat profil {{ $user->name }}">
                                            Lihat
                                        </a>
                                        <span class="text-slate-300" aria-hidden="true">•</span>
                                        <a href="{{ route('users.edit', $user) }}" class="px-2 py-1 rounded text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors" aria-label="Edit akun {{ $user->name }}">
                                            Edit
                                        </a>
                                        @if ($user->id !== auth()->id())
                                            <span class="text-slate-300" aria-hidden="true">•</span>
                                            <form action="{{ route('users.destroy', $user) }}" method="POST" data-confirm="Apakah Anda yakin ingin menghapus pengguna {{ $user->name }}?" data-confirm-title="Hapus Pengguna" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2 py-1 rounded text-xs font-medium text-rose-700 hover:text-rose-900 hover:bg-rose-50 transition-colors cursor-pointer" aria-label="Hapus akun {{ $user->name }}">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-10 text-center text-slate-600">
                @if (request()->filled('q') || request()->filled('role'))
                    <p class="text-sm font-bold text-slate-800 mb-1">Tidak ada pengguna yang cocok</p>
                    <p class="text-xs text-slate-600 mb-4 max-w-sm mx-auto font-normal">Tidak ditemukan akun pengguna yang sesuai kata kunci pencarian atau filter peran yang dipilih.</p>
                    <a href="{{ route('users.index') }}" class="btn-outline text-xs">
                        Reset Filter & Pencarian
                    </a>
                @else
                    <p class="text-sm font-bold text-slate-800 mb-1">Belum ada akun pengguna terdaftar</p>
                    <p class="text-xs text-slate-600 mb-4 max-w-sm mx-auto font-normal">Direktori akun pengguna masih kosong. Tambahkan akun admin, dosen, atau mahasiswa baru.</p>
                    <a href="{{ route('users.create') }}" class="btn-primary text-xs">
                        Tambah Pengguna Baru
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- Pagination Links --}}
    @if ($users->hasPages())
        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif

</x-layout>

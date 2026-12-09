<x-layout title="Detail: {{ $course->name }}">

    {{-- Navigasi Balik & Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <a href="{{ route('courses.index') }}" class="btn-outline text-xs py-2 w-fit inline-flex items-center gap-2">
            <svg class="w-4 h-4 text-slate-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Daftar</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @can('viewCourseGrades', $course)
                <a href="{{ route('courses.grades.index', $course) }}" class="btn-primary text-xs py-2 inline-flex items-center gap-2 shadow-xs">
                    <svg class="w-4 h-4 text-white" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5m.75-9 3-3 2.148 2.148A12.061 12.061 0 0 1 16.5 7.605" />
                    </svg>
                    <span>Rekap Nilai Kelas</span>
                </a>
            @endcan

            @can('update', $course)
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('courses.edit', $course) }}" class="btn-secondary text-xs py-2">
                        <svg class="w-4 h-4 text-slate-700" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                        <span>Edit Mata Kuliah</span>
                    </a>

                    @can('delete', $course)
                    <form action="{{ route('courses.destroy', $course) }}" method="POST" data-confirm="{{ 'Apakah Anda yakin ingin menghapus mata kuliah ' . $course->name . '?' }}" data-confirm-title="Konfirmasi Penghapusan" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger-soft text-xs py-2 px-3" aria-label="Hapus mata kuliah {{ $course->name }}">
                            <svg class="w-4 h-4 text-rose-700" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                    @endcan
                </div>
            @endcan
        </div>
    </div>

    {{-- Card Header Detail Mata Kuliah --}}
    <div class="lms-card p-6 sm:p-7 mb-8">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-3">
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight min-w-0 flex-1 break-words [overflow-wrap:anywhere]">
                {{ $course->name }}
            </h1>

            <div class="flex flex-wrap items-center gap-3 sm:gap-4 flex-shrink-0">
                {{-- In-Component Hero: Compact Reading Doodle with Contact Shadow --}}
                <div class="relative flex-shrink-0 flex flex-col items-center select-none" id="course-reading-hero">
                    <img src="{{ asset('images/illustrations/opendoodles-reading.svg') }}"
                         alt=""
                         aria-hidden="true"
                         class="w-14 sm:w-16 h-auto diorama-doodle object-contain filter drop-shadow-2xs"
                         loading="lazy"
                         decoding="async">
                    <div class="w-11 sm:w-13 h-1 rounded-full pointer-events-none -mt-0.5"
                         style="background: radial-gradient(ellipse at center, rgba(47, 52, 55, 0.2) 0%, rgba(47, 52, 55, 0) 70%);"></div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200">
                        {{ $course->code }}
                    </span>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200 font-mono">
                        {{ $course->sks }} SKS
                    </span>
                    <x-course-status :status="$course->status" />
                </div>
            </div>
        </div>

        <p class="text-slate-700 text-sm max-w-3xl leading-relaxed font-normal break-words [overflow-wrap:anywhere]">
            {{ $course->description ?? 'Tidak ada deskripsi rinci untuk mata kuliah ini. Pengajar dapat memperbarui silabus dan deskripsi melalui menu edit.' }}
        </p>
    </div>

    {{-- 2-Column Content Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        {{-- Sisi Kiri: Materi & Tugas (2 Kolom) --}}
        <div class="lg:col-span-2 space-y-7">
            
            {{-- Modul Materi Perkuliahan --}}
            <div class="lms-card p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-800 flex items-center justify-center font-bold shrink-0" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Materi Pembelajaran</h2>
                            <p class="text-xs text-slate-600 font-normal">Bahan ajar dan referensi materi perkuliahan</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <span class="font-mono text-[11px] font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200">
                            {{ $course->materials->count() }} Materi
                        </span>

                        @can('create', [\App\Models\Material::class, $course])
                            <a href="{{ route('courses.materials.create', $course) }}"
                               class="btn-outline text-xs py-1.5 px-3">
                                <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Tambah Materi
                            </a>
                        @endcan
                    </div>
                </div>

                @if ($course->materials->count() > 0)
                    <div class="divide-y divide-slate-100">
                        @foreach ($course->materials as $material)
                            <div class="py-3.5 flex items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <a href="{{ route('materials.show', $material) }}" class="text-sm font-semibold text-slate-900 hover:text-sky-700 transition-colors break-words [overflow-wrap:anywhere]">
                                            {{ $material->title }}
                                        </a>
                                        @can('update', $material)
                                            <a href="{{ route('materials.edit', $material) }}" class="text-xs text-slate-500 hover:text-slate-800 font-medium">
                                                (Edit)
                                            </a>
                                        @endcan
                                    </div>
                                    <p class="text-xs text-slate-600 mt-0.5 font-normal leading-relaxed break-words [overflow-wrap:anywhere]">
                                        {{ $material->description ?? 'Tidak ada keterangan materi.' }}
                                    </p>
                                    @if ($material->type === 'file' && $material->file_path)
                                        <div class="mt-1.5 flex items-center gap-2">
                                            <a href="{{ route('materials.download', $material) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 hover:text-sky-900 hover:underline">
                                                <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                                <span>Unduh Berkas ({{ $material->file_size ? \Illuminate\Support\Number::fileSize($material->file_size) : 'PDF' }})</span>
                                            </a>
                                        </div>
                                    @elseif ($material->external_url)
                                        <a href="{{ $material->external_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-800 mt-1.5 hover:underline focus:outline-none focus:underline">
                                            <span>Buka Tautan Materi</span>
                                            <span class="sr-only">(buka di tab baru)</span>
                                            <svg class="w-3.5 h-3.5 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono border border-slate-200 shrink-0">
                                    {{ $material->type === 'file' ? 'Berkas Unduhan' : 'Tautan Eksternal' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-slate-600 text-xs font-normal">
                        <p class="font-semibold text-slate-800 mb-1">Belum ada materi perkuliahan</p>
                        <p class="max-w-sm mx-auto mb-3">
                            @can('create', [\App\Models\Material::class, $course])
                                Unggah bahan ajar, dokumen PDF, atau tautan referensi untuk mahasiswa di kelas ini.
                            @else
                                Belum ada materi yang diunggah oleh dosen pengampu untuk mata kuliah ini.
                            @endcan
                        </p>
                        @can('create', [\App\Models\Material::class, $course])
                            <a href="{{ route('courses.materials.create', $course) }}" class="btn-outline text-xs py-1.5 px-3">
                                + Tambah Materi Pertama
                            </a>
                        @endcan
                    </div>
                @endif
            </div>

            {{-- Modul Tugas Perkuliahan --}}
            <div class="lms-card p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-800 flex items-center justify-center font-bold shrink-0" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Daftar Tugas & Evaluasi</h2>
                            <p class="text-xs text-slate-600 font-normal">Penugasan dan tenggat waktu pengumpulan tugas</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <span class="font-mono text-[11px] font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200">
                            {{ $course->assignments->count() }} Tugas
                        </span>

                        @can('create', [\App\Models\Assignment::class, $course])
                            <a href="{{ route('courses.assignments.create', $course) }}"
                               class="btn-outline text-xs py-1.5 px-3">
                                <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Tambah Tugas
                            </a>
                        @endcan
                    </div>
                </div>

                @if ($course->assignments->count() > 0)
                    <div class="divide-y divide-slate-100">
                        @foreach ($course->assignments as $assignment)
                            <div class="py-3.5 flex items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <a href="{{ route('assignments.show', $assignment) }}" class="text-sm font-semibold text-slate-900 hover:text-sky-700 transition-colors break-words [overflow-wrap:anywhere]">
                                            {{ $assignment->title }}
                                        </a>
                                        <span class="status {{ $assignment->status === 'published' ? 'status-active' : 'status-draft' }} whitespace-nowrap">
                                            <span class="status-dot" aria-hidden="true"></span>{{ $assignment->status === 'published' ? 'Diterbitkan' : 'Draf' }}
                                        </span>
                                        @can('update', $assignment)
                                            <a href="{{ route('assignments.edit', $assignment) }}" class="text-xs text-slate-500 hover:text-slate-800 font-medium">
                                                (Edit)
                                            </a>
                                        @endcan
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1 font-normal">
                                        Tenggat: <strong class="text-slate-800 font-mono">{{ $assignment->due_at ? $assignment->due_at->translatedFormat('d M Y, H:i') : 'Fleksibel' }}</strong>
                                        &bull; Skor Maksimal: <span class="font-mono font-bold text-slate-900">{{ $assignment->max_score }} poin</span>
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-slate-600 text-xs font-normal">
                        <p class="font-semibold text-slate-800 mb-1">Belum ada tugas yang dibuat</p>
                        <p class="max-w-sm mx-auto mb-3">
                            @can('create', [\App\Models\Assignment::class, $course])
                                Buat penugasan atau evaluasi kelas agar mahasiswa dapat mengumpulkan berkas tugasnya.
                            @else
                                Belum ada tugas yang diterbitkan untuk mata kuliah ini.
                            @endcan
                        </p>
                        @can('create', [\App\Models\Assignment::class, $course])
                            <a href="{{ route('courses.assignments.create', $course) }}" class="btn-outline text-xs py-1.5 px-3">
                                + Tambah Tugas Pertama
                            </a>
                        @endcan
                    </div>
                @endif
            </div>

            {{-- Fitur Diferensiasi #17: Kurasi Sumber Belajar Tambahan & Penanda "Sudah Dibaca" --}}
            @php
                $learningResources = $course->learningResources;
                $readByMeCount = $activeRole === 'mahasiswa'
                    ? $learningResources->filter(fn ($res) => $res->isReadBy(auth()->user()))->count()
                    : 0;
            @endphp
            <div class="lms-card p-6" id="sumber-belajar-tambahan">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-800 flex items-center justify-center font-bold shrink-0" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Sumber Belajar Tambahan</h2>
                            <p class="text-xs text-slate-600 font-normal">Kurasi referensi pilihan dosen dengan penanda progres baca mahasiswa</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="font-mono text-[11px] font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200">
                            {{ $learningResources->count() }} Sumber
                        </span>
                        @if ($activeRole === 'mahasiswa' && $learningResources->isNotEmpty())
                            <span class="font-mono text-[11px] font-bold px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {{ $readByMeCount }}/{{ $learningResources->count() }} Dibaca
                            </span>
                        @endif
                    </div>
                </div>

                @can('create', [\App\Models\LearningResource::class, $course])
                    <details class="mb-4 rounded-lg border border-slate-200 bg-slate-50/70 p-3.5" {{ $errors->hasAny(['title', 'url', 'category', 'description']) ? 'open' : '' }}>
                        <summary class="cursor-pointer text-xs font-bold text-slate-900 select-none flex items-center justify-between">
                            <span>+ Tambah Sumber Belajar Tambahan</span>
                            <span class="text-[11px] font-normal text-slate-500">Artikel, Video, Dokumentasi, atau Buku</span>
                        </summary>

                        <form action="{{ route('courses.resources.store', $course) }}" method="POST" class="mt-3.5 pt-3.5 border-t border-slate-200/80 space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-2">
                                    <label for="resource_title" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Judul Sumber <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="resource_title"
                                        name="title"
                                        value="{{ old('title') }}"
                                        required
                                        placeholder="Contoh: Dokumentasi Resmi Laravel 12 Eloquent"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:border-slate-900"
                                    />
                                    @error('title')
                                        <p class="mt-1 text-[11px] text-rose-700 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="resource_category" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Kategori <span class="text-rose-600">*</span>
                                    </label>
                                    <select
                                        id="resource_category"
                                        name="category"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:outline-none focus:border-slate-900 cursor-pointer"
                                    >
                                        @foreach (\App\Models\LearningResource::CATEGORIES as $key => $label)
                                            <option value="{{ $key }}" {{ old('category', 'artikel') === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('category')
                                        <p class="mt-1 text-[11px] text-rose-700 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label for="resource_url" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Tautan URL (http/https) <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    type="url"
                                    id="resource_url"
                                    name="url"
                                    value="{{ old('url') }}"
                                    required
                                    placeholder="https://laravel.com/docs/12.x"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:border-slate-900"
                                />
                                @error('url')
                                    <p class="mt-1 text-[11px] text-rose-700 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="resource_description" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Catatan Kurasi (Opsional)
                                </label>
                                <textarea
                                    id="resource_description"
                                    name="description"
                                    rows="2"
                                    placeholder="Ringkasan singkat mengapa referensi ini bermanfaat untuk mahasiswa..."
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:border-slate-900 resize-y"
                                >{{ old('description') }}</textarea>
                                @error('description')
                                    <p class="mt-1 text-[11px] text-rose-700 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary text-xs py-1.5 px-3.5 cursor-pointer">
                                    Simpan Sumber Belajar
                                </button>
                            </div>
                        </form>
                    </details>
                @endcan

                @if ($learningResources->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($learningResources as $resource)
                            @php
                                $isRead = $activeRole === 'mahasiswa' && $resource->isReadBy(auth()->user());
                            @endphp
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[10px] font-mono font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
                                            {{ $resource->categoryLabel() }}
                                        </span>
                                        <a
                                            href="{{ $resource->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-sm font-semibold text-slate-900 hover:text-sky-700 hover:underline break-words [overflow-wrap:anywhere]"
                                        >
                                            {{ $resource->title }}
                                        </a>
                                    </div>

                                    @if ($resource->description)
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed break-words [overflow-wrap:anywhere]">
                                            {{ $resource->description }}
                                        </p>
                                    @endif

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                        <a
                                            href="{{ $resource->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 font-semibold text-sky-700 hover:underline break-all"
                                        >
                                            <span>Buka Tautan</span>
                                            <svg class="w-3 h-3 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                                            </svg>
                                        </a>
                                        @if ($activeRole !== 'mahasiswa')
                                            <span class="font-mono text-slate-500">· {{ $resource->reads_count }} mahasiswa sudah membaca</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @can('toggleRead', $resource)
                                        <form action="{{ route('resources.toggle-read', $resource) }}" method="POST">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="text-xs font-semibold px-3 py-1.5 rounded-lg border transition-colors cursor-pointer inline-flex items-center gap-1.5 {{ $isRead ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}"
                                            >
                                                @if ($isRead)
                                                    <svg class="w-3.5 h-3.5 text-emerald-700 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                                    </svg>
                                                    <span>Sudah Dibaca</span>
                                                @else
                                                    <span>Tandai Dibaca</span>
                                                @endif
                                            </button>
                                        </form>
                                    @endcan

                                    @can('delete', $resource)
                                        <form
                                            action="{{ route('resources.destroy', $resource) }}"
                                            method="POST"
                                            data-confirm="{{ 'Hapus sumber belajar ' . $resource->title . '?' }}" data-confirm-title="Konfirmasi Penghapusan"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger-soft text-xs py-1.5 px-2.5 cursor-pointer" aria-label="Hapus sumber belajar {{ $resource->title }}">
                                                Hapus
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-slate-600 text-xs font-normal">
                        <p class="font-semibold text-slate-800 mb-1">Belum ada sumber belajar tambahan</p>
                        <p class="max-w-sm mx-auto">
                            @can('create', [\App\Models\LearningResource::class, $course])
                                Klik tombol <strong>+ Tambah Sumber Belajar Tambahan</strong> di atas untuk mengkurasi referensi artikel, video, atau dokumentasi pilihan bagi mahasiswa.
                            @else
                                Belum ada referensi tambahan yang dikurasi oleh dosen pengampu untuk mata kuliah ini.
                            @endcan
                        </p>
                    </div>
                @endif
            </div>

        </div>

        {{-- Sisi Kanan: Single Cohesive Module (Dosen, Peserta, Info Sistem) --}}
        <div class="w-full space-y-6">
            
            <div class="lms-card p-6">
                {{-- Dosen Pengampu --}}
                <div class="pb-5 border-b border-slate-100">
                    <h3 class="section-title mb-3.5">
                        Dosen pengampu
                    </h3>

                    @if ($course->lecturer)
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center font-bold text-xs flex-shrink-0" aria-hidden="true">
                                {{ strtoupper(substr($course->lecturer->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 truncate">
                                    {{ $course->lecturer->name }}
                                </h4>
                                <p class="text-xs text-slate-600 truncate font-mono">
                                    {{ $course->lecturer->email }}
                                </p>
                            </div>
                        </div>

                        <div class="flex justify-between gap-2 text-xs font-normal pt-3 text-slate-700">
                            <span class="text-slate-600 shrink-0">NIP / ID:</span>
                            <span class="font-mono font-semibold text-slate-900 truncate">{{ $course->lecturer->nim_nip ?? '-' }}</span>
                        </div>
                    @else
                        <p class="text-xs text-rose-700 font-medium">Dosen belum ditetapkan untuk mata kuliah ini.</p>
                    @endif
                </div>

                {{-- Peserta Perkuliahan (Tanpa Kapasitas Palsu /30 atau Timestamp Mentah) --}}
                <div class="pt-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="section-title">Peserta kuliah</span>
                        <span class="text-xs font-bold text-slate-900 font-mono bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded">
                            {{ $course->students_count }} Mahasiswa
                        </span>
                    </div>

                    {{-- Form Daftarkan Mahasiswa & Daftar Peserta (Hanya Admin / Dosen Pengampu) --}}
                    @can('manageContent', $course)
                        <div class="mt-4 pt-4 border-t border-slate-100">
                            <h4 class="text-xs font-bold text-slate-900 mb-2 flex items-center justify-between gap-2">
                                <span>Daftarkan Mahasiswa</span>
                                <span class="text-[10px] text-slate-500 font-normal shrink-0">{{ $availableStudents->count() }} belum terdaftar</span>
                            </h4>

                            @if ($availableStudents->isNotEmpty())
                                <form action="{{ route('courses.enrollments.store', $course) }}" method="POST" class="space-y-2.5">
                                    @csrf
                                    <div class="relative">
                                        <label for="enroll-student-search" class="sr-only">Cari mahasiswa berdasarkan nama, NIM, atau email</label>
                                        <svg class="w-3.5 h-3.5 text-slate-400 pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                        </svg>
                                        <input
                                            type="search"
                                            id="enroll-student-search"
                                            placeholder="Cari nama, NIM, atau email..."
                                            autocomplete="off"
                                            class="w-full max-w-full text-xs py-1.5 pl-8 pr-2.5 rounded-lg border border-slate-200 bg-slate-50/70 text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-slate-900 transition-colors"
                                        />
                                    </div>
                                    <div>
                                        <select
                                            id="enroll-student-select"
                                            name="student_id"
                                            required
                                            aria-label="Pilih mahasiswa untuk didaftarkan"
                                            class="w-full max-w-full text-xs py-1.5 px-2.5 rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-slate-900"
                                        >
                                            <option value="">-- Pilih Mahasiswa --</option>
                                            @foreach ($availableStudents as $mhs)
                                                <option
                                                    value="{{ $mhs->id }}"
                                                    data-search="{{ strtolower($mhs->name . ' ' . ($mhs->nim_nip ?? '') . ' ' . ($mhs->email ?? '')) }}"
                                                >
                                                    {{ $mhs->name }} ({{ $mhs->nim_nip ?? 'MHS' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <p id="enroll-student-search-status" class="hidden mt-1 text-[10px] text-slate-500 font-mono" aria-live="polite"></p>
                                    </div>
                                    <button type="submit" class="w-full btn-primary text-xs py-1.5 flex items-center justify-center gap-1.5 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                        </svg>
                                        <span>Daftarkan ke Kelas</span>
                                    </button>
                                </form>

                                <script>
                                    (() => {
                                        const searchInput = document.getElementById('enroll-student-search');
                                        const selectEl = document.getElementById('enroll-student-select');
                                        const statusEl = document.getElementById('enroll-student-search-status');
                                        if (!searchInput || !selectEl) return;

                                        const allOptions = Array.from(selectEl.options)
                                            .slice(1)
                                            .map((opt) => ({
                                                value: opt.value,
                                                text: opt.textContent,
                                                search: opt.dataset.search || opt.textContent.toLowerCase(),
                                            }));

                                        searchInput.addEventListener('input', () => {
                                            const query = searchInput.value.trim().toLowerCase();
                                            const prevValue = selectEl.value;
                                            const matches = query === ''
                                                ? allOptions
                                                : allOptions.filter((item) => item.search.includes(query));

                                            selectEl.innerHTML = '';
                                            const placeholder = document.createElement('option');
                                            placeholder.value = '';
                                            placeholder.textContent = matches.length > 0
                                                ? '-- Pilih Mahasiswa --'
                                                : '-- Tidak ada mahasiswa yang cocok --';
                                            selectEl.appendChild(placeholder);

                                            matches.forEach((item) => {
                                                const opt = document.createElement('option');
                                                opt.value = item.value;
                                                opt.textContent = item.text;
                                                selectEl.appendChild(opt);
                                            });

                                            if (matches.length === 1 && query !== '') {
                                                selectEl.value = matches[0].value;
                                            } else if (matches.some((item) => item.value === prevValue)) {
                                                selectEl.value = prevValue;
                                            } else {
                                                selectEl.value = '';
                                            }

                                            if (statusEl) {
                                                if (query === '') {
                                                    statusEl.classList.add('hidden');
                                                } else {
                                                    statusEl.textContent = matches.length > 0
                                                        ? `Menampilkan ${matches.length} dari ${allOptions.length} mahasiswa`
                                                        : 'Tidak ditemukan mahasiswa dengan kata kunci tersebut.';
                                                    statusEl.classList.remove('hidden');
                                                }
                                            }
                                        });
                                    })();
                                </script>
                            @else
                                <p class="text-[11px] text-slate-500 italic py-1 text-center">
                                    Semua mahasiswa telah terdaftar pada mata kuliah ini.
                                </p>
                            @endif
                        </div>

                        {{-- Daftar Peserta Terdaftar --}}
                        <div class="mt-4 pt-4 border-t border-slate-100">
                            <h4 class="text-xs font-bold text-slate-900 mb-2">
                                Daftar Peserta ({{ $course->students_count }})
                            </h4>

                            @if ($course->students->isNotEmpty())
                                <div class="max-h-52 overflow-y-auto space-y-2 pr-1 divide-y divide-slate-100">
                                    @foreach ($course->students as $student)
                                        <div class="pt-2 first:pt-0 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0 flex-1 flex items-center gap-2">
                                                <div class="w-6 h-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-[10px] flex-shrink-0">
                                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="font-semibold text-slate-900 truncate">{{ $student->name }}</p>
                                                    <p class="text-[10px] text-slate-500 font-mono truncate">{{ $student->nim_nip ?? $student->email }}</p>
                                                </div>
                                            </div>

                                            <form action="{{ route('courses.enrollments.destroy', [$course, $student]) }}" method="POST" data-confirm="{{ 'Keluarkan ' . $student->name . ' dari mata kuliah ini?' }}" data-confirm-title="Konfirmasi Penghapusan" class="flex-shrink-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Keluarkan mahasiswa" class="p-1.5 rounded border border-rose-200 bg-rose-50/70 text-rose-700 hover:text-rose-900 hover:bg-rose-100 transition-colors cursor-pointer" aria-label="Keluarkan {{ $student->name }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-[11px] text-slate-500 italic py-2 text-center">
                                    {{ $availableStudents->isNotEmpty() ? 'Belum ada mahasiswa terdaftar. Pilih mahasiswa pada formulir di atas untuk mendaftarkan.' : 'Belum ada mahasiswa yang terdaftar di kelas ini.' }}
                                </p>
                            @endif
                        </div>
                    @endcan
                </div>
            </div>

        </div>

    </div>

</x-layout>

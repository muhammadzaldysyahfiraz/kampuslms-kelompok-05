<x-layout title="Detail Pengumpulan: {{ $submission->assignment->title }}">
    @can('view', $submission)
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('assignments.show', $submission->assignment_id) }}" class="btn-outline text-xs py-2 inline-flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Tugas</span>
            </a>
        </div>



        <div class="lms-card p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <p class="text-xs font-medium text-slate-600 font-mono break-words [overflow-wrap:anywhere]">
                    {{ $submission->assignment->course->code ?? 'KULIAH' }} <span aria-hidden="true">·</span> {{ $submission->assignment->course->name ?? '' }}
                </p>
                <h1 class="text-2xl font-bold text-slate-900 mt-1 break-words [overflow-wrap:anywhere]">
                    {{ $submission->assignment->title }}
                </h1>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-slate-500 text-xs block">Mahasiswa</span>
                    <strong class="text-slate-900">{{ $submission->student->name ?? 'Mahasiswa' }}</strong>
                    <p class="text-xs text-slate-500">{{ $submission->student->email ?? '' }}</p>
                </div>
                <div>
                    <span class="text-slate-500 text-xs block">Waktu Pengumpulan</span>
                    <strong class="text-slate-900">{{ $submission->submitted_at?->translatedFormat('d M Y, H:i') ?? '-' }}</strong>
                    @if ($submission->is_late)
                        <span class="status status-late ml-1"><span class="status-dot" aria-hidden="true"></span>Terlambat</span>
                    @else
                        <span class="status status-ontime ml-1"><span class="status-dot" aria-hidden="true"></span>Tepat waktu</span>
                    @endif
                </div>
            </div>

            @if ($submission->note)
                <div class="pt-4 border-t border-slate-100 space-y-1.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Catatan Mahasiswa</h2>
                    <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere]">{{ $submission->note }}</p>
                </div>
            @endif

            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <div class="flex items-start sm:items-center gap-2 min-w-0 flex-1">
                    <svg class="w-4 h-4 text-sky-700 shrink-0 mt-0.5 sm:mt-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <span class="min-w-0 break-all" title="{{ $submission->original_name ?? 'submission-file.pdf' }}">Berkas Jawaban: <strong class="text-slate-800">{{ $submission->original_name ?? 'submission-file.pdf' }}</strong> ({{ $submission->file_size ? \Illuminate\Support\Number::fileSize($submission->file_size) : '-' }})</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('submissions.download', $submission) }}" class="btn-primary text-xs py-1.5 px-3 inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Unduh Berkas</span>
                    </a>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs text-slate-500 pt-2">
                <span>Status Penilaian:</span>
                <span>
                    @if ($submission->grade)
                        @can('view', $submission->grade)
                            <strong class="text-slate-900 font-semibold text-sm">{{ $submission->grade->score }}</strong> / {{ $submission->assignment->max_score ?? 100 }} poin
                        @else
                            <strong class="text-slate-900">Belum dapat dilihat</strong>
                        @endcan
                    @else
                        <strong class="text-slate-900">Belum Dinilai</strong> / {{ $submission->assignment->max_score ?? 100 }} poin
                    @endif
                </span>
            </div>

            @if ($submission->grade && $submission->grade->feedback)
                <div class="pt-4 border-t border-slate-100 space-y-1.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Catatan & Umpan Balik Dosen</h2>
                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere]">{{ $submission->grade->feedback }}</p>
                </div>
            @endif
        </div>

        {{-- Formulir Penilaian Tunggal (Sesuai GradePolicy::create untuk Dosen Pengampu) --}}
        @can('create', [\App\Models\Grade::class, $submission])
            <div class="lms-card p-6 sm:p-8 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            {{ $submission->grade ? 'Perbarui Penilaian Dosen' : 'Formulir Penilaian Dosen' }}
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-600">Nilai dan umpan balik ini hanya dapat dilihat oleh mahasiswa pemilik pengumpulan.</p>
                    </div>
                    <span class="text-xs text-slate-500 font-mono shrink-0">Nilai maks: {{ $submission->assignment->max_score ?? 100 }} poin</span>
                </div>

                <x-form-errors id="grade-form-errors" class="mb-4" />

                <form action="{{ route('submissions.grade.store', $submission) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="score" class="form-label">
                                Skor Nilai <span class="text-rose-700" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="{{ $submission->assignment->max_score ?? 100 }}"
                                name="score"
                                id="score"
                                value="{{ old('score', $submission->grade?->score) }}"
                                required
                                placeholder="Contoh: 85"
                                class="form-input font-mono"
                            >
                            @error('score')
                                <span class="mt-1 block text-xs font-medium text-rose-700">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="feedback" class="form-label">
                                Umpan Balik (Feedback) — Opsional
                            </label>
                            <textarea
                                name="feedback"
                                id="feedback"
                                rows="3"
                                maxlength="2000"
                                placeholder="Tuliskan catatan evaluasi pengerjaan untuk mahasiswa..."
                                class="form-input resize-y"
                            >{{ old('feedback', $submission->grade?->feedback) }}</textarea>
                            @error('feedback')
                                <span class="mt-1 block text-xs font-medium text-rose-700">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary text-xs py-2 px-4">
                            Simpan nilai
                        </button>
                    </div>
                </form>
            </div>
        @endcan
    </div>
    @endcan
</x-layout>

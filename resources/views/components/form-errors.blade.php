@props([
    'id' => 'form-error-summary',
    'title' => 'Terdapat beberapa kesalahan pengisian formulir:',
])

@if ($errors->any())
    <div {{ $attributes->merge(['class' => 'p-4 rounded-lg bg-rose-50 border border-rose-200 mb-6']) }} role="alert" aria-labelledby="{{ $id }}">
        <div class="flex items-center gap-2 text-rose-800 text-xs font-bold mb-1">
            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span id="{{ $id }}">{{ $title }}</span>
        </div>
        <ul class="list-disc list-inside text-xs text-rose-800 space-y-0.5 font-normal break-words [overflow-wrap:anywhere]">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

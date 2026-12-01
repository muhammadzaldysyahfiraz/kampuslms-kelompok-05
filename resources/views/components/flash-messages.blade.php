@props([
    'containerClass' => '',
])

@php
    $flashTypes = [
        'success' => [
            'role' => 'status',
            'live' => 'polite',
            'autoDismiss' => true,
            'boxClass' => 'bg-[#EDF3EC] border-[#245228]/30 text-[#245228]',
            'btnClass' => 'text-[#245228]/70 hover:text-[#245228] hover:bg-[#245228]/10',
            'closeLabel' => 'Tutup notifikasi berhasil',
            'icon' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        ],
        'error' => [
            'role' => 'alert',
            'live' => 'assertive',
            'autoDismiss' => false,
            'boxClass' => 'bg-[#FDEBEC] border-[#8C2220]/30 text-[#8C2220]',
            'btnClass' => 'text-[#8C2220]/70 hover:text-[#8C2220] hover:bg-[#8C2220]/10',
            'closeLabel' => 'Tutup peringatan kesalahan',
            'icon' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
        ],
        'warning' => [
            'role' => 'alert',
            'live' => 'polite',
            'autoDismiss' => false,
            'boxClass' => 'bg-[#FBF3DB] border-[#7E4B00]/30 text-[#7E4B00]',
            'btnClass' => 'text-[#7E4B00]/70 hover:text-[#7E4B00] hover:bg-[#7E4B00]/10',
            'closeLabel' => 'Tutup peringatan',
            'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
        ],
        'info' => [
            'role' => 'status',
            'live' => 'polite',
            'autoDismiss' => true,
            'boxClass' => 'bg-[#E1F3FE] border-[#17537D]/30 text-[#17537D]',
            'btnClass' => 'text-[#17537D]/70 hover:text-[#17537D] hover:bg-[#17537D]/10',
            'closeLabel' => 'Tutup informasi',
            'icon' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
        ],
    ];

    $hasFlash = collect(array_keys($flashTypes))->contains(fn ($key) => session()->has($key));
@endphp

@if ($hasFlash)
    <div class="{{ $containerClass }}">
        @foreach ($flashTypes as $type => $cfg)
            @if (session($type))
                <div
                    id="flash-{{ $type }}"
                    data-flash-banner
                    @if ($cfg['autoDismiss']) data-flash-auto-dismiss @endif
                    class="transition-opacity duration-300"
                    role="{{ $cfg['role'] }}"
                    aria-live="{{ $cfg['live'] }}"
                >
                    <div class="p-3.5 rounded-lg border text-xs font-semibold flex items-center justify-between gap-2 shadow-2xs {{ $cfg['boxClass'] }}">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $cfg['icon'] }}" />
                            </svg>
                            <span class="break-words [overflow-wrap:anywhere]">{{ session($type) }}</span>
                        </div>
                        <button
                            type="button"
                            onclick="const b=this.closest('[data-flash-banner]');if(b){b.style.opacity='0';setTimeout(()=>b.remove(),300);}"
                            class="shrink-0 p-1.5 rounded cursor-pointer transition-colors {{ $cfg['btnClass'] }}"
                            aria-label="{{ $cfg['closeLabel'] }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif

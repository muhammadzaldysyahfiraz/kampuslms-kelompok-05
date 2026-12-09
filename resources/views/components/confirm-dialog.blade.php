<dialog id="global-confirm-dialog"
        class="m-auto p-0 rounded-xl border border-slate-200 shadow-2xl w-[calc(100%-2rem)] max-w-md backdrop:bg-slate-900/50 backdrop:backdrop-blur-[1px]"
        aria-labelledby="global-confirm-title"
        aria-describedby="global-confirm-message">
    <div class="p-6 bg-white">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-full bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="global-confirm-title" class="text-base font-bold text-slate-900">Konfirmasi Penghapusan</h2>
                <p id="global-confirm-message" class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Apakah Anda yakin ingin melanjutkan tindakan ini?
                </p>
            </div>
        </div>
        <div class="mt-6 flex items-center justify-end gap-2">
            <button type="button" id="global-confirm-cancel" class="btn-outline text-xs py-2 px-4">
                Batal
            </button>
            <button type="button" id="global-confirm-accept" class="btn-danger text-xs py-2 px-4">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</dialog>

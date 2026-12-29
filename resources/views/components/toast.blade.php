<div
    x-data="{
        toasts: [
            @if (session('success'))
                { id: 1, type: 'success', title: 'Berhasil', message: @js(session('success')) },
            @endif
            @if (session('error'))
                { id: 2, type: 'error', title: 'Gagal', message: @js(session('error')) },
            @endif
            @if (session('warning'))
                { id: 3, type: 'warning', title: 'Perhatian', message: @js(session('warning')) },
            @endif
            @if (session('info'))
                { id: 4, type: 'info', title: 'Informasi', message: @js(session('info')) },
            @endif
            @if ($errors->any())
                { id: 5, type: 'error', title: 'Validasi Gagal', message: @js($errors->first() . ($errors->count() > 1 ? ' (dan ' . ($errors->count() - 1) . ' kesalahan lainnya)' : '')) },
            @endif
        ],
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
        init() {
            this.toasts.forEach(t => {
                setTimeout(() => this.remove(t.id), t.type === 'error' ? 7000 : 5000);
            });
        }
    }"
    class="pointer-events-none fixed right-4 top-4 z-50 flex w-full max-w-sm flex-col gap-3"
    aria-live="assertive"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transform ease-out duration-200"
            x-transition:enter-start="translate-x-4 opacity-0"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="transform ease-in duration-150"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="translate-x-4 opacity-0"
            class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 shadow-lg"
            :class="{
                'border-emerald-300 text-emerald-950': toast.type === 'success',
                'border-red-300 text-red-950': toast.type === 'error',
                'border-amber-300 text-amber-950': toast.type === 'warning',
                'border-sky-300 text-sky-950': toast.type === 'info',
            }"
        >
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
                :class="{
                    'bg-emerald-100 text-emerald-700': toast.type === 'success',
                    'bg-red-100 text-red-700': toast.type === 'error',
                    'bg-amber-100 text-amber-700': toast.type === 'warning',
                    'bg-sky-100 text-sky-700': toast.type === 'info',
                }"
            >
                <template x-if="toast.type === 'success'">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </template>
                <template x-if="toast.type === 'warning'">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </template>
                <template x-if="toast.type === 'info'">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                </template>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold" x-text="toast.title"></p>
                <p class="mt-0.5 text-sm text-slate-700" x-text="toast.message"></p>
            </div>
            <button
                type="button"
                @click="remove(toast.id)"
                class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                aria-label="Tutup notifikasi"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </template>
</div>

<x-app-layout>
    <x-slot name="title">Audit Log</x-slot>
    <x-slot name="header">Keamanan &middot; Audit Log Aktivitas</x-slot>

    <div
        x-data="{
            detailOpen: false,
            activeItem: null,
            openDetail(item) {
                this.activeItem = item;
                this.detailOpen = true;
            },
            formatJson(obj) {
                if (!obj || Object.keys(obj).length === 0) return 'Tidak ada detail properti tambahan.';
                return JSON.stringify(obj, null, 2);
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Audit Log Aktivitas Sistem</h1>
                <p class="mt-1 text-sm text-slate-600">Rekam jejak seluruh aktivitas penting: login, input pembayaran, pembatalan transaksi, perubahan kas umum, dan pengaturan WhatsApp Gateway.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">
                Khusus Super Admin &amp; Kepala Sekolah
            </span>
        </div>

        {{-- Summary Strip --}}
        <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Total Log Tercatat</p>
                <p class="mt-1 text-xl font-extrabold text-slate-900">{{ number_format($summary['total'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Aktivitas Hari Ini</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ number_format($summary['hari_ini'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Aktivitas Pembayaran</p>
                <p class="mt-1 text-xl font-extrabold text-sky-700">{{ number_format($summary['pembayaran'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Login &amp; Pengaturan WA</p>
                <p class="mt-1 text-xl font-extrabold text-indigo-700">{{ number_format($summary['keamanan'], 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('audit-log.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-3">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari deskripsi, nama user, kode..." class="form-input">
                </div>
                <div class="md:col-span-2">
                    <select name="log_name" class="form-input">
                        <option value="">Semua Modul</option>
                        @foreach ($logNames as $name)
                            <option value="{{ $name }}" {{ $logName === $name ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $name)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="event" class="form-input">
                        <option value="">Semua Aksi</option>
                        @foreach ($events as $ev)
                            <option value="{{ $ev }}" {{ $event === $ev ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $ev)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="causer_id" class="form-input">
                        <option value="">Semua Pengguna</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" {{ $causerId === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3 flex gap-2">
                    <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" class="form-input px-2 text-xs" title="Dari tanggal">
                    <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}" class="form-input px-2 text-xs" title="Sampai tanggal">
                </div>
                <div class="flex justify-end gap-2 md:col-span-12">
                    <button type="submit" class="btn-primary py-2 text-xs">Terapkan Filter</button>
                    <a href="{{ route('audit-log.index') }}" class="btn-secondary py-2 text-xs">Reset</a>
                </div>
            </form>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th w-16">#ID</th>
                            <th class="table-th">Waktu</th>
                            <th class="table-th">Pengguna</th>
                            <th class="table-th">Modul</th>
                            <th class="table-th">Aksi</th>
                            <th class="table-th">Deskripsi Aktivitas</th>
                            <th class="table-th text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($activities as $activity)
                            @php
                                $modulBadge = match ($activity->log_name) {
                                    'auth' => 'border-indigo-200 bg-indigo-50 text-indigo-800',
                                    'pembayaran' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                    'kas_umum' => 'border-sky-200 bg-sky-50 text-sky-800',
                                    'pengaturan_wa' => 'border-amber-200 bg-amber-50 text-amber-800',
                                    default => 'border-slate-200 bg-slate-100 text-slate-700',
                                };
                                $payload = [
                                    'id' => $activity->id,
                                    'waktu' => $activity->created_at?->format('d/m/Y H:i:s'),
                                    'pengguna' => $activity->causer?->name ?? 'Sistem',
                                    'email' => $activity->causer?->email ?? '-',
                                    'modul' => ucwords(str_replace('_', ' ', (string) $activity->log_name)),
                                    'event' => ucwords(str_replace('_', ' ', (string) $activity->event)),
                                    'deskripsi' => $activity->description,
                                    'properties' => $activity->properties?->toArray() ?? [],
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="table-td font-mono text-xs text-slate-500">#{{ $activity->id }}</td>
                                <td class="table-td text-xs text-slate-600 whitespace-nowrap">
                                    <p class="font-semibold text-slate-800">{{ $activity->created_at?->format('d/m/Y') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $activity->created_at?->format('H:i:s') }}</p>
                                </td>
                                <td class="table-td">
                                    <p class="text-sm font-bold text-slate-900">{{ $activity->causer?->name ?? 'Sistem' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $activity->causer?->email ?? 'Otomatis' }}</p>
                                </td>
                                <td class="table-td">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $modulBadge }}">
                                        {{ ucwords(str_replace('_', ' ', (string) $activity->log_name)) }}
                                    </span>
                                </td>
                                <td class="table-td text-xs font-semibold text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', (string) $activity->event)) }}
                                </td>
                                <td class="table-td max-w-md text-xs text-slate-700">
                                    {{ $activity->description }}
                                </td>
                                <td class="table-td text-right">
                                    <button
                                        type="button"
                                        @click="openDetail(@js($payload))"
                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    >
                                        Lihat
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada catatan aktivitas sesuai filter.</p>
                                    <p class="mt-1 text-xs text-slate-500">Aktivitas login, pembayaran, pembatalan, kas umum, dan pengaturan WA akan otomatis tercatat di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activities->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $activities->links() }}
                </div>
            @endif
        </div>

        {{-- Detail Modal --}}
        <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="detailOpen = false">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="detailOpen = false"></div>
            <div class="relative z-10 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-xl" x-show="activeItem">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            Detail Audit Log <span class="font-mono text-emerald-700" x-text="'#' + (activeItem?.id || '')"></span>
                        </h3>
                        <p class="text-xs text-slate-500">
                            <span x-text="activeItem?.pengguna"></span> &middot; <span x-text="activeItem?.waktu"></span>
                        </p>
                    </div>
                    <button type="button" @click="detailOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[70vh] space-y-4 overflow-y-auto p-6">
                    <div class="grid grid-cols-3 gap-3 text-xs">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-slate-500">Modul</p>
                            <p class="mt-0.5 font-bold text-slate-900" x-text="activeItem?.modul"></p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-slate-500">Aksi</p>
                            <p class="mt-0.5 font-bold text-slate-900" x-text="activeItem?.event"></p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-slate-500">Email Pengguna</p>
                            <p class="mt-0.5 truncate font-bold text-slate-900" x-text="activeItem?.email"></p>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">Deskripsi</p>
                        <p class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 text-sm font-medium text-slate-800" x-text="activeItem?.deskripsi"></p>
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">Data Perubahan / Properti (JSON)</p>
                        <pre class="max-h-64 overflow-auto rounded-xl bg-slate-900 p-4 font-mono text-[11px] leading-relaxed text-emerald-300" x-text="formatJson(activeItem?.properties)"></pre>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-200 px-6 py-3.5">
                    <button type="button" @click="detailOpen = false" class="btn-secondary py-2 text-xs">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@php
    $isSuperAdmin = auth()->user()->hasRole('super_admin');
@endphp

<x-app-layout>
    <x-slot name="title">Log Pengiriman WhatsApp</x-slot>
    <x-slot name="header">Sistem &middot; Log Pengiriman WhatsApp</x-slot>

    <div
        x-data="{
            detailOpen: false,
            activeLog: null,
            openDetail(log) {
                this.activeLog = log;
                this.detailOpen = true;
            },
            formatJson(raw) {
                if (!raw) return 'Belum ada respons API (masih dalam antrean).';
                try {
                    return JSON.stringify(JSON.parse(raw), null, 2);
                } catch (e) {
                    return raw;
                }
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Log Pengiriman WhatsApp</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau status antrean, respons JSON dari API gateway, dan kirim ulang pesan yang gagal terkirim.</p>
            </div>
            @if ($isSuperAdmin)
                <a href="{{ route('whatsapp.settings') }}" class="btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    Pengaturan WA Gateway
                </a>
            @endif
        </div>

        {{-- Summary Strip --}}
        <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Total Log</p>
                <p class="mt-1 text-xl font-extrabold text-slate-900">{{ number_format($summary['total'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Pending (Antrean)</p>
                <p class="mt-1 text-xl font-extrabold text-amber-700">{{ number_format($summary['pending'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Terkirim</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ number_format($summary['terkirim'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Gagal</p>
                <p class="mt-1 text-xl font-extrabold {{ $summary['gagal'] > 0 ? 'text-red-600' : 'text-slate-900' }}">{{ number_format($summary['gagal'], 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('whatsapp.logs') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari no. tujuan, NIS, nama siswa, atau isi pesan..." class="form-input">
                </div>
                <div class="md:col-span-2">
                    <select name="jenis_pesan" class="form-input">
                        <option value="">Semua Jenis</option>
                        <option value="kuitansi" {{ $jenis === 'kuitansi' ? 'selected' : '' }}>Kuitansi</option>
                        <option value="pengingat" {{ $jenis === 'pengingat' ? 'selected' : '' }}>Pengingat</option>
                        <option value="rekap_harian" {{ $jenis === 'rekap_harian' ? 'selected' : '' }}>Rekap Harian</option>
                        <option value="lainnya" {{ $jenis === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="status" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="terkirim" {{ $status === 'terkirim' ? 'selected' : '' }}>Terkirim</option>
                        <option value="gagal" {{ $status === 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
                <div class="flex gap-2 md:col-span-3">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    <a href="{{ route('whatsapp.logs') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- Table Card --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th w-16">#ID</th>
                            <th class="table-th">Waktu</th>
                            <th class="table-th">Siswa / No. Tujuan</th>
                            <th class="table-th">Jenis</th>
                            <th class="table-th">Cuplikan Pesan</th>
                            <th class="table-th text-center">Status</th>
                            <th class="table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($logs as $log)
                            @php
                                $badgeClass = match ($log->status) {
                                    'terkirim' => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                    'gagal' => 'border-red-200 bg-red-100 text-red-800',
                                    default => 'border-amber-200 bg-amber-100 text-amber-800',
                                };
                                $jenisClass = match ($log->jenis_pesan) {
                                    'kuitansi' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'pengingat' => 'bg-sky-50 text-sky-800 border-sky-200',
                                    'rekap_harian' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                                $logPayload = [
                                    'id' => $log->id,
                                    'no_tujuan' => $log->no_tujuan,
                                    'siswa' => $log->siswa?->nama_lengkap ?? '-',
                                    'jenis_pesan' => ucwords(str_replace('_', ' ', $log->jenis_pesan)),
                                    'status' => $log->status,
                                    'isi_pesan' => $log->isi_pesan,
                                    'response_api' => $log->response_api,
                                    'pengirim' => $log->pengirim?->name ?? 'Sistem / Scheduler',
                                    'waktu' => $log->updated_at?->format('d/m/Y H:i:s'),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="table-td font-mono text-xs text-slate-500">#{{ $log->id }}</td>
                                <td class="table-td text-xs text-slate-600">
                                    <p class="font-semibold text-slate-800">{{ $log->created_at?->format('d/m/Y') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $log->created_at?->format('H:i:s') }}</p>
                                </td>
                                <td class="table-td">
                                    <p class="text-sm font-bold text-slate-900">{{ $log->siswa?->nama_lengkap ?? 'Uji Coba / Sistem' }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $log->no_tujuan }}</p>
                                </td>
                                <td class="table-td">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold capitalize {{ $jenisClass }}">
                                        {{ str_replace('_', ' ', $log->jenis_pesan) }}
                                    </span>
                                </td>
                                <td class="table-td max-w-xs">
                                    <p class="truncate text-xs text-slate-700" title="{{ $log->isi_pesan }}">
                                        {{ \Illuminate\Support\Str::limit($log->isi_pesan, 60) }}
                                    </p>
                                </td>
                                <td class="table-td text-center">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $badgeClass }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="table-td text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="openDetail(@js($logPayload))"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Detail
                                        </button>
                                        @if ($log->status === 'gagal')
                                            <form method="POST" action="{{ route('whatsapp.logs.resend', $log) }}">
                                                @csrf
                                                <button type="submit" class="rounded-md bg-amber-600 px-2.5 py-1 text-xs font-bold text-white transition hover:bg-amber-700">
                                                    Kirim Ulang
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada log pengiriman WhatsApp.</p>
                                    <p class="mt-1 text-xs text-slate-500">Log akan tercatat otomatis saat transaksi kasir, kirim manual, uji coba, atau pengingat terjadwal dijalankan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Detail Log & Response JSON --}}
        <div
            x-show="detailOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="detailOpen = false"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="detailOpen = false"></div>
            <div class="relative z-10 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-xl" x-show="activeLog">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            Detail Log WhatsApp <span class="font-mono text-emerald-700" x-text="'#' + (activeLog?.id || '')"></span>
                        </h3>
                        <p class="text-xs text-slate-500">
                            <span x-text="activeLog?.siswa"></span> &middot;
                            <span class="font-mono" x-text="activeLog?.no_tujuan"></span> &middot;
                            <span x-text="activeLog?.waktu"></span>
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
                            <p class="text-slate-500">Jenis Pesan</p>
                            <p class="mt-0.5 font-bold text-slate-900" x-text="activeLog?.jenis_pesan"></p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-slate-500">Status</p>
                            <p class="mt-0.5 font-bold uppercase text-slate-900" x-text="activeLog?.status"></p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-slate-500">Pemicu</p>
                            <p class="mt-0.5 font-bold text-slate-900" x-text="activeLog?.pengirim"></p>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">Isi Pesan</p>
                        <pre class="whitespace-pre-wrap rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 font-sans text-xs leading-relaxed text-slate-800" x-text="activeLog?.isi_pesan"></pre>
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">Response API (JSON)</p>
                        <pre class="max-h-56 overflow-auto rounded-xl bg-slate-900 p-4 font-mono text-[11px] leading-relaxed text-emerald-300" x-text="formatJson(activeLog?.response_api)"></pre>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-200 px-6 py-3.5">
                    <button type="button" @click="detailOpen = false" class="btn-secondary py-2 text-xs">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

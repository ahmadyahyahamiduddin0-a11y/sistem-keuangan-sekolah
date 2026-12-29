<x-app-layout>
    <x-slot name="title">Kasir Pembayaran Siswa</x-slot>
    <x-slot name="header">Keuangan &middot; Kasir Pembayaran Siswa</x-slot>

    {{-- Page Header --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Kasir Pembayaran Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Cari siswa secara cepat berdasarkan NIS atau Nama Lengkap untuk memproses pembayaran SPP dan tagihan bebas.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pembayaran.index') }}" class="btn-secondary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                Riwayat Transaksi
                @if ($stats['pengajuan_batal_count'] > 0)
                    <span class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $stats['pengajuan_batal_count'] }}</span>
                @endif
            </a>
        </div>
    </div>

    {{-- Quick Metrics --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="card flex items-center justify-between p-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Kuitansi Hari Ini</p>
                <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($stats['kuitansi_hari_ini'], 0, ',', '.') }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                </svg>
            </span>
        </div>

        <div class="card flex items-center justify-between p-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Total Masuk Hari Ini</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($stats['nominal_hari_ini']) }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                </svg>
            </span>
        </div>

        <a href="{{ route('pembayaran.index', ['status_pembatalan' => 'pengajuan_batal']) }}" class="card flex items-center justify-between p-4 transition hover:border-amber-300 hover:bg-amber-50/40">
            <div>
                <p class="text-xs font-semibold text-slate-500">Pengajuan Batal Menunggu</p>
                <p class="mt-1 text-2xl font-extrabold {{ $stats['pengajuan_batal_count'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">
                    {{ number_format($stats['pengajuan_batal_count'], 0, ',', '.') }}
                </p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $stats['pengajuan_batal_count'] > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </span>
        </a>
    </div>

    {{-- Live Quick Search Panel --}}
    <div
        class="card mb-6 overflow-visible bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-800 p-6 text-white shadow-md"
        x-data="{
            query: @js($search),
            results: [],
            loading: false,
            open: false,
            activeIndex: -1,
            debounceTimer: null,
            endpoint: @js(route('kasir.cari-siswa')),
            onInput() {
                clearTimeout(this.debounceTimer);
                this.activeIndex = -1;
                const trimmed = this.query.trim();
                if (trimmed.length < 1) {
                    this.results = [];
                    this.open = false;
                    return;
                }
                this.loading = true;
                this.debounceTimer = setTimeout(() => {
                    fetch(`${this.endpoint}?q=${encodeURIComponent(trimmed)}`, {
                        headers: { 'Accept': 'application/json' }
                    })
                        .then(res => res.json())
                        .then(payload => {
                            this.results = payload.data || [];
                            this.open = true;
                        })
                        .catch(() => {
                            this.results = [];
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                }, 220);
            },
            moveDown() {
                if (!this.open || this.results.length === 0) return;
                this.activeIndex = (this.activeIndex + 1) % this.results.length;
            },
            moveUp() {
                if (!this.open || this.results.length === 0) return;
                this.activeIndex = this.activeIndex <= 0 ? this.results.length - 1 : this.activeIndex - 1;
            },
            selectActive(event) {
                if (this.open && this.activeIndex >= 0 && this.results[this.activeIndex]) {
                    event.preventDefault();
                    window.location.href = this.results[this.activeIndex].url;
                }
            }
        }"
        @click.outside="open = false"
    >
        <div class="mb-3">
            <h2 class="text-lg font-extrabold tracking-tight">Pencarian Cepat Siswa</h2>
            <p class="text-xs text-emerald-200">Ketik NIS atau Nama Lengkap siswa, lalu pilih dari daftar untuk langsung membuka tagihannya.</p>
        </div>

        <form method="GET" action="{{ route('kasir.index') }}" class="relative">
            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        type="text"
                        name="q"
                        x-model="query"
                        @input="onInput()"
                        @focus="if (results.length > 0) open = true"
                        @keydown.arrow-down.prevent="moveDown()"
                        @keydown.arrow-up.prevent="moveUp()"
                        @keydown.enter="selectActive($event)"
                        @keydown.escape="open = false"
                        autocomplete="off"
                        autofocus
                        placeholder="Masukkan NIS atau Nama Lengkap siswa (contoh: 2026001 atau Ahmad)..."
                        class="block w-full rounded-xl border-0 bg-white py-3.5 pl-12 pr-12 text-sm font-medium text-slate-900 placeholder-slate-400 shadow-sm focus:ring-2 focus:ring-emerald-400"
                    >
                    <div x-show="loading" x-cloak class="absolute right-4 top-1/2 -translate-y-1/2">
                        <svg class="h-5 w-5 animate-spin text-emerald-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </div>

                    {{-- Autocomplete Dropdown --}}
                    <div
                        x-show="open"
                        x-cloak
                        x-transition.opacity
                        class="absolute left-0 right-0 top-full z-30 mt-2 max-h-80 overflow-y-auto rounded-xl border border-slate-200 bg-white text-slate-900 shadow-xl"
                    >
                        <template x-if="results.length === 0 && !loading">
                            <div class="px-4 py-6 text-center text-sm text-slate-500">
                                Tidak ada siswa yang cocok dengan "<span class="font-bold text-slate-700" x-text="query"></span>".
                            </div>
                        </template>

                        <template x-for="(item, idx) in results" :key="item.id">
                            <a
                                :href="item.url"
                                class="flex items-center justify-between gap-4 border-b border-slate-100 px-4 py-3 transition last:border-b-0 hover:bg-emerald-50"
                                :class="activeIndex === idx ? 'bg-emerald-50' : ''"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-bold text-slate-900" x-text="item.nama_lengkap"></p>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                            :class="item.status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'"
                                            x-text="item.status"
                                        ></span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        <span class="font-mono font-semibold text-slate-700" x-text="item.nis"></span>
                                        &middot;
                                        <span x-text="item.kelas"></span>
                                    </p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-xs font-bold" :class="item.tagihan_aktif_count > 0 ? 'text-amber-700' : 'text-emerald-700'" x-text="item.tagihan_aktif_count > 0 ? item.tagihan_aktif_count + ' tagihan aktif' : 'Tidak ada tunggakan'"></p>
                                    <p class="text-xs font-extrabold text-slate-900" x-show="item.sisa_tagihan > 0" x-text="item.sisa_tagihan_formatted"></p>
                                </div>
                            </a>
                        </template>
                    </div>
                </div>

                <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-400 px-6 py-3.5 text-sm font-extrabold text-emerald-950 shadow-sm transition hover:bg-emerald-300">
                    Cari Siswa
                </button>
                @if ($search !== '')
                    <a href="{{ route('kasir.index') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl border border-emerald-600 bg-emerald-900/60 px-4 py-3.5 text-sm font-bold text-white transition hover:bg-emerald-800">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Hasil / Siswa --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    @if ($search !== '')
                        Hasil Pencarian untuk "{{ $search }}"
                    @else
                        Daftar Siswa
                    @endif
                </h2>
                <p class="text-xs text-slate-500">Klik tombol <strong>Pilih &amp; Bayar</strong> untuk membuka tagihan siswa di kasir.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $siswaList->total() }} siswa</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">NIS</th>
                        <th class="table-th">Nama Lengkap</th>
                        <th class="table-th">Kelas</th>
                        <th class="table-th text-center">Tagihan Aktif</th>
                        <th class="table-th text-right">Sisa Tagihan</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($siswaList as $siswa)
                        @php
                            $sisa = max(0, (float) ($siswa->total_tagihan_sum ?? 0) - (float) ($siswa->total_terbayar_sum ?? 0));
                        @endphp
                        <tr class="hover:bg-emerald-50/40">
                            <td class="table-td font-mono font-semibold text-slate-700">{{ $siswa->nis }}</td>
                            <td class="table-td font-bold text-slate-900">{{ $siswa->nama_lengkap }}</td>
                            <td class="table-td text-slate-700">{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                            <td class="table-td text-center">
                                @if ($siswa->tagihan_aktif_count > 0)
                                    <span class="inline-flex rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                        {{ $siswa->tagihan_aktif_count }} tagihan
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                        Lunas / Kosong
                                    </span>
                                @endif
                            </td>
                            <td class="table-td text-right font-extrabold {{ $sisa > 0 ? 'text-slate-900' : 'text-emerald-700' }}">
                                {{ \App\Support\FormatHelper::rupiah($sisa) }}
                            </td>
                            <td class="table-td text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold capitalize {{ $siswa->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $siswa->status }}
                                </span>
                            </td>
                            <td class="table-td text-right">
                                <a href="{{ route('kasir.siswa', $siswa) }}" class="btn-primary py-2 text-xs">
                                    Pilih &amp; Bayar
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Siswa tidak ditemukan.</p>
                                <p class="mt-1 text-xs text-slate-500">Coba kata kunci NIS atau Nama Lengkap lain, atau periksa data pada menu Data Siswa.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($siswaList->hasPages())
            <div class="border-t border-slate-200 px-5 py-3.5">
                {{ $siswaList->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

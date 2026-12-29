@php
    $bulananBelumLunas = $tagihanBulanan->whereIn('status', ['belum', 'cicil'])->values();
    $bulananLunas = $tagihanBulanan->where('status', 'lunas')->values();
    $bebasBelumLunas = $tagihanBebas->whereIn('status', ['belum', 'cicil'])->values();
    $bebasLunas = $tagihanBebas->where('status', 'lunas')->values();
@endphp

<x-app-layout>
    <x-slot name="title">Kasir — {{ $siswa->nama_lengkap }}</x-slot>
    <x-slot name="header">Keuangan &middot; Kasir Pembayaran</x-slot>

    <div
        x-data="{
            bulananItems: @js($bulananAktifPayload),
            bebasItems: @js($bebasAktifPayload),
            selectedBulananIds: [],
            selectedBebasIds: [],
            nominalBebas: {},
            showLunas: false,
            submitting: false,
            init() {
                this.bebasItems.forEach(item => {
                    this.nominalBebas[item.id] = item.sisa_tagihan;
                });
            },
            toggleAllBulanan() {
                if (this.allBulananSelected) {
                    this.selectedBulananIds = [];
                } else {
                    this.selectedBulananIds = this.bulananItems.map(item => String(item.id));
                }
            },
            get allBulananSelected() {
                return this.bulananItems.length > 0 && this.selectedBulananIds.length === this.bulananItems.length;
            },
            isBulananSelected(id) {
                return this.selectedBulananIds.includes(String(id));
            },
            isBebasSelected(id) {
                return this.selectedBebasIds.includes(String(id));
            },
            toggleBebas(id, sisa) {
                const key = String(id);
                if (this.selectedBebasIds.includes(key)) {
                    this.selectedBebasIds = this.selectedBebasIds.filter(x => x !== key);
                } else {
                    if (!this.nominalBebas[id] || Number(this.nominalBebas[id]) <= 0) {
                        this.nominalBebas[id] = sisa;
                    }
                    this.selectedBebasIds.push(key);
                }
            },
            setLunasBebas(id, sisa) {
                this.nominalBebas[id] = sisa;
                const key = String(id);
                if (!this.selectedBebasIds.includes(key)) {
                    this.selectedBebasIds.push(key);
                }
            },
            onNominalBebasInput(id, sisa) {
                let val = parseFloat(this.nominalBebas[id]);
                if (isNaN(val)) return;
                if (val > sisa) {
                    this.nominalBebas[id] = sisa;
                }
                if (val < 0) {
                    this.nominalBebas[id] = 0;
                }
                const key = String(id);
                if (val > 0 && !this.selectedBebasIds.includes(key)) {
                    this.selectedBebasIds.push(key);
                }
            },
            get cartItems() {
                const items = [];
                this.bulananItems.forEach(item => {
                    if (this.selectedBulananIds.includes(String(item.id))) {
                        items.push({
                            tagihan_siswa_id: item.id,
                            label: item.label,
                            tipe: 'Bulanan',
                            nominal_bayar: Number(item.sisa_tagihan),
                            sisa_tagihan: Number(item.sisa_tagihan),
                            akan_lunas: true,
                        });
                    }
                });
                this.bebasItems.forEach(item => {
                    if (this.selectedBebasIds.includes(String(item.id))) {
                        const raw = parseFloat(this.nominalBebas[item.id]);
                        const nominal = isNaN(raw) ? 0 : Math.min(Math.max(0, raw), Number(item.sisa_tagihan));
                        items.push({
                            tagihan_siswa_id: item.id,
                            label: item.label,
                            tipe: 'Bebas',
                            nominal_bayar: nominal,
                            sisa_tagihan: Number(item.sisa_tagihan),
                            akan_lunas: nominal > 0 && (nominal + 0.009 >= Number(item.sisa_tagihan)),
                        });
                    }
                });
                return items;
            },
            get validCartItems() {
                return this.cartItems.filter(item => item.nominal_bayar > 0);
            },
            get totalBayar() {
                return this.cartItems.reduce((sum, item) => sum + Number(item.nominal_bayar || 0), 0);
            },
            get hasInvalidBebas() {
                return this.cartItems.some(item => item.nominal_bayar <= 0 || item.nominal_bayar > item.sisa_tagihan + 0.009);
            },
            removeItem(tagihanId, tipe) {
                const key = String(tagihanId);
                if (tipe === 'Bulanan') {
                    this.selectedBulananIds = this.selectedBulananIds.filter(x => x !== key);
                } else {
                    this.selectedBebasIds = this.selectedBebasIds.filter(x => x !== key);
                }
            },
            clearCart() {
                this.selectedBulananIds = [];
                this.selectedBebasIds = [];
            },
            formatRupiah(val) {
                return 'Rp ' + Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
            },
            handleSubmit(event) {
                if (this.validCartItems.length === 0 || this.hasInvalidBebas) {
                    event.preventDefault();
                    return;
                }
                this.submitting = true;
            }
        }"
    >
        {{-- Top Action Row --}}
        <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <a href="{{ route('kasir.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Cari Siswa Lain
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    <input type="checkbox" x-model="showLunas" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                    Tampilkan Tagihan Lunas
                </label>
                <a href="{{ route('pembayaran.index', ['q' => $siswa->nis]) }}" class="btn-secondary py-1.5 text-xs">
                    Riwayat Transaksi Siswa
                </a>
            </div>
        </div>

        {{-- Mini Student Profile Card --}}
        <div class="card mb-6 overflow-hidden border-emerald-200">
            <div class="flex flex-col justify-between gap-4 bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 p-5 text-white md:flex-row md:items-center">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-400 text-xl font-extrabold text-emerald-950 shadow-sm">
                        {{ strtoupper(mb_substr($siswa->nama_lengkap, 0, 2)) }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-extrabold tracking-tight">{{ $siswa->nama_lengkap }}</h1>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $siswa->status === 'aktif' ? 'bg-emerald-400/20 text-emerald-200 ring-1 ring-emerald-400/40' : 'bg-amber-400/20 text-amber-200 ring-1 ring-amber-400/40' }}">
                                {{ $siswa->status }}
                            </span>
                        </div>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-emerald-100">
                            <span>NIS: <strong class="font-mono text-white">{{ $siswa->nis }}</strong></span>
                            <span>Kelas: <strong class="text-white">{{ $siswa->kelas?->nama_kelas ?? '-' }}</strong></span>
                            <span>TA: <strong class="text-white">{{ $siswa->kelas?->tahunAjaran?->nama_tahun ?? '-' }}</strong></span>
                            <span>Wali: <strong class="text-white">{{ $siswa->nama_wali }}</strong> ({{ $siswa->no_hp_wali }})</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 text-center md:text-right">
                    <div class="rounded-xl bg-white/10 px-3.5 py-2.5">
                        <p class="text-[11px] font-medium text-emerald-200">Total Tagihan</p>
                        <p class="mt-0.5 text-sm font-extrabold">{{ \App\Support\FormatHelper::rupiah($ringkasan['total_tagihan']) }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-3.5 py-2.5">
                        <p class="text-[11px] font-medium text-emerald-200">Terbayar</p>
                        <p class="mt-0.5 text-sm font-extrabold text-emerald-300">{{ \App\Support\FormatHelper::rupiah($ringkasan['total_terbayar']) }}</p>
                    </div>
                    <div class="rounded-xl bg-amber-400/20 px-3.5 py-2.5 ring-1 ring-amber-300/40">
                        <p class="text-[11px] font-medium text-amber-100">Sisa Tagihan</p>
                        <p class="mt-0.5 text-sm font-extrabold text-amber-200">{{ \App\Support\FormatHelper::rupiah($ringkasan['total_sisa']) }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Grid: Tagihan (2 cols) + Keranjang Pembayaran (1 col) --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                {{-- Section 1: Tagihan Bulanan / SPP --}}
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-700 text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Tagihan Bulanan / SPP</h2>
                                <p class="text-xs text-slate-500">Centang beberapa bulan sekaligus untuk dimasukkan ke keranjang pembayaran.</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                {{ $bulananBelumLunas->count() }} belum lunas
                            </span>
                            @if ($bulananBelumLunas->isNotEmpty())
                                <button
                                    type="button"
                                    @click="toggleAllBulanan()"
                                    class="rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-50"
                                    x-text="allBulananSelected ? 'Batalkan Semua' : 'Pilih Semua'"
                                ></button>
                            @endif
                        </div>
                    </div>

                    @if ($bulananBelumLunas->isNotEmpty())
                        <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($bulananBelumLunas as $item)
                                <label
                                    class="relative flex cursor-pointer flex-col justify-between rounded-xl border-2 p-3.5 transition"
                                    :class="isBulananSelected({{ $item->id }}) ? 'border-emerald-600 bg-emerald-50/70 shadow-sm' : 'border-slate-200 bg-white hover:border-emerald-300 hover:bg-slate-50'"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-start gap-2.5">
                                            <input
                                                type="checkbox"
                                                value="{{ $item->id }}"
                                                x-model="selectedBulananIds"
                                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                            >
                                            <div>
                                                <p class="text-sm font-extrabold text-slate-900">
                                                    {{ \App\Support\FormatHelper::namaBulan($item->bulan) }} {{ $item->tahun }}
                                                </p>
                                                <p class="text-[11px] font-semibold text-slate-500">
                                                    {{ $item->posPembayaran?->nama_pos ?? 'SPP Bulanan' }}
                                                </p>
                                            </div>
                                        </div>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item->status === 'cicil' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $item->status }}
                                        </span>
                                    </div>

                                    <div class="mt-3 border-t border-slate-100 pt-2.5 text-xs">
                                        <div class="flex items-center justify-between text-slate-500">
                                            <span>Tagihan</span>
                                            <span>{{ \App\Support\FormatHelper::rupiah($item->nominal_tagihan) }}</span>
                                        </div>
                                        @if ((float) $item->total_terbayar > 0)
                                            <div class="mt-0.5 flex items-center justify-between text-emerald-700">
                                                <span>Terbayar</span>
                                                <span>{{ \App\Support\FormatHelper::rupiah($item->total_terbayar) }}</span>
                                            </div>
                                        @endif
                                        <div class="mt-1 flex items-center justify-between font-extrabold text-emerald-950">
                                            <span>Sisa Bayar</span>
                                            <span>{{ \App\Support\FormatHelper::rupiah($item->sisa_tagihan) }}</span>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="px-5 py-8 text-center">
                            <p class="text-sm font-bold text-emerald-700">Tidak ada tagihan bulanan/SPP aktif yang belum lunas.</p>
                            <p class="mt-1 text-xs text-slate-500">Seluruh tagihan bulanan siswa ini sudah lunas atau belum digenerate.</p>
                        </div>
                    @endif

                    {{-- Toggleable Lunas Bulanan --}}
                    @if ($bulananLunas->isNotEmpty())
                        <div x-show="showLunas" x-cloak class="border-t border-slate-200 bg-emerald-50/30 p-5">
                            <p class="mb-3 text-xs font-bold uppercase tracking-wider text-emerald-800">Bulan yang Sudah Lunas ({{ $bulananLunas->count() }})</p>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                                @foreach ($bulananLunas as $item)
                                    <div class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs">
                                        <p class="font-bold text-emerald-900">{{ \App\Support\FormatHelper::namaBulan($item->bulan) }} {{ $item->tahun }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $item->posPembayaran?->nama_pos ?? 'SPP' }}</p>
                                        <p class="mt-1 font-bold text-emerald-700">LUNAS &middot; {{ \App\Support\FormatHelper::rupiah($item->nominal_tagihan) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Section 2: Tagihan Bebas / Cicilan --}}
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-700 text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Tagihan Bebas / Cicilan</h2>
                                <p class="text-xs text-slate-500">Centang tagihan bebas dan tentukan nominal cicilan yang dibayarkan (atau klik Bayar Lunas).</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-bold text-teal-800">
                            {{ $bebasBelumLunas->count() }} belum lunas
                        </span>
                    </div>

                    @if ($bebasBelumLunas->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach ($bebasBelumLunas as $item)
                                @php
                                    $sisaItem = (float) $item->sisa_tagihan;
                                    $persen = $item->nominal_tagihan > 0 ? min(100, round(((float) $item->total_terbayar / (float) $item->nominal_tagihan) * 100)) : 0;
                                @endphp
                                <div
                                    class="p-5 transition"
                                    :class="isBebasSelected({{ $item->id }}) ? 'bg-teal-50/50' : 'bg-white hover:bg-slate-50/70'"
                                >
                                    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                                        <div class="flex items-start gap-3">
                                            <input
                                                type="checkbox"
                                                :checked="isBebasSelected({{ $item->id }})"
                                                @change="toggleBebas({{ $item->id }}, {{ $sisaItem }})"
                                                class="mt-1 h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                                            >
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-sm font-extrabold text-slate-900">
                                                        {{ $item->posPembayaran?->nama_pos ?? 'Tagihan Bebas' }} ({{ $item->tahun }})
                                                    </p>
                                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item->status === 'cicil' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800' }}">
                                                        {{ $item->status }}
                                                    </span>
                                                </div>
                                                <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                                                    <span>Total: <strong class="text-slate-900">{{ \App\Support\FormatHelper::rupiah($item->nominal_tagihan) }}</strong></span>
                                                    <span>Terbayar: <strong class="text-emerald-700">{{ \App\Support\FormatHelper::rupiah($item->total_terbayar) }}</strong></span>
                                                    <span>Sisa: <strong class="text-amber-700">{{ \App\Support\FormatHelper::rupiah($sisaItem) }}</strong></span>
                                                </div>
                                                <div class="mt-2 h-1.5 w-48 overflow-hidden rounded-full bg-slate-200">
                                                    <div class="h-full rounded-full bg-emerald-600" style="width: {{ $persen }}%"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center lg:shrink-0">
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nominal Cicilan / Bayar (Rp)</label>
                                                <input
                                                    type="number"
                                                    step="1"
                                                    min="1"
                                                    max="{{ $sisaItem }}"
                                                    x-model="nominalBebas[{{ $item->id }}]"
                                                    @input="onNominalBebasInput({{ $item->id }}, {{ $sisaItem }})"
                                                    class="form-input w-full py-2 text-sm font-bold sm:w-44"
                                                    placeholder="{{ (int) $sisaItem }}"
                                                >
                                            </div>
                                            <button
                                                type="button"
                                                @click="setLunasBebas({{ $item->id }}, {{ $sisaItem }})"
                                                class="mt-0 rounded-lg border border-teal-300 bg-white px-3 py-2 text-xs font-bold text-teal-800 transition hover:bg-teal-50 sm:mt-5"
                                            >
                                                Bayar Lunas
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-5 py-8 text-center">
                            <p class="text-sm font-bold text-emerald-700">Tidak ada tagihan bebas aktif yang belum lunas.</p>
                            <p class="mt-1 text-xs text-slate-500">Seluruh tagihan bebas siswa ini sudah lunas atau belum digenerate.</p>
                        </div>
                    @endif

                    @if ($bebasLunas->isNotEmpty())
                        <div x-show="showLunas" x-cloak class="border-t border-slate-200 bg-emerald-50/30 p-5">
                            <p class="mb-3 text-xs font-bold uppercase tracking-wider text-emerald-800">Tagihan Bebas yang Sudah Lunas ({{ $bebasLunas->count() }})</p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($bebasLunas as $item)
                                    <div class="flex items-center justify-between rounded-lg border border-emerald-200 bg-white px-3.5 py-2.5 text-xs">
                                        <div>
                                            <p class="font-bold text-emerald-900">{{ $item->posPembayaran?->nama_pos ?? 'Tagihan Bebas' }} ({{ $item->tahun }})</p>
                                            <p class="text-slate-500">{{ \App\Support\FormatHelper::rupiah($item->nominal_tagihan) }}</p>
                                        </div>
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">LUNAS</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Riwayat Kuitansi Terbaru Siswa --}}
                @if ($riwayatKuitansi->isNotEmpty())
                    <div class="card overflow-hidden">
                        <div class="border-b border-slate-200 px-5 py-4">
                            <h2 class="text-base font-bold text-slate-900">Riwayat Kuitansi Terbaru Siswa</h2>
                            <p class="text-xs text-slate-500">Klik Cetak PDF A5 untuk mencetak ulang kuitansi atau Detail untuk mengajukan pembatalan.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="table-th">No. Kuitansi</th>
                                        <th class="table-th">Tanggal</th>
                                        <th class="table-th">Metode</th>
                                        <th class="table-th text-right">Total</th>
                                        <th class="table-th text-center">Status</th>
                                        <th class="table-th text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($riwayatKuitansi as $rw)
                                        @php
                                            $statusBadge = match ($rw['status_pembatalan']) {
                                                'dibatalkan' => 'bg-red-100 text-red-800 border-red-200',
                                                'pengajuan_batal' => 'bg-amber-100 text-amber-800 border-amber-200',
                                                default => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            };
                                            $statusLabel = match ($rw['status_pembatalan']) {
                                                'dibatalkan' => 'Dibatalkan',
                                                'pengajuan_batal' => 'Pengajuan Batal',
                                                default => 'Aktif',
                                            };
                                        @endphp
                                        <tr class="hover:bg-slate-50">
                                            <td class="table-td font-mono text-xs font-bold text-slate-900">{{ $rw['kode_kuitansi'] }}</td>
                                            <td class="table-td text-xs text-slate-600">{{ $rw['tanggal_bayar']->format('d/m/Y') }}</td>
                                            <td class="table-td text-xs uppercase text-slate-600">{{ $rw['metode'] }}</td>
                                            <td class="table-td text-right text-xs font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($rw['total_nominal']) }}</td>
                                            <td class="table-td text-center">
                                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $statusBadge }}">
                                                    {{ $statusLabel }}
                                                </span>
                                            </td>
                                            <td class="table-td text-right">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="{{ route('pembayaran.show', $rw['kode_url']) }}" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                        Detail
                                                    </a>
                                                    <a href="{{ route('pembayaran.pdf', $rw['kode_url']) }}" target="_blank" class="rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-800">
                                                        PDF A5
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Sticky Keranjang Pembayaran Sidebar --}}
            <div class="xl:col-span-1">
                <form
                    method="POST"
                    action="{{ route('kasir.store', $siswa) }}"
                    @submit="handleSubmit($event)"
                    class="card sticky top-20 overflow-hidden border-emerald-200 shadow-md"
                >
                    @csrf

                    <div class="flex items-center justify-between bg-emerald-900 px-5 py-4 text-white">
                        <div>
                            <h3 class="text-base font-bold">Keranjang Pembayaran</h3>
                            <p class="text-xs text-emerald-200">
                                <span x-text="cartItems.length"></span> item dipilih
                            </p>
                        </div>
                        <button
                            type="button"
                            x-show="cartItems.length > 0"
                            x-cloak
                            @click="clearCart()"
                            class="rounded-lg bg-emerald-800 px-2.5 py-1 text-xs font-semibold text-emerald-100 hover:bg-emerald-700"
                        >
                            Kosongkan
                        </button>
                    </div>

                    <div class="p-5">
                        {{-- Cart Items --}}
                        <div x-show="cartItems.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                            <svg class="mx-auto h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                            </svg>
                            <p class="mt-2 text-xs font-semibold text-slate-600">Keranjang masih kosong</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">Centang tagihan SPP atau bebas di sebelah kiri.</p>
                        </div>

                        <div x-show="cartItems.length > 0" x-cloak class="mb-4 max-h-72 space-y-2.5 overflow-y-auto pr-1">
                            <template x-for="(item, idx) in cartItems" :key="item.tagihan_siswa_id">
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-slate-900" x-text="item.label"></p>
                                            <div class="mt-1 flex items-center gap-1.5">
                                                <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700" x-text="item.tipe"></span>
                                                <span
                                                    class="rounded px-1.5 py-0.5 text-[10px] font-bold"
                                                    :class="item.akan_lunas ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'"
                                                    x-text="item.nominal_bayar > 0 ? (item.akan_lunas ? 'Akan Lunas' : 'Cicil') : 'Isi nominal'"
                                                ></span>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="removeItem(item.tagihan_siswa_id, item.tipe)"
                                            class="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600"
                                            title="Hapus dari keranjang"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                    <p class="mt-2 text-right text-sm font-extrabold" :class="item.nominal_bayar > 0 ? 'text-emerald-800' : 'text-red-600'" x-text="formatRupiah(item.nominal_bayar)"></p>

                                    {{-- Hidden inputs untuk submit ke backend --}}
                                    <input type="hidden" :name="`items[${idx}][tagihan_siswa_id]`" :value="item.tagihan_siswa_id">
                                    <input type="hidden" :name="`items[${idx}][nominal_bayar]`" :value="item.nominal_bayar">
                                </div>
                            </template>
                        </div>

                        {{-- Total Box --}}
                        <div class="mb-4 rounded-xl bg-emerald-50 p-4 ring-1 ring-emerald-200">
                            <div class="flex items-center justify-between text-xs font-semibold text-emerald-800">
                                <span>Total Bayar</span>
                                <span x-text="validCartItems.length + ' item'"></span>
                            </div>
                            <p class="mt-1 text-2xl font-extrabold tracking-tight text-emerald-950" x-text="formatRupiah(totalBayar)"></p>
                        </div>

                        {{-- Metadata Transaksi --}}
                        <div class="space-y-3.5">
                            <div>
                                <label class="form-label text-xs">Tanggal Bayar <span class="text-red-600">*</span></label>
                                <input
                                    type="date"
                                    name="tanggal_bayar"
                                    value="{{ old('tanggal_bayar', now()->toDateString()) }}"
                                    class="form-input py-2 text-sm"
                                    required
                                >
                                @error('tanggal_bayar')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="form-label text-xs">Metode Pembayaran <span class="text-red-600">*</span></label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50 has-[:checked]:text-emerald-900">
                                        <input type="radio" name="metode" value="tunai" class="text-emerald-700 focus:ring-emerald-600" {{ old('metode', 'tunai') === 'tunai' ? 'checked' : '' }}>
                                        Tunai
                                    </label>
                                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50 has-[:checked]:text-emerald-900">
                                        <input type="radio" name="metode" value="transfer" class="text-emerald-700 focus:ring-emerald-600" {{ old('metode') === 'transfer' ? 'checked' : '' }}>
                                        Transfer
                                    </label>
                                </div>
                                @error('metode')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="form-label text-xs">Keterangan (Opsional)</label>
                                <textarea
                                    name="keterangan"
                                    rows="2"
                                    maxlength="500"
                                    placeholder="Contoh: Dibayar oleh ibu kandung / No. ref transfer..."
                                    class="form-input py-2 text-xs"
                                >{{ old('keterangan') }}</textarea>
                                @error('keterangan')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <p x-show="hasInvalidBebas" x-cloak class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                                Pastikan seluruh item cicilan memiliki nominal lebih dari Rp 0 dan tidak melebihi sisa tagihan.
                            </p>

                            <button
                                type="submit"
                                :disabled="submitting || validCartItems.length === 0 || hasInvalidBebas"
                                class="btn-primary w-full py-3 text-sm font-extrabold"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span x-text="submitting ? 'Menyimpan Transaksi...' : 'Simpan & Terbitkan Kuitansi'"></span>
                            </button>

                            <p class="text-center text-[11px] text-slate-500">
                                Nomor kuitansi (<span class="font-mono font-semibold">KWT/YYYY/MM/XXXX</span>) dibuat otomatis dan aman dalam transaksi database.
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="header">{{ $isExecutive ? 'Dasbor Analitik Keuangan' : 'Dashboard' }}</x-slot>

    {{-- Welcome Banner --}}
    <div class="mb-6 overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-900 via-emerald-800 to-emerald-700 p-6 text-white shadow-md">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-200">Selamat Datang</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ auth()->user()->name }}</h1>
                <p class="mt-1 text-sm text-emerald-100">
                    Anda masuk sebagai <span class="font-bold text-white">{{ \App\Support\FormatHelper::labelRole(auth()->user()->getRoleNames()->first() ?? '') }}</span>.
                    @if ($tahunAktif)
                        Tahun ajaran aktif saat ini: <span class="font-bold text-white">{{ $tahunAktif->nama_tahun }}</span>.
                    @else
                        Belum ada tahun ajaran aktif yang ditetapkan.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                @hasanyrole('super_admin|tata_usaha|bendahara')
                    <a href="{{ route('kasir.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-emerald-900 shadow-sm transition hover:bg-emerald-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                        </svg>
                        Buka Kasir
                    </a>
                @endhasanyrole
                @if ($isExecutive)
                    <a href="{{ route('kas-umum.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Kas Umum
                    </a>
                    <a href="{{ route('laporan.arus-kas') }}" class="inline-flex items-center gap-2 rounded-lg border border-emerald-300/60 bg-emerald-800/70 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                        Laporan
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if ($isExecutive && $analytics)
        {{-- 5 Kartu Ringkasan Analitik --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Pemasukan Hari Ini</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941" /></svg>
                    </span>
                </div>
                <p class="mt-3 text-xl font-extrabold text-emerald-800">{{ \App\Support\FormatHelper::rupiah($analytics['pemasukan_hari_ini']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Siswa + Kas Masuk {{ now()->format('d/m') }}</p>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Pemasukan Bulan Ini</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-100 text-teal-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                    </span>
                </div>
                <p class="mt-3 text-xl font-extrabold text-teal-800">{{ \App\Support\FormatHelper::rupiah($analytics['pemasukan_bulan_ini']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Bulan {{ now()->translatedFormat('F Y') }}</p>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Pengeluaran Bulan Ini</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-red-100 text-red-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6 9 12.75l4.286-4.286a11.948 11.948 0 0 1 4.306 6.43l.776 2.898m0 0 3.182-5.511m-3.182 5.51-5.511-3.181" /></svg>
                    </span>
                </div>
                <p class="mt-3 text-xl font-extrabold text-red-600">{{ \App\Support\FormatHelper::rupiah($analytics['pengeluaran_bulan_ini']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Kas Keluar {{ now()->translatedFormat('F Y') }}</p>
            </div>

            <div class="card border-emerald-800 bg-emerald-950 p-5 text-white">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wide text-emerald-300">Saldo Kas</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-800 text-emerald-200">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3" /></svg>
                    </span>
                </div>
                <p class="mt-3 text-xl font-extrabold text-white">{{ \App\Support\FormatHelper::rupiah($analytics['saldo_kas']) }}</p>
                <p class="mt-1 text-[11px] text-emerald-300">Akumulasi bersih kas sekolah</p>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Total Tunggakan Siswa</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                    </span>
                </div>
                <p class="mt-3 text-xl font-extrabold text-amber-700">{{ \App\Support\FormatHelper::rupiah($analytics['total_tunggakan_siswa']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500">{{ number_format($analytics['total_tagihan_belum_lunas'], 0, ',', '.') }} tagihan belum lunas</p>
            </div>
        </div>

        {{-- Grafik Chart.js 6 Bulan Terakhir & 5 Transaksi Terbaru --}}
        <div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div
                class="card p-5 xl:col-span-7"
                x-data="{
                    chartType: 'bar',
                    chartInstance: null,
                    chartData: @js($analytics['grafik_6_bulan']),
                    init() {
                        this.$nextTick(() => this.renderChart());
                    },
                    switchType(type) {
                        if (this.chartType === type) return;
                        this.chartType = type;
                        this.renderChart();
                    },
                    renderChart() {
                        if (!window.Chart) {
                            setTimeout(() => this.renderChart(), 100);
                            return;
                        }
                        if (this.chartInstance) {
                            this.chartInstance.destroy();
                        }
                        const ctx = this.$refs.cashflowCanvas.getContext('2d');
                        const isLine = this.chartType === 'line';
                        this.chartInstance = new window.Chart(ctx, {
                            type: this.chartType,
                            data: {
                                labels: this.chartData.labels,
                                datasets: [
                                    {
                                        label: 'Pemasukan',
                                        data: this.chartData.pemasukan,
                                        backgroundColor: isLine ? 'rgba(5, 150, 105, 0.14)' : 'rgba(5, 150, 105, 0.85)',
                                        borderColor: '#059669',
                                        borderWidth: 2,
                                        borderRadius: isLine ? 0 : 6,
                                        tension: 0.35,
                                        fill: isLine,
                                    },
                                    {
                                        label: 'Pengeluaran',
                                        data: this.chartData.pengeluaran,
                                        backgroundColor: isLine ? 'rgba(220, 38, 38, 0.12)' : 'rgba(220, 38, 38, 0.80)',
                                        borderColor: '#dc2626',
                                        borderWidth: 2,
                                        borderRadius: isLine ? 0 : 6,
                                        tension: 0.35,
                                        fill: isLine,
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: {
                                    legend: { position: 'top' },
                                    tooltip: {
                                        callbacks: {
                                            label: (c) => c.dataset.label + ': Rp ' + Number(c.parsed.y || 0).toLocaleString('id-ID')
                                        }
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            callback: (v) => 'Rp ' + (v >= 1000000 ? (v / 1000000).toFixed(1) + ' jt' : Number(v).toLocaleString('id-ID'))
                                        }
                                    }
                                }
                            }
                        });
                    }
                }"
            >
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Pemasukan vs Pengeluaran (6 Bulan Terakhir)</h2>
                        <p class="text-xs text-slate-500">Total pembayaran siswa &amp; kas masuk dibandingkan kas keluar.</p>
                    </div>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-bold">
                        <button
                            type="button"
                            @click="switchType('bar')"
                            class="rounded-md px-3 py-1 transition"
                            :class="chartType === 'bar' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        >
                            Batang
                        </button>
                        <button
                            type="button"
                            @click="switchType('line')"
                            class="rounded-md px-3 py-1 transition"
                            :class="chartType === 'line' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        >
                            Garis
                        </button>
                    </div>
                </div>

                <div class="relative h-72 w-full">
                    <canvas x-ref="cashflowCanvas"></canvas>
                </div>
            </div>

            {{-- 5 Transaksi Pembayaran Terbaru --}}
            <div class="card flex flex-col overflow-hidden xl:col-span-5">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">5 Pembayaran Terbaru</h2>
                        <p class="text-xs text-slate-500">Kuitansi transaksi siswa terakhir</p>
                    </div>
                    <a href="{{ route('pembayaran.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                        Semua &rarr;
                    </a>
                </div>
                <div class="flex-1 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="table-th">Siswa / Kuitansi</th>
                                <th class="table-th text-right">Nominal</th>
                                <th class="table-th text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($transaksiTerbaru as $trx)
                                @php
                                    $trxBadge = match ($trx['status_pembatalan']) {
                                        'dibatalkan' => 'bg-red-100 text-red-800',
                                        'pengajuan_batal' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-emerald-100 text-emerald-800',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="table-td">
                                        <a href="{{ route('pembayaran.show', $trx['kode_url']) }}" class="text-sm font-bold text-slate-900 hover:text-emerald-700">
                                            {{ $trx['siswa_nama'] }}
                                        </a>
                                        <p class="text-[11px] text-slate-500">
                                            <span class="font-mono font-semibold text-emerald-800">{{ $trx['kode_kuitansi'] }}</span>
                                            &middot; {{ $trx['kelas'] }} &middot; {{ $trx['tanggal_bayar']->format('d/m/Y') }}
                                        </p>
                                    </td>
                                    <td class="table-td text-right text-xs font-extrabold whitespace-nowrap {{ $trx['status_pembatalan'] === 'dibatalkan' ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                        {{ \App\Support\FormatHelper::rupiah($trx['total_nominal']) }}
                                    </td>
                                    <td class="table-td text-center">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $trxBadge }}">
                                            {{ $trx['status_pembatalan'] === 'pengajuan_batal' ? 'batal?' : $trx['status_pembatalan'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-10 text-center text-xs text-slate-500">Belum ada transaksi pembayaran siswa.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        {{-- Tampilan Operasional Ringkas untuk Tata Usaha --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card p-5">
                <span class="text-sm font-semibold text-slate-600">Siswa Aktif</span>
                <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ number_format($totalSiswaAktif, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500">Terdaftar di seluruh kelas</p>
            </div>
            <div class="card p-5">
                <span class="text-sm font-semibold text-slate-600">Total Kelas</span>
                <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ number_format($totalKelas, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500">{{ $tahunAktif ? 'Tahun ajaran ' . $tahunAktif->nama_tahun : 'Semua tahun ajaran' }}</p>
            </div>
            <div class="card p-5">
                <span class="text-sm font-semibold text-slate-600">Pembayaran Kasir Hari Ini</span>
                <p class="mt-3 text-2xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($pembayaranHariIniTu) }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500">{{ now()->translatedFormat('d F Y') }}</p>
            </div>
            <div class="card p-5">
                <span class="text-sm font-semibold text-slate-600">Tagihan Belum Lunas</span>
                <p class="mt-3 text-3xl font-extrabold text-amber-700">{{ number_format($totalTagihanBelumLunas, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500">Siap diproses di Kasir</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Ringkasan Kelas --}}
        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Ringkasan Kelas</h2>
                    <p class="text-xs text-slate-500">Jumlah siswa aktif per rombongan belajar</p>
                </div>
                <a href="{{ route('kelas.index') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                    Lihat Semua &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">Kelas</th>
                            <th class="table-th">Jurusan</th>
                            <th class="table-th">Tahun Ajaran</th>
                            <th class="table-th text-right">Siswa Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($kelasSummary as $kelas)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="table-td font-bold text-slate-900">{{ $kelas->nama_kelas }}</td>
                                <td class="table-td text-slate-600">{{ $kelas->jurusan ?? '-' }}</td>
                                <td class="table-td text-slate-600">{{ $kelas->tahunAjaran->nama_tahun ?? '-' }}</td>
                                <td class="table-td text-right font-bold text-emerald-800">{{ $kelas->siswa_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada data kelas. Mulai dengan menambahkan <strong>Tahun Ajaran</strong> lalu <strong>Kelas &amp; Jurusan</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Akses Cepat --}}
        <div class="card p-5">
            <h2 class="text-base font-bold text-slate-900">Akses Cepat</h2>
            <p class="mt-1 text-xs text-slate-500">Pintasan menu operasional &amp; pelaporan.</p>

            <div class="mt-4 space-y-2.5">
                @hasanyrole('super_admin|tata_usaha|bendahara')
                <a href="{{ route('kasir.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">1</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Kasir Pembayaran</p>
                        <p class="truncate text-xs text-slate-500">Terima pembayaran SPP &amp; cetak kuitansi A5</p>
                    </div>
                </a>
                @endhasanyrole
                @if ($isExecutive)
                <a href="{{ route('kas-umum.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">2</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Kas Umum</p>
                        <p class="truncate text-xs text-slate-500">Catat Dana BOS &amp; pengeluaran + bukti nota</p>
                    </div>
                </a>
                <a href="{{ route('laporan.arus-kas') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">3</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Laporan Arus Kas</p>
                        <p class="truncate text-xs text-slate-500">Harian/bulanan, ekspor PDF &amp; Excel/CSV</p>
                    </div>
                </a>
                <a href="{{ route('laporan.rekap-kelas') }}" class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 transition hover:bg-emerald-100">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-xs font-bold text-white">4</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-emerald-950">Rekap Tunggakan per Kelas</p>
                        <p class="truncate text-xs text-emerald-800">Pantau realisasi &amp; sisa tagihan per rombel</p>
                    </div>
                </a>
                @else
                <a href="{{ route('siswa.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">2</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Data Siswa</p>
                        <p class="truncate text-xs text-slate-500">Kelola data &amp; nomor WA wali siswa</p>
                    </div>
                </a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

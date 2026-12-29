<x-app-layout>
    <x-slot name="title">Portal Tagihan & Pembayaran</x-slot>
    <x-slot name="header">Portal Siswa &middot; Tagihan &amp; Pembayaran</x-slot>

    {{-- Banner Siswa --}}
    <div class="theme-banner mb-6 overflow-hidden rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-white/75">Halo, Siswa / Orang Tua</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ $siswa->nama_lengkap }}</h1>
                <p class="mt-1 text-sm text-white/85">
                    NIS: <span class="font-mono font-bold text-white">{{ $siswa->nis }}</span>
                    &middot; Kelas: <span class="font-bold text-white">{{ $siswa->kelas?->nama_kelas ?? '-' }}</span>
                    @if ($siswa->kelas?->tahunAjaran)
                        &middot; TA {{ $siswa->kelas->tahunAjaran->nama_tahun }}
                    @endif
                </p>
            </div>
            <div class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-right">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-white/75">Sisa Tunggakan</p>
                <p class="text-xl font-extrabold text-white">{{ \App\Support\FormatHelper::rupiah($ringkasan['total_sisa']) }}</p>
            </div>
        </div>
    </div>

    {{-- Ringkasan Kartu --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500">Total Tagihan</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($ringkasan['total_tagihan']) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500">Sudah Dibayar</p>
            <p class="mt-2 text-2xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($ringkasan['total_terbayar']) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500">Sisa Tunggakan</p>
            <p class="mt-2 text-2xl font-extrabold {{ $ringkasan['total_sisa'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                {{ \App\Support\FormatHelper::rupiah($ringkasan['total_sisa']) }}
            </p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold text-slate-500">Status Tagihan</p>
            <p class="mt-2 text-lg font-extrabold text-slate-900">
                <span class="text-emerald-700">{{ $ringkasan['jumlah_lunas'] }} Lunas</span>
                <span class="text-slate-300 mx-1">/</span>
                <span class="text-amber-700">{{ $ringkasan['jumlah_belum_lunas'] }} Belum</span>
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Daftar Tagihan --}}
        <div class="space-y-6 xl:col-span-7">
            {{-- Tagihan Bulanan --}}
            <div class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Tagihan Bulanan (SPP)</h2>
                    <p class="text-xs text-slate-500">Status pembayaran per bulan.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="table-th">Pos / Periode</th>
                                <th class="table-th text-right">Tagihan</th>
                                <th class="table-th text-right">Terbayar</th>
                                <th class="table-th text-right">Sisa</th>
                                <th class="table-th text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($tagihanBulanan as $t)
                                @php
                                    $badge = match ($t->status) {
                                        'lunas' => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                        'cicil' => 'border-sky-200 bg-sky-100 text-sky-800',
                                        default => 'border-amber-200 bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="table-td">
                                        <p class="text-sm font-bold text-slate-900">{{ $t->posPembayaran?->nama_pos ?? 'SPP' }}</p>
                                        <p class="text-xs text-slate-500">{{ \App\Support\FormatHelper::namaBulan($t->bulan) }} {{ $t->tahun }}</p>
                                    </td>
                                    <td class="table-td text-right text-xs font-semibold text-slate-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t->nominal_tagihan) }}</td>
                                    <td class="table-td text-right text-xs font-bold text-emerald-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t->total_terbayar) }}</td>
                                    <td class="table-td text-right text-xs font-extrabold whitespace-nowrap {{ $t->sisa_tagihan > 0 ? 'text-amber-700' : 'text-slate-400' }}">
                                        {{ \App\Support\FormatHelper::rupiah($t->sisa_tagihan) }}
                                    </td>
                                    <td class="table-td text-center">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $badge }}">
                                            {{ $t->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">Belum ada tagihan bulanan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tagihan Bebas --}}
            <div class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Tagihan Bebas</h2>
                    <p class="text-xs text-slate-500">Uang gedung, seragam, atau biaya insidental lainnya.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="table-th">Pos / Tahun</th>
                                <th class="table-th text-right">Tagihan</th>
                                <th class="table-th text-right">Terbayar</th>
                                <th class="table-th text-right">Sisa</th>
                                <th class="table-th text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($tagihanBebas as $t)
                                @php
                                    $badge = match ($t->status) {
                                        'lunas' => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                        'cicil' => 'border-sky-200 bg-sky-100 text-sky-800',
                                        default => 'border-amber-200 bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="table-td">
                                        <p class="text-sm font-bold text-slate-900">{{ $t->posPembayaran?->nama_pos ?? 'Tagihan Bebas' }}</p>
                                        <p class="text-xs text-slate-500">Tahun {{ $t->tahun }}</p>
                                    </td>
                                    <td class="table-td text-right text-xs font-semibold text-slate-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t->nominal_tagihan) }}</td>
                                    <td class="table-td text-right text-xs font-bold text-emerald-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t->total_terbayar) }}</td>
                                    <td class="table-td text-right text-xs font-extrabold whitespace-nowrap {{ $t->sisa_tagihan > 0 ? 'text-amber-700' : 'text-slate-400' }}">
                                        {{ \App\Support\FormatHelper::rupiah($t->sisa_tagihan) }}
                                    </td>
                                    <td class="table-td text-center">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $badge }}">
                                            {{ $t->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">Belum ada tagihan bebas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Riwayat Pembayaran & Kuitansi PDF --}}
        <div class="xl:col-span-5">
            <div class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Riwayat Pembayaran</h2>
                    <p class="text-xs text-slate-500">Klik detail atau unduh kuitansi resmi PDF (A5).</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($riwayatKuitansi as $row)
                        @php
                            $statusBadge = match ($row['status_pembatalan']) {
                                'dibatalkan' => 'border-red-200 bg-red-100 text-red-800',
                                'pengajuan_batal' => 'border-amber-200 bg-amber-100 text-amber-800',
                                default => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                            };
                        @endphp
                        <div class="p-4 hover:bg-slate-50">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('portal.siswa.kuitansi', $row['kode_url']) }}" class="font-mono text-xs font-extrabold text-emerald-800 hover:underline">
                                        {{ $row['kode_kuitansi'] }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $row['tanggal_bayar']->translatedFormat('d F Y') }} &middot; {{ strtoupper($row['metode']) }} &middot; {{ $row['jumlah_item'] }} item
                                    </p>
                                </div>
                                <span class="inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase {{ $statusBadge }}">
                                    {{ $row['status_pembatalan'] === 'pengajuan_batal' ? 'proses batal' : $row['status_pembatalan'] }}
                                </span>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <p class="text-sm font-extrabold {{ $row['status_pembatalan'] === 'dibatalkan' ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                    {{ \App\Support\FormatHelper::rupiah($row['total_nominal']) }}
                                </p>
                                <div class="flex gap-1.5">
                                    <a href="{{ route('portal.siswa.kuitansi', $row['kode_url']) }}" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Detail
                                    </a>
                                    <a href="{{ route('portal.siswa.kuitansi.pdf', ['kodeUrl' => $row['kode_url'], 'download' => 1]) }}" class="rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-800">
                                        Unduh PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center text-xs text-slate-500">
                            Belum ada riwayat pembayaran yang tercatat.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

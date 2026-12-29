<x-app-layout>
    <x-slot name="title">Laporan Arus Kas</x-slot>
    <x-slot name="header">Laporan &middot; Arus Kas Harian &amp; Bulanan</x-slot>

    {{-- Header & Export Buttons --}}
    <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Laporan Arus Kas</h1>
            <p class="mt-1 text-sm text-slate-600">Rekap kas harian dan bulanan dari pembayaran siswa serta kas umum non-siswa.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('laporan.arus-kas.pdf', request()->query()) }}" target="_blank" class="btn-primary py-2 text-xs">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                Ekspor PDF (Siap Cetak)
            </a>
            <a href="{{ route('laporan.arus-kas.csv', request()->query()) }}" class="btn-secondary py-2 text-xs">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Ekspor Excel / CSV
            </a>
        </div>
    </div>

    {{-- Tabs Navigasi Laporan --}}
    <div class="mb-5 flex gap-2 border-b border-slate-200">
        <a href="{{ route('laporan.arus-kas') }}" class="border-b-2 border-emerald-700 px-4 py-2.5 text-sm font-bold text-emerald-800">
            Arus Kas Harian &amp; Bulanan
        </a>
        <a href="{{ route('laporan.rekap-kelas') }}" class="border-b-2 border-transparent px-4 py-2.5 text-sm font-bold text-slate-500 hover:text-slate-800">
            Rekap Pembayaran &amp; Tunggakan per Kelas
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('laporan.arus-kas') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Mode</label>
                <select name="mode" class="form-input">
                    <option value="harian" {{ $filters['mode'] === 'harian' ? 'selected' : '' }}>Rincian Harian</option>
                    <option value="bulanan" {{ $filters['mode'] === 'bulanan' ? 'selected' : '' }}>Rekap Bulanan</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Dari Tanggal</label>
                <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] }}" class="form-input">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Sampai Tanggal</label>
                <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] }}" class="form-input">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Filter Kelas</label>
                <select name="kelas_id" class="form-input">
                    <option value="">Semua (+ Kas Umum)</option>
                    @foreach ($kelasList as $kelas)
                        <option value="{{ $kelas->id }}" {{ $filters['kelas_id'] === $kelas->id ? 'selected' : '' }}>
                            {{ $kelas->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Status Transaksi</label>
                <select name="status" class="form-input">
                    <option value="aktif" {{ $filters['status'] === 'aktif' ? 'selected' : '' }}>Aktif / Sah</option>
                    <option value="pengajuan_batal" {{ $filters['status'] === 'pengajuan_batal' ? 'selected' : '' }}>Pengajuan Batal</option>
                    <option value="dibatalkan" {{ $filters['status'] === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    <option value="semua" {{ $filters['status'] === 'semua' ? 'selected' : '' }}>Semua Status</option>
                </select>
            </div>
            <div class="flex items-end gap-2 md:col-span-2">
                <button type="submit" class="btn-primary flex-1">Tampilkan</button>
                <a href="{{ route('laporan.arus-kas') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
        @if (! $laporan['kas_umum_disertakan'])
            <p class="mt-2.5 text-xs text-amber-700">
                Catatan: Karena filter kelas atau status pembatalan sedang aktif, transaksi Kas Umum non-siswa tidak disertakan pada tabel ini.
            </p>
        @endif
    </div>

    {{-- Summary Strip --}}
    <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Saldo Awal</p>
            <p class="mt-1 text-xl font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_awal']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Pemasukan</p>
            <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($laporan['total_masuk']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Pengeluaran</p>
            <p class="mt-1 text-xl font-extrabold text-red-600">{{ \App\Support\FormatHelper::rupiah($laporan['total_keluar']) }}</p>
        </div>
        <div class="card p-4 bg-emerald-950 text-white border-emerald-900">
            <p class="text-xs font-semibold text-emerald-300">Saldo Akhir Periode</p>
            <p class="mt-1 text-xl font-extrabold text-white">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_akhir']) }}</p>
        </div>
    </div>

    {{-- Tabel Laporan --}}
    <div class="card overflow-hidden">
        @if ($laporan['mode'] === 'bulanan')
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">Bulan</th>
                            <th class="table-th text-center">Jumlah Transaksi</th>
                            <th class="table-th text-right">Total Masuk</th>
                            <th class="table-th text-right">Total Keluar</th>
                            <th class="table-th text-right">Selisih Bersih</th>
                            <th class="table-th text-right">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($laporan['rekap_bulanan'] as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="table-td font-bold text-slate-900">{{ $row['bulan_label'] }}</td>
                                <td class="table-td text-center">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700">{{ $row['jumlah_transaksi'] }}</span>
                                </td>
                                <td class="table-td text-right font-bold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($row['masuk']) }}</td>
                                <td class="table-td text-right font-bold text-red-600">{{ \App\Support\FormatHelper::rupiah($row['keluar']) }}</td>
                                <td class="table-td text-right font-bold {{ $row['selisih'] >= 0 ? 'text-slate-800' : 'text-red-700' }}">{{ \App\Support\FormatHelper::rupiah($row['selisih']) }}</td>
                                <td class="table-td text-right font-extrabold text-emerald-900">{{ \App\Support\FormatHelper::rupiah($row['saldo_akhir']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">Tidak ada transaksi arus kas pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($laporan['rekap_bulanan']->isNotEmpty())
                        <tfoot class="bg-emerald-50 font-extrabold text-emerald-950">
                            <tr>
                                <td class="px-4 py-3 text-xs uppercase">Total Periode</td>
                                <td class="px-4 py-3 text-center text-xs">{{ $laporan['transactions']->count() }}</td>
                                <td class="px-4 py-3 text-right text-sm text-emerald-800">{{ \App\Support\FormatHelper::rupiah($laporan['total_masuk']) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-red-700">{{ \App\Support\FormatHelper::rupiah($laporan['total_keluar']) }}</td>
                                <td class="px-4 py-3 text-right text-sm">{{ \App\Support\FormatHelper::rupiah($laporan['selisih']) }}</td>
                                <td class="px-4 py-3 text-right text-sm">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_akhir']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">Tanggal</th>
                            <th class="table-th">Kode</th>
                            <th class="table-th">Sumber / Kategori</th>
                            <th class="table-th">Uraian</th>
                            <th class="table-th text-center">Status</th>
                            <th class="table-th text-right">Masuk</th>
                            <th class="table-th text-right">Keluar</th>
                            <th class="table-th text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr class="bg-slate-50/70 font-semibold text-slate-700">
                            <td class="table-td text-xs" colspan="7">Saldo Awal sebelum {{ \Carbon\Carbon::parse($filters['tanggal_dari'])->format('d/m/Y') }}</td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_awal']) }}</td>
                        </tr>
                        @forelse ($laporan['transactions'] as $row)
                            @php
                                $statusBadge = match ($row['status']) {
                                    'dibatalkan' => 'border-red-200 bg-red-100 text-red-800',
                                    'pengajuan_batal' => 'border-amber-200 bg-amber-100 text-amber-800',
                                    default => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50 {{ $row['status'] === 'dibatalkan' ? 'opacity-65' : '' }}">
                                <td class="table-td text-xs text-slate-600 whitespace-nowrap">{{ $row['tanggal']->format('d/m/Y') }}</td>
                                <td class="table-td font-mono text-xs whitespace-nowrap">
                                    @if ($row['kode_url'])
                                        <a href="{{ route('pembayaran.show', $row['kode_url']) }}" class="font-bold text-emerald-800 hover:underline">{{ $row['kode'] }}</a>
                                    @else
                                        <span class="font-bold text-slate-800">{{ $row['kode'] }}</span>
                                    @endif
                                </td>
                                <td class="table-td">
                                    <p class="text-xs font-bold text-slate-900">{{ $row['sumber'] }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $row['kategori'] }}</p>
                                </td>
                                <td class="table-td max-w-xs text-xs text-slate-700">{{ $row['uraian'] }}</td>
                                <td class="table-td text-center">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase {{ $statusBadge }}">
                                        {{ str_replace('_', ' ', $row['status']) }}
                                    </span>
                                </td>
                                <td class="table-td text-right text-xs font-bold whitespace-nowrap {{ $row['masuk'] > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                    {{ $row['masuk'] > 0 ? \App\Support\FormatHelper::rupiah($row['masuk']) : '-' }}
                                </td>
                                <td class="table-td text-right text-xs font-bold whitespace-nowrap {{ $row['keluar'] > 0 ? 'text-red-600' : 'text-slate-400' }}">
                                    {{ $row['keluar'] > 0 ? \App\Support\FormatHelper::rupiah($row['keluar']) : '-' }}
                                </td>
                                <td class="table-td text-right text-xs font-extrabold whitespace-nowrap text-slate-900">
                                    {{ \App\Support\FormatHelper::rupiah($row['saldo_berjalan']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">Tidak ada transaksi arus kas pada periode &amp; filter yang dipilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-emerald-50 font-extrabold text-emerald-950">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-right text-xs uppercase">Total &amp; Saldo Akhir Periode</td>
                            <td class="px-4 py-3 text-right text-sm text-emerald-800 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($laporan['total_masuk']) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-red-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($laporan['total_keluar']) }}</td>
                            <td class="px-4 py-3 text-right text-sm whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_akhir']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>

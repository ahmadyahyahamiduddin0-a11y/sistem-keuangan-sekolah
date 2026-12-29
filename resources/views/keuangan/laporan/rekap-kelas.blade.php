<x-app-layout>
    <x-slot name="title">Rekap Pembayaran & Tunggakan per Kelas</x-slot>
    <x-slot name="header">Laporan &middot; Rekap per Kelas</x-slot>

    {{-- Header & Export Buttons --}}
    <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Rekap Pembayaran &amp; Tunggakan per Kelas</h1>
            <p class="mt-1 text-sm text-slate-600">Pantau total tagihan, realisasi pembayaran, dan sisa tunggakan siswa berdasarkan rombongan belajar.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('laporan.rekap-kelas.pdf', request()->query()) }}" target="_blank" class="btn-primary py-2 text-xs">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                Ekspor PDF (Siap Cetak)
            </a>
            <a href="{{ route('laporan.rekap-kelas.csv', request()->query()) }}" class="btn-secondary py-2 text-xs">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Ekspor Excel / CSV
            </a>
        </div>
    </div>

    {{-- Tabs Navigasi Laporan --}}
    <div class="mb-5 flex gap-2 border-b border-slate-200">
        <a href="{{ route('laporan.arus-kas') }}" class="border-b-2 border-transparent px-4 py-2.5 text-sm font-bold text-slate-500 hover:text-slate-800">
            Arus Kas Harian &amp; Bulanan
        </a>
        <a href="{{ route('laporan.rekap-kelas') }}" class="border-b-2 border-emerald-700 px-4 py-2.5 text-sm font-bold text-emerald-800">
            Rekap Pembayaran &amp; Tunggakan per Kelas
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('laporan.rekap-kelas') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-3">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Pembayaran Dari</label>
                <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] }}" class="form-input">
            </div>
            <div class="md:col-span-3">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Pembayaran Sampai</label>
                <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] }}" class="form-input">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Kelas</label>
                <select name="kelas_id" class="form-input">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $kelas)
                        <option value="{{ $kelas->id }}" {{ $filters['kelas_id'] === $kelas->id ? 'selected' : '' }}>
                            {{ $kelas->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-500">Status Tagihan</label>
                <select name="status" class="form-input">
                    <option value="semua" {{ $filters['status'] === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="menunggak" {{ $filters['status'] === 'menunggak' ? 'selected' : '' }}>Menunggak (Belum + Cicil)</option>
                    <option value="belum" {{ $filters['status'] === 'belum' ? 'selected' : '' }}>Belum Bayar</option>
                    <option value="cicil" {{ $filters['status'] === 'cicil' ? 'selected' : '' }}>Cicil</option>
                    <option value="lunas" {{ $filters['status'] === 'lunas' ? 'selected' : '' }}>Lunas</option>
                </select>
            </div>
            <div class="flex items-end gap-2 md:col-span-2">
                <button type="submit" class="btn-primary flex-1">Tampilkan</button>
                <a href="{{ route('laporan.rekap-kelas') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    {{-- Summary Strip --}}
    @php $t = $laporan['totals']; @endphp
    <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Tagihan</p>
            <p class="mt-1 text-xl font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($t['total_tagihan']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($t['jumlah_siswa'], 0, ',', '.') }} siswa aktif</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Terbayar (Kumulatif)</p>
            <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($t['total_terbayar']) }}</p>
            <p class="mt-0.5 text-xs font-semibold text-emerald-700">{{ number_format($t['persen_lunas'], 1, ',', '.') }}% terealisasi</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Pembayaran Periode Filter</p>
            <p class="mt-1 text-xl font-extrabold text-sky-700">{{ \App\Support\FormatHelper::rupiah($t['pembayaran_periode']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ \Carbon\Carbon::parse($filters['tanggal_dari'])->format('d/m/y') }} – {{ \Carbon\Carbon::parse($filters['tanggal_sampai'])->format('d/m/y') }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Tunggakan</p>
            <p class="mt-1 text-xl font-extrabold text-amber-700">{{ \App\Support\FormatHelper::rupiah($t['total_tunggakan']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $t['tagihan_belum'] + $t['tagihan_cicil'] }} tagihan belum lunas</p>
        </div>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">Kelas</th>
                        <th class="table-th text-center">Siswa</th>
                        <th class="table-th text-center">Status Tagihan<br><span class="text-[10px] font-normal text-slate-400">L / C / B</span></th>
                        <th class="table-th text-right">Total Tagihan</th>
                        <th class="table-th text-right">Total Terbayar</th>
                        <th class="table-th text-right">Bayar Periode</th>
                        <th class="table-th text-right">Tunggakan</th>
                        <th class="table-th w-40">Realisasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($laporan['rows'] as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="table-td">
                                <p class="font-bold text-slate-900">{{ $row['nama_kelas'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $row['jurusan'] }} &middot; TA {{ $row['tahun_ajaran'] }}</p>
                            </td>
                            <td class="table-td text-center font-bold text-slate-700">{{ $row['jumlah_siswa'] }}</td>
                            <td class="table-td text-center whitespace-nowrap">
                                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[11px] font-bold text-emerald-800" title="Lunas">{{ $row['tagihan_lunas'] }}</span>
                                <span class="rounded bg-sky-100 px-1.5 py-0.5 text-[11px] font-bold text-sky-800" title="Cicil">{{ $row['tagihan_cicil'] }}</span>
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-bold text-amber-800" title="Belum Bayar">{{ $row['tagihan_belum'] }}</span>
                            </td>
                            <td class="table-td text-right text-xs font-semibold text-slate-800 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($row['total_tagihan']) }}</td>
                            <td class="table-td text-right text-xs font-bold text-emerald-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($row['total_terbayar']) }}</td>
                            <td class="table-td text-right text-xs font-bold text-sky-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($row['pembayaran_periode']) }}</td>
                            <td class="table-td text-right text-xs font-extrabold text-amber-700 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($row['total_tunggakan']) }}</td>
                            <td class="table-td">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $row['persen_lunas'] >= 80 ? 'bg-emerald-600' : ($row['persen_lunas'] >= 50 ? 'bg-sky-600' : 'bg-amber-500') }}" style="width: {{ $row['persen_lunas'] }}%"></div>
                                    </div>
                                    <span class="w-10 text-right text-[11px] font-bold text-slate-700">{{ number_format($row['persen_lunas'], 0) }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">Belum ada data kelas yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($laporan['rows']->isNotEmpty())
                    <tfoot class="bg-emerald-50 font-extrabold text-emerald-950">
                        <tr>
                            <td class="px-4 py-3 text-xs uppercase">Total Keseluruhan</td>
                            <td class="px-4 py-3 text-center text-xs">{{ $t['jumlah_siswa'] }}</td>
                            <td class="px-4 py-3 text-center text-[11px]">{{ $t['tagihan_lunas'] }} / {{ $t['tagihan_cicil'] }} / {{ $t['tagihan_belum'] }}</td>
                            <td class="px-4 py-3 text-right text-xs whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t['total_tagihan']) }}</td>
                            <td class="px-4 py-3 text-right text-xs text-emerald-800 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t['total_terbayar']) }}</td>
                            <td class="px-4 py-3 text-right text-xs text-sky-800 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t['pembayaran_periode']) }}</td>
                            <td class="px-4 py-3 text-right text-xs text-amber-800 whitespace-nowrap">{{ \App\Support\FormatHelper::rupiah($t['total_tunggakan']) }}</td>
                            <td class="px-4 py-3 text-right text-xs">{{ number_format($t['persen_lunas'], 1, ',', '.') }}%</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</x-app-layout>

@php
    $kodeUrl = $kuitansi['kode_url'];
    $status = $kuitansi['status_pembatalan'];
    $statusBadge = match ($status) {
        'dibatalkan' => 'border-red-300 bg-red-100 text-red-800',
        'pengajuan_batal' => 'border-amber-300 bg-amber-100 text-amber-800',
        default => 'border-emerald-300 bg-emerald-100 text-emerald-800',
    };
@endphp

<x-app-layout>
    <x-slot name="title">Kuitansi {{ $kuitansi['kode_kuitansi'] }}</x-slot>
    <x-slot name="header">Portal Siswa &middot; Detail Kuitansi</x-slot>

    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <a href="{{ route('portal.siswa.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-emerald-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Tagihan &amp; Pembayaran Saya
        </a>

        <div class="flex gap-2">
            <a href="{{ route('portal.siswa.kuitansi.pdf', $kodeUrl) }}" target="_blank" class="btn-primary py-2 text-xs">
                Lihat Kuitansi PDF (A5)
            </a>
            <a href="{{ route('portal.siswa.kuitansi.pdf', ['kodeUrl' => $kodeUrl, 'download' => 1]) }}" class="btn-secondary py-2 text-xs">
                Unduh PDF
            </a>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="theme-banner px-6 py-5 text-white">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-white/75">Bukti Pembayaran Siswa</p>
                    <h1 class="mt-1 font-mono text-2xl font-extrabold">{{ $kuitansi['kode_kuitansi'] }}</h1>
                </div>
                <span class="inline-flex w-fit rounded-full border px-3 py-1 text-xs font-extrabold uppercase {{ $statusBadge }}">
                    {{ $status === 'pengajuan_batal' ? 'Menunggu Pembatalan' : ($status === 'dibatalkan' ? 'Dibatalkan' : 'Sah / Aktif') }}
                </span>
            </div>
        </div>

        <div class="p-6">
            <div class="mb-6 grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-bold uppercase text-slate-500">Siswa</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $siswa->nama_lengkap }}</p>
                    <p class="font-mono text-xs text-slate-600">NIS: {{ $siswa->nis }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase text-slate-500">Kelas</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $siswa->kelas?->nama_kelas ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase text-slate-500">Tanggal &amp; Metode</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $kuitansi['tanggal_bayar']->translatedFormat('d F Y') }}</p>
                    <p class="text-xs font-semibold uppercase text-emerald-700">{{ $kuitansi['metode'] }}</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th w-12">No</th>
                            <th class="table-th">Pos Pembayaran</th>
                            <th class="table-th">Periode</th>
                            <th class="table-th text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($kuitansi['items'] as $idx => $item)
                            @php
                                $tagihan = $item->tagihanSiswa;
                                $periode = $tagihan?->bulan
                                    ? \App\Support\FormatHelper::namaBulan($tagihan->bulan) . ' ' . $tagihan->tahun
                                    : 'Bebas (' . ($tagihan?->tahun ?? '-') . ')';
                            @endphp
                            <tr>
                                <td class="table-td text-slate-500">{{ $idx + 1 }}</td>
                                <td class="table-td font-bold text-slate-900">{{ $tagihan?->posPembayaran?->nama_pos ?? '-' }}</td>
                                <td class="table-td text-slate-700">{{ $periode }}</td>
                                <td class="table-td text-right font-extrabold {{ $status === 'dibatalkan' ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                    {{ \App\Support\FormatHelper::rupiah($item->nominal_bayar) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-emerald-50">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-right text-xs font-extrabold uppercase text-emerald-950">Total Pembayaran</td>
                            <td class="px-4 py-3 text-right text-lg font-extrabold text-emerald-900">{{ \App\Support\FormatHelper::rupiah($kuitansi['total_nominal']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                <p class="text-[11px] font-bold uppercase text-emerald-800">Terbilang</p>
                <p class="mt-1 text-sm font-bold italic text-emerald-950">"{{ \App\Support\FormatHelper::terbilang($kuitansi['total_nominal']) }}"</p>
            </div>
        </div>
    </div>
</x-app-layout>

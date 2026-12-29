@php
    $user = auth()->user();
    $canAjukanBatal = $user->hasAnyRole(['super_admin', 'tata_usaha', 'bendahara']);
    $canApproveBatal = $user->hasRole('bendahara');
    $canKasir = $user->hasAnyRole(['super_admin', 'tata_usaha', 'bendahara']);
    $kodeUrl = $kuitansi['kode_url'];
    $siswa = $kuitansi['siswa'];
    $status = $kuitansi['status_pembatalan'];

    $statusBadge = match ($status) {
        'dibatalkan' => 'border-red-300 bg-red-100 text-red-800',
        'pengajuan_batal' => 'border-amber-300 bg-amber-100 text-amber-800',
        default => 'border-emerald-300 bg-emerald-100 text-emerald-800',
    };
    $statusLabel = match ($status) {
        'dibatalkan' => 'Dibatalkan',
        'pengajuan_batal' => 'Menunggu Persetujuan Batal',
        default => 'Aktif / Sah',
    };
@endphp

<x-app-layout>
    <x-slot name="title">Kuitansi {{ $kuitansi['kode_kuitansi'] }}</x-slot>
    <x-slot name="header">Keuangan &middot; Detail Kuitansi</x-slot>

    <div x-data="{ cancelModalOpen: false }">
        {{-- Top Action Bar --}}
        <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('pembayaran.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-emerald-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Riwayat Transaksi
                </a>
                @if ($canKasir && $siswa)
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('kasir.siswa', $siswa) }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                        Kembali ke Kasir {{ $siswa->nama_lengkap }}
                    </a>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pembayaran.pdf', $kodeUrl) }}" target="_blank" class="btn-primary py-2 text-xs">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    Cetak Kuitansi PDF (A5)
                </a>
                <a href="{{ route('pembayaran.pdf', ['kodeUrl' => $kodeUrl, 'download' => 1]) }}" class="btn-secondary py-2 text-xs">
                    Unduh PDF
                </a>
                @if ($status !== 'dibatalkan' && $canAjukanBatal)
                    <form method="POST" action="{{ route('pembayaran.kirim-wa', $kodeUrl) }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-900 transition hover:bg-emerald-100"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                            </svg>
                            Kirim Kuitansi WA
                        </button>
                    </form>
                @endif
                @if ($status === 'aktif' && $canAjukanBatal)
                    <button
                        type="button"
                        @click="cancelModalOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 transition hover:bg-amber-100"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        Ajukan Pembatalan
                    </button>
                @endif
            </div>
        </div>

        {{-- Cancellation Status Banner --}}
        @if ($status === 'pengajuan_batal')
            <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-5">
                <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                    <div>
                        <p class="text-sm font-extrabold text-amber-950">Pengajuan Pembatalan Sedang Menunggu Persetujuan Bendahara</p>
                        <p class="mt-1 text-xs text-amber-900">
                            Diajukan oleh <strong>{{ $kuitansi['pengaju_batal']?->name ?? '-' }}</strong>
                            @if ($kuitansi['diajukan_at'])
                                pada {{ $kuitansi['diajukan_at']->format('d/m/Y H:i') }}
                            @endif
                        </p>
                        <p class="mt-2 rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs text-slate-800">
                            <strong>Alasan:</strong> {{ $kuitansi['alasan_pembatalan'] ?? '-' }}
                        </p>
                    </div>

                    @if ($canApproveBatal)
                        <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                            <form method="POST" action="{{ route('pembayaran.tolak-batal', $kodeUrl) }}" onsubmit="return confirm('Tolak pengajuan pembatalan ini? Transaksi akan kembali berstatus aktif.')">
                                @csrf
                                <button type="submit" class="btn-secondary w-full py-2 text-xs">Tolak Pengajuan</button>
                            </form>
                            <form method="POST" action="{{ route('pembayaran.setujui-batal', $kodeUrl) }}" onsubmit="return confirm('Setujui pembatalan kuitansi {{ $kuitansi['kode_kuitansi'] }}? Saldo tagihan siswa akan otomatis dikembalikan.')">
                                @csrf
                                <button type="submit" class="btn-danger w-full py-2 text-xs">Setujui Pembatalan</button>
                            </form>
                        </div>
                    @else
                        <span class="inline-flex shrink-0 items-center rounded-lg border border-amber-300 bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-900">
                            Menunggu Bendahara
                        </span>
                    @endif
                </div>
            </div>
        @elseif ($status === 'dibatalkan')
            <div class="mb-5 rounded-xl border border-red-300 bg-red-50 p-5">
                <p class="text-sm font-extrabold text-red-900">Transaksi Telah Dibatalkan</p>
                <p class="mt-1 text-xs text-red-800">
                    Diajukan oleh <strong>{{ $kuitansi['pengaju_batal']?->name ?? '-' }}</strong>
                    @if ($kuitansi['diajukan_at']) ({{ $kuitansi['diajukan_at']->format('d/m/Y H:i') }}) @endif
                    &middot; Disetujui oleh <strong>{{ $kuitansi['penyetuju_batal']?->name ?? '-' }}</strong>
                    @if ($kuitansi['disetujui_at']) ({{ $kuitansi['disetujui_at']->format('d/m/Y H:i') }}) @endif
                </p>
                @if ($kuitansi['alasan_pembatalan'])
                    <p class="mt-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs text-slate-800">
                        <strong>Alasan Pembatalan:</strong> {{ $kuitansi['alasan_pembatalan'] }}
                    </p>
                @endif
            </div>
        @endif

        {{-- Receipt Card --}}
        <div class="card overflow-hidden">
            <div class="border-b border-slate-200 bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 px-6 py-5 text-white">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Kuitansi Pembayaran Siswa</p>
                        <h1 class="mt-1 font-mono text-2xl font-extrabold tracking-tight">{{ $kuitansi['kode_kuitansi'] }}</h1>
                    </div>
                    <span class="inline-flex w-fit rounded-full border px-3.5 py-1 text-xs font-extrabold {{ $statusBadge }}">
                        {{ $statusLabel }}
                    </span>
                </div>
            </div>

            <div class="p-6">
                {{-- Metadata Grid --}}
                <div class="mb-6 grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Siswa</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $siswa?->nama_lengkap ?? '-' }}</p>
                        <p class="font-mono text-xs text-slate-600">NIS: {{ $siswa?->nis ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Kelas / Tahun Ajaran</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $siswa?->kelas?->nama_kelas ?? '-' }}</p>
                        <p class="text-xs text-slate-600">{{ $siswa?->kelas?->tahunAjaran?->nama_tahun ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tanggal &amp; Metode</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $kuitansi['tanggal_bayar']->translatedFormat('d F Y') }}</p>
                        <p class="text-xs font-semibold uppercase text-emerald-700">{{ $kuitansi['metode'] }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Petugas Kasir</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $kuitansi['petugas']?->name ?? '-' }}</p>
                        <p class="text-xs text-slate-600">{{ $kuitansi['first']->created_at?->format('d/m/Y H:i') }}</p>
                    </div>
                </div>

                {{-- Item Breakdown Table --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="table-th w-12">No</th>
                                <th class="table-th">Pos Pembayaran</th>
                                <th class="table-th">Periode</th>
                                <th class="table-th text-center">Status Tagihan</th>
                                <th class="table-th text-right">Nominal Dibayar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($kuitansi['items'] as $idx => $item)
                                @php
                                    $tagihan = $item->tagihanSiswa;
                                    $pos = $tagihan?->posPembayaran;
                                    $periode = $tagihan?->bulan
                                        ? \App\Support\FormatHelper::namaBulan($tagihan->bulan) . ' ' . $tagihan->tahun
                                        : 'Bebas (' . ($tagihan?->tahun ?? '-') . ')';
                                    $tagihanBadge = match ($tagihan?->status) {
                                        'lunas' => 'bg-emerald-100 text-emerald-800',
                                        'cicil' => 'bg-sky-100 text-sky-800',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="table-td font-medium text-slate-500">{{ $idx + 1 }}</td>
                                    <td class="table-td font-bold text-slate-900">{{ $pos?->nama_pos ?? '-' }}</td>
                                    <td class="table-td text-slate-700">{{ $periode }}</td>
                                    <td class="table-td text-center">
                                        @if ($tagihan)
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $tagihanBadge }}">
                                                {{ $tagihan->status }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="table-td text-right font-extrabold {{ $status === 'dibatalkan' ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                        {{ \App\Support\FormatHelper::rupiah($item->nominal_bayar) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-emerald-50">
                            <tr>
                                <td colspan="4" class="px-4 py-3.5 text-right text-sm font-extrabold uppercase text-emerald-950">Total Pembayaran</td>
                                <td class="px-4 py-3.5 text-right text-lg font-extrabold {{ $status === 'dibatalkan' ? 'line-through text-slate-400' : 'text-emerald-900' }}">
                                    {{ \App\Support\FormatHelper::rupiah($kuitansi['total_nominal']) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Terbilang & Keterangan --}}
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Terbilang</p>
                        <p class="mt-1 text-sm font-bold italic text-emerald-950">
                            "{{ \App\Support\FormatHelper::terbilang($kuitansi['total_nominal']) }}"
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Keterangan</p>
                        <p class="mt-1 text-sm text-slate-800">{{ $kuitansi['keterangan'] ?: '— Tidak ada keterangan tambahan —' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Ajukan Pembatalan --}}
        @if ($status === 'aktif' && $canAjukanBatal)
            <div
                x-show="cancelModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                @keydown.escape.window="cancelModalOpen = false"
            >
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="cancelModalOpen = false"></div>
                <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl">
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h3 class="text-base font-bold text-slate-900">Ajukan Pembatalan Transaksi</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            No. Kuitansi: <span class="font-mono font-bold text-slate-800">{{ $kuitansi['kode_kuitansi'] }}</span>
                        </p>
                    </div>

                    <form method="POST" action="{{ route('pembayaran.ajukan-batal', $kodeUrl) }}" class="p-6">
                        @csrf
                        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                            Demi keamanan audit, transaksi tidak dihapus permanen. Pengajuan ini akan diteruskan ke <strong>Bendahara</strong> untuk persetujuan pembatalan.
                        </div>

                        <div>
                            <label class="form-label text-xs">Alasan Pembatalan <span class="text-red-600">*</span></label>
                            <textarea
                                name="alasan_pembatalan"
                                rows="3"
                                required
                                minlength="5"
                                maxlength="500"
                                placeholder="Contoh: Salah memilih bulan SPP atau salah nominal cicilan..."
                                class="form-input text-sm"
                            ></textarea>
                            @error('alasan_pembatalan')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="mt-5 flex justify-end gap-2">
                            <button type="button" @click="cancelModalOpen = false" class="btn-secondary py-2 text-xs">Tutup</button>
                            <button type="submit" class="btn-danger py-2 text-xs">Kirim Pengajuan Pembatalan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

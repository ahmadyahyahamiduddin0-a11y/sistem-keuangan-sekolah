@php
    $user = auth()->user();
    $canAjukanBatal = $user->hasAnyRole(['super_admin', 'tata_usaha', 'bendahara']);
    $canApproveBatal = $user->hasRole('bendahara');
    $canKasir = $user->hasAnyRole(['super_admin', 'tata_usaha', 'bendahara']);
@endphp

<x-app-layout>
    <x-slot name="title">Riwayat Transaksi Pembayaran</x-slot>
    <x-slot name="header">Keuangan &middot; Riwayat Transaksi Pembayaran</x-slot>

    <div
        x-data="{
            cancelModalOpen: false,
            cancelAction: '',
            cancelKode: '',
            cancelAlasan: '',
            openCancelModal(action, kode) {
                this.cancelAction = action;
                this.cancelKode = kode;
                this.cancelAlasan = '';
                this.cancelModalOpen = true;
            },
            closeCancelModal() {
                this.cancelModalOpen = false;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Riwayat Transaksi Pembayaran</h1>
                <p class="mt-1 text-sm text-slate-600">Daftar seluruh kuitansi pembayaran siswa, cetak ulang PDF A5, dan alur persetujuan pembatalan transaksi.</p>
            </div>
            @if ($canKasir)
                <a href="{{ route('kasir.index') }}" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Buka Kasir Pembayaran
                </a>
            @endif
        </div>

        {{-- Alert Antrean Pembatalan --}}
        @if ($pengajuanBatalCount > 0)
            <div class="mb-5 flex flex-col justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 sm:flex-row sm:items-center">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-200 text-amber-800">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-950">
                            {{ $pengajuanBatalCount }} Pengajuan Pembatalan Menunggu Persetujuan
                        </p>
                        <p class="text-xs text-amber-800">
                            @if ($canApproveBatal)
                                Sebagai Bendahara, Anda dapat meninjau lalu menyetujui atau menolak pengajuan pembatalan tersebut.
                            @else
                                Pengajuan pembatalan hanya dapat disetujui atau ditolak oleh role <strong>Bendahara</strong>.
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('pembayaran.index', ['status_pembatalan' => 'pengajuan_batal']) }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-amber-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-amber-700">
                    Tampilkan Antrean
                </a>
            </div>
        @endif

        {{-- Summary Strip --}}
        <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Total Kuitansi (Filter Saat Ini)</p>
                <p class="mt-1 text-xl font-extrabold text-slate-900">{{ number_format($kuitansiPaginator->total(), 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Total Nominal Aktif</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($totalNominalAktif) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Pengajuan Batal Menunggu</p>
                <p class="mt-1 text-xl font-extrabold {{ $pengajuanBatalCount > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ number_format($pengajuanBatalCount, 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('pembayaran.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-3">
                    <input type="text" name="q" value="{{ $search }}" placeholder="No. Kuitansi / NIS / Nama..." class="form-input">
                </div>
                <div class="md:col-span-2">
                    <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" class="form-input" title="Dari tanggal">
                </div>
                <div class="md:col-span-2">
                    <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}" class="form-input" title="Sampai tanggal">
                </div>
                <div class="md:col-span-1">
                    <select name="metode" class="form-input px-2">
                        <option value="">Metode</option>
                        <option value="tunai" {{ $metode === 'tunai' ? 'selected' : '' }}>Tunai</option>
                        <option value="transfer" {{ $metode === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="status_pembatalan" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $statusBatal === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="pengajuan_batal" {{ $statusBatal === 'pengajuan_batal' ? 'selected' : '' }}>Pengajuan Batal</option>
                        <option value="dibatalkan" {{ $statusBatal === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div class="flex gap-2 md:col-span-2">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    <a href="{{ route('pembayaran.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- Table Card --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">No. Kuitansi</th>
                            <th class="table-th">Tanggal</th>
                            <th class="table-th">Siswa</th>
                            <th class="table-th text-center">Item</th>
                            <th class="table-th">Metode</th>
                            <th class="table-th text-right">Total Bayar</th>
                            <th class="table-th">Petugas</th>
                            <th class="table-th text-center">Status</th>
                            <th class="table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($kuitansiPaginator as $row)
                            @php
                                $kodeUrl = str_replace('/', '-', $row->kode_kuitansi);
                                $siswa = $siswaMap->get($row->siswa_id);
                                $petugas = $userMap->get($row->user_id);
                                $tanggal = \Carbon\Carbon::parse($row->tanggal_bayar);
                                $badgeClass = match ($row->status_pembatalan) {
                                    'dibatalkan' => 'border-red-200 bg-red-100 text-red-800',
                                    'pengajuan_batal' => 'border-amber-200 bg-amber-100 text-amber-800',
                                    default => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                };
                                $badgeLabel = match ($row->status_pembatalan) {
                                    'dibatalkan' => 'Dibatalkan',
                                    'pengajuan_batal' => 'Pengajuan Batal',
                                    default => 'Aktif',
                                };
                            @endphp
                            <tr class="hover:bg-emerald-50/30 {{ $row->status_pembatalan === 'dibatalkan' ? 'opacity-70' : '' }}">
                                <td class="table-td">
                                    <a href="{{ route('pembayaran.show', $kodeUrl) }}" class="font-mono text-xs font-extrabold text-emerald-800 hover:underline">
                                        {{ $row->kode_kuitansi }}
                                    </a>
                                </td>
                                <td class="table-td text-xs text-slate-600">{{ $tanggal->format('d/m/Y') }}</td>
                                <td class="table-td">
                                    <p class="font-bold text-slate-900">{{ $siswa?->nama_lengkap ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">
                                        <span class="font-mono">{{ $siswa?->nis ?? '-' }}</span>
                                        &middot; {{ $siswa?->kelas?->nama_kelas ?? '-' }}
                                    </p>
                                </td>
                                <td class="table-td text-center">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">{{ $row->jumlah_item }}</span>
                                </td>
                                <td class="table-td text-xs font-semibold uppercase text-slate-600">{{ $row->metode }}</td>
                                <td class="table-td text-right font-extrabold {{ $row->status_pembatalan === 'dibatalkan' ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                    {{ \App\Support\FormatHelper::rupiah($row->total_nominal) }}
                                </td>
                                <td class="table-td text-xs text-slate-600">{{ $petugas?->name ?? '-' }}</td>
                                <td class="table-td text-center">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                </td>
                                <td class="table-td text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('pembayaran.show', $kodeUrl) }}" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                            Detail
                                        </a>
                                        <a href="{{ route('pembayaran.pdf', $kodeUrl) }}" target="_blank" class="rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-800">
                                            PDF A5
                                        </a>
                                        @if ($row->status_pembatalan !== 'dibatalkan' && $canAjukanBatal)
                                            <form method="POST" action="{{ route('pembayaran.kirim-wa', $kodeUrl) }}">
                                                @csrf
                                                <button type="submit" class="rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100" title="Kirim Kuitansi WA ke wali siswa">
                                                    Kirim Kuitansi WA
                                                </button>
                                            </form>
                                        @endif
                                        @if ($row->status_pembatalan === 'aktif' && $canAjukanBatal)
                                            <button
                                                type="button"
                                                @click="openCancelModal(@js(route('pembayaran.ajukan-batal', $kodeUrl)), @js($row->kode_kuitansi))"
                                                class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100"
                                            >
                                                Ajukan Batal
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada transaksi pembayaran.</p>
                                    <p class="mt-1 text-xs text-slate-500">Mulai catat pembayaran siswa melalui halaman <strong>Kasir Pembayaran</strong>.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kuitansiPaginator->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $kuitansiPaginator->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Ajukan Pembatalan --}}
        <div
            x-show="cancelModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeCancelModal()"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="closeCancelModal()"></div>
            <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">Ajukan Pembatalan Transaksi</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        No. Kuitansi: <span class="font-mono font-bold text-slate-800" x-text="cancelKode"></span>
                    </p>
                </div>

                <form method="POST" :action="cancelAction" class="p-6">
                    @csrf
                    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        Transaksi tidak dapat dihapus permanen. Pengajuan ini akan dikirim ke <strong>Bendahara</strong> untuk ditinjau dan disetujui.
                    </div>

                    <div>
                        <label class="form-label text-xs">Alasan Pembatalan <span class="text-red-600">*</span></label>
                        <textarea
                            name="alasan_pembatalan"
                            x-model="cancelAlasan"
                            rows="3"
                            required
                            minlength="5"
                            maxlength="500"
                            placeholder="Jelaskan alasan pembatalan transaksi (mis: salah pilih bulan atau salah input nominal)..."
                            class="form-input text-sm"
                        ></textarea>
                    </div>

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" @click="closeCancelModal()" class="btn-secondary py-2 text-xs">Batal</button>
                        <button type="submit" class="btn-danger py-2 text-xs">Kirim Pengajuan Pembatalan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

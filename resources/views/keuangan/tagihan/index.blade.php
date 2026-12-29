@php
    $canGenerate = auth()->user()->hasAnyRole(['super_admin', 'bendahara']);
@endphp

<x-app-layout>
    <x-slot name="title">Daftar Tagihan Siswa</x-slot>
    <x-slot name="header">Keuangan &middot; Daftar Tagihan Siswa</x-slot>

    {{-- Page Header --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Daftar Tagihan Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Pantau tagihan SPP bulanan dan tagihan bebas yang telah digenerate untuk seluruh siswa.</p>
        </div>
        @if ($canGenerate)
            <a href="{{ route('tagihan-massal.create') }}" class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Generate Tagihan Massal
            </a>
        @endif
    </div>

    {{-- Summary Strip --}}
    <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Tagihan</p>
            <p class="mt-1 text-lg font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($summary['total_tagihan']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Total Terbayar</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($summary['total_terbayar']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Tagihan Belum Dibayar</p>
            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($summary['jumlah_belum'], 0, ',', '.') }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold text-slate-500">Tagihan Lunas</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-700">{{ number_format($summary['jumlah_lunas'], 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('tagihan.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-3">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIS / nama siswa..." class="form-input">
            </div>
            <div class="md:col-span-2">
                <select name="kelas_id" class="form-input">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ (string) $kelasId === (string) $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="pos_pembayaran_id" class="form-input">
                    <option value="">Semua Pos</option>
                    @foreach ($posList as $p)
                        <option value="{{ $p->id }}" {{ (string) $posId === (string) $p->id ? 'selected' : '' }}>{{ $p->nama_pos }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="bulan" class="form-input">
                    <option value="">Semua Bulan</option>
                    @foreach (\App\Support\FormatHelper::NAMA_BULAN as $num => $label)
                        <option value="{{ $num }}" {{ (string) $bulan === (string) $num ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-1">
                <select name="status" class="form-input">
                    <option value="">Status</option>
                    <option value="belum" {{ $status === 'belum' ? 'selected' : '' }}>Belum</option>
                    <option value="cicil" {{ $status === 'cicil' ? 'selected' : '' }}>Cicil</option>
                    <option value="lunas" {{ $status === 'lunas' ? 'selected' : '' }}>Lunas</option>
                </select>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                <a href="{{ route('tagihan.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    {{-- Table Card --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th w-14">No</th>
                        <th class="table-th">Siswa</th>
                        <th class="table-th">Kelas</th>
                        <th class="table-th">Pos Pembayaran</th>
                        <th class="table-th">Periode</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-right">Terbayar</th>
                        <th class="table-th text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($tagihan as $index => $item)
                        <tr class="hover:bg-emerald-50/40">
                            <td class="table-td font-medium text-slate-500">{{ $tagihan->firstItem() + $index }}</td>
                            <td class="table-td">
                                <p class="font-bold text-slate-900">{{ $item->siswa?->nama_lengkap ?? '-' }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $item->siswa?->nis ?? '-' }}</p>
                            </td>
                            <td class="table-td text-slate-700">{{ $item->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                            <td class="table-td font-semibold text-slate-800">{{ $item->posPembayaran?->nama_pos ?? '-' }}</td>
                            <td class="table-td text-slate-700">
                                @if ($item->bulan)
                                    {{ \App\Support\FormatHelper::namaBulan($item->bulan) }} {{ $item->tahun }}
                                @else
                                    Bebas ({{ $item->tahun }})
                                @endif
                            </td>
                            <td class="table-td text-right font-bold text-slate-900">{{ \App\Support\FormatHelper::rupiah($item->nominal_tagihan) }}</td>
                            <td class="table-td text-right font-semibold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($item->total_terbayar) }}</td>
                            <td class="table-td text-center">
                                @php
                                    $badgeClass = match ($item->status) {
                                        'lunas' => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                        'cicil' => 'border-sky-200 bg-sky-100 text-sky-800',
                                        default => 'border-amber-200 bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize {{ $badgeClass }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada tagihan siswa.</p>
                                <p class="mt-1 text-xs text-slate-500">Gunakan fitur <strong>Generate Tagihan Massal</strong> untuk membuat tagihan SPP 12 bulan atau tagihan bebas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tagihan->hasPages())
            <div class="border-t border-slate-200 px-5 py-3.5">
                {{ $tagihan->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

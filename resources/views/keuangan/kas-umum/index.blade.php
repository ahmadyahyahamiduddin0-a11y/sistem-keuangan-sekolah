@php
    $canWrite = auth()->user()->hasAnyRole(['super_admin', 'bendahara']);
@endphp

<x-app-layout>
    <x-slot name="title">Kas Umum</x-slot>
    <x-slot name="header">Keuangan &middot; Kas Umum (Non-Siswa &amp; Pengeluaran)</x-slot>

    <div
        x-data="{
            createOpen: @js($errors->any() && old('_form_mode') === 'create'),
            editOpen: @js($errors->any() && old('_form_mode') === 'edit'),
            previewOpen: false,
            previewUrl: '',
            previewIsPdf: false,
            previewTitle: '',
            createTipe: @js(old('tipe', 'masuk')),
            editData: {
                id: @js(old('_edit_id')),
                action: @js(old('_edit_action', '')),
                kode: '',
                tipe: 'masuk',
                kategori: @js(old('kategori', '')),
                nominal: @js(old('nominal', '')),
                tanggal: @js(old('tanggal', now()->toDateString())),
                keterangan: @js(old('keterangan', '')),
                hasBukti: false,
            },
            kategoriMasuk: @js($kategoriMasukOptions),
            kategoriKeluar: @js($kategoriKeluarOptions),
            openCreate(tipe) {
                this.createTipe = tipe;
                this.createOpen = true;
            },
            openEdit(item) {
                this.editData = { ...item };
                this.editOpen = true;
            },
            openPreview(url, isPdf, title) {
                this.previewUrl = url;
                this.previewIsPdf = isPdf;
                this.previewTitle = title;
                this.previewOpen = true;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Buku Kas Umum</h1>
                <p class="mt-1 text-sm text-slate-600">Catat kas masuk non-siswa (Dana BOS, bantuan, komite) dan kas keluar (operasional, gaji) lengkap dengan bukti nota/transfer.</p>
            </div>

            @if ($canWrite)
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="openCreate('masuk')" class="btn-primary">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Catat Kas Masuk
                    </button>
                    <button type="button" @click="openCreate('keluar')" class="btn-danger">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                        </svg>
                        Catat Kas Keluar
                    </button>
                </div>
            @endif
        </div>

        {{-- Summary Strip --}}
        <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Total Kas Masuk (Filter)</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ \App\Support\FormatHelper::rupiah($summary['total_masuk']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Total Kas Keluar (Filter)</p>
                <p class="mt-1 text-xl font-extrabold text-red-600">{{ \App\Support\FormatHelper::rupiah($summary['total_keluar']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Selisih Arus Kas Umum</p>
                <p class="mt-1 text-xl font-extrabold {{ $summary['selisih'] >= 0 ? 'text-slate-900' : 'text-red-700' }}">
                    {{ \App\Support\FormatHelper::rupiah($summary['selisih']) }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Jumlah Transaksi</p>
                <p class="mt-1 text-xl font-extrabold text-slate-900">{{ number_format($summary['jumlah_transaksi'], 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('kas-umum.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-3">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Kode / kategori / keterangan..." class="form-input">
                </div>
                <div class="md:col-span-2">
                    <select name="tipe" class="form-input">
                        <option value="">Semua Tipe</option>
                        <option value="masuk" {{ $tipe === 'masuk' ? 'selected' : '' }}>Kas Masuk</option>
                        <option value="keluar" {{ $tipe === 'keluar' ? 'selected' : '' }}>Kas Keluar</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="kategori" class="form-input">
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" class="form-input" title="Dari tanggal">
                </div>
                <div class="md:col-span-2">
                    <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}" class="form-input" title="Sampai tanggal">
                </div>
                <div class="flex gap-2 md:col-span-1">
                    <button type="submit" class="btn-primary flex-1 px-3" title="Terapkan filter">Cari</button>
                </div>
                @if ($search !== '' || $tipe || $kategori !== '' || $tanggalDari || $tanggalSampai)
                    <div class="flex justify-end md:col-span-12">
                        <a href="{{ route('kas-umum.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Reset semua filter</a>
                    </div>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">Kode</th>
                            <th class="table-th">Tanggal</th>
                            <th class="table-th text-center">Tipe</th>
                            <th class="table-th">Kategori &amp; Keterangan</th>
                            <th class="table-th text-right">Nominal</th>
                            <th class="table-th text-center">Bukti</th>
                            <th class="table-th">Petugas</th>
                            @if ($canWrite)
                                <th class="table-th text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($transaksi as $item)
                            @php
                                $isMasuk = $item->tipe === 'masuk';
                                $ext = $item->bukti_file ? strtolower(pathinfo($item->bukti_file, PATHINFO_EXTENSION)) : '';
                                $isPdf = $ext === 'pdf';
                                $editPayload = [
                                    'id' => $item->id,
                                    'action' => route('kas-umum.update', $item),
                                    'kode' => $item->kode_transaksi,
                                    'tipe' => $item->tipe,
                                    'kategori' => $item->kategori,
                                    'nominal' => (float) $item->nominal,
                                    'tanggal' => $item->tanggal->toDateString(),
                                    'keterangan' => $item->keterangan ?? '',
                                    'hasBukti' => (bool) $item->bukti_file,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="table-td font-mono text-xs font-bold text-slate-800">{{ $item->kode_transaksi }}</td>
                                <td class="table-td text-xs text-slate-600 whitespace-nowrap">{{ $item->tanggal->format('d/m/Y') }}</td>
                                <td class="table-td text-center">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $isMasuk ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-red-200 bg-red-100 text-red-800' }}">
                                        {{ $isMasuk ? 'Masuk' : 'Keluar' }}
                                    </span>
                                </td>
                                <td class="table-td max-w-sm">
                                    <p class="text-sm font-bold text-slate-900">{{ $item->kategori }}</p>
                                    <p class="truncate text-xs text-slate-500" title="{{ $item->keterangan }}">{{ $item->keterangan ?: '—' }}</p>
                                </td>
                                <td class="table-td text-right font-extrabold whitespace-nowrap {{ $isMasuk ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $isMasuk ? '+' : '-' }} {{ \App\Support\FormatHelper::rupiah($item->nominal) }}
                                </td>
                                <td class="table-td text-center">
                                    @if ($item->bukti_file)
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                @click="openPreview(@js(route('kas-umum.bukti', $item)), @js($isPdf), @js($item->kode_transaksi . ' — ' . $item->kategori))"
                                                class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100"
                                            >
                                                {{ $isPdf ? 'Lihat PDF' : 'Lihat Foto' }}
                                            </button>
                                            <a
                                                href="{{ route('kas-umum.bukti', ['kasUmum' => $item, 'download' => 1]) }}"
                                                class="rounded-md border border-slate-200 bg-white p-1 text-slate-600 hover:bg-slate-100"
                                                title="Unduh bukti"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="table-td text-xs text-slate-600">{{ $item->user?->name ?? '-' }}</td>
                                @if ($canWrite)
                                    <td class="table-td text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="openEdit(@js($editPayload))"
                                                class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('kas-umum.destroy', $item) }}" onsubmit="return confirm('Hapus transaksi {{ $item->kode_transaksi }}? Saldo kas akan otomatis menyesuaikan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canWrite ? 8 : 7 }}" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada catatan Kas Umum pada filter ini.</p>
                                    @if ($canWrite)
                                        <p class="mt-1 text-xs text-slate-500">Klik <strong>Catat Kas Masuk</strong> (mis: Dana BOS) atau <strong>Catat Kas Keluar</strong> (mis: operasional/gaji).</p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transaksi->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $transaksi->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Tambah Transaksi --}}
        @if ($canWrite)
            <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="createOpen = false">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="createOpen = false"></div>
                <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4" :class="createTipe === 'masuk' ? 'bg-emerald-50' : 'bg-red-50'">
                        <div>
                            <h3 class="text-base font-bold" :class="createTipe === 'masuk' ? 'text-emerald-950' : 'text-red-950'" x-text="createTipe === 'masuk' ? 'Catat Kas Masuk Non-Siswa' : 'Catat Kas Keluar'"></h3>
                            <p class="text-xs" :class="createTipe === 'masuk' ? 'text-emerald-700' : 'text-red-700'">Nomor transaksi dibuat otomatis oleh sistem.</p>
                        </div>
                        <button type="button" @click="createOpen = false" class="rounded-lg p-1 text-slate-500 hover:bg-white">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('kas-umum.store') }}" enctype="multipart/form-data" class="space-y-4 p-6">
                        @csrf
                        <input type="hidden" name="_form_mode" value="create">
                        <input type="hidden" name="tipe" :value="createTipe">

                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="createTipe = 'masuk'"
                                class="rounded-lg border px-3 py-2 text-xs font-bold transition"
                                :class="createTipe === 'masuk' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            >
                                Kas Masuk (Non-Siswa)
                            </button>
                            <button
                                type="button"
                                @click="createTipe = 'keluar'"
                                class="rounded-lg border px-3 py-2 text-xs font-bold transition"
                                :class="createTipe === 'keluar' ? 'border-red-600 bg-red-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            >
                                Kas Keluar
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label text-xs">Tanggal <span class="text-red-600">*</span></label>
                                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="form-input" required>
                                @error('tanggal')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="form-label text-xs">Nominal (Rp) <span class="text-red-600">*</span></label>
                                <input type="number" name="nominal" value="{{ old('nominal') }}" min="1" step="0.01" placeholder="Contoh: 5000000" class="form-input" required>
                                @error('nominal')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label class="form-label text-xs">Kategori <span class="text-red-600">*</span></label>
                            <input
                                type="text"
                                name="kategori"
                                value="{{ old('kategori') }}"
                                :list="createTipe === 'masuk' ? 'listKategoriMasuk' : 'listKategoriKeluar'"
                                placeholder="Pilih atau ketik kategori..."
                                class="form-input"
                                required
                            >
                            @error('kategori')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="form-label text-xs">Keterangan</label>
                            <textarea name="keterangan" rows="2" placeholder="Contoh: Pencairan Dana BOS Tahap 1 / Pembayaran listrik bulan ini..." class="form-input text-sm">{{ old('keterangan') }}</textarea>
                            @error('keterangan')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="form-label text-xs">Upload Bukti Nota / Transfer (Opsional)</label>
                            <input type="file" name="bukti_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-xs file:font-bold file:text-emerald-800 hover:file:bg-emerald-100">
                            <p class="mt-1 text-[11px] text-slate-500">Format: JPG, PNG, WEBP, atau PDF (maks. 5 MB).</p>
                            @error('bukti_file')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="createOpen = false" class="btn-secondary py-2 text-xs">Batal</button>
                            <button type="submit" :class="createTipe === 'masuk' ? 'btn-primary py-2 text-xs' : 'btn-danger py-2 text-xs'">
                                Simpan Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Edit Transaksi --}}
            <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="editOpen = false">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="editOpen = false"></div>
                <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Edit Transaksi Kas Umum</h3>
                            <p class="font-mono text-xs text-emerald-700" x-text="editData.kode"></p>
                        </div>
                        <button type="button" @click="editOpen = false" class="rounded-lg p-1 text-slate-500 hover:bg-slate-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" :action="editData.action" enctype="multipart/form-data" class="space-y-4 p-6">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form_mode" value="edit">
                        <input type="hidden" name="_edit_id" :value="editData.id">
                        <input type="hidden" name="_edit_action" :value="editData.action">

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label text-xs">Tanggal <span class="text-red-600">*</span></label>
                                <input type="date" name="tanggal" x-model="editData.tanggal" class="form-input" required>
                            </div>
                            <div>
                                <label class="form-label text-xs">Nominal (Rp) <span class="text-red-600">*</span></label>
                                <input type="number" name="nominal" x-model="editData.nominal" min="1" step="0.01" class="form-input" required>
                            </div>
                        </div>

                        <div>
                            <label class="form-label text-xs">Kategori <span class="text-red-600">*</span></label>
                            <input
                                type="text"
                                name="kategori"
                                x-model="editData.kategori"
                                :list="editData.tipe === 'masuk' ? 'listKategoriMasuk' : 'listKategoriKeluar'"
                                class="form-input"
                                required
                            >
                        </div>

                        <div>
                            <label class="form-label text-xs">Keterangan</label>
                            <textarea name="keterangan" x-model="editData.keterangan" rows="2" class="form-input text-sm"></textarea>
                        </div>

                        <div>
                            <label class="form-label text-xs">Ganti File Bukti (Opsional)</label>
                            <input type="file" name="bukti_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-xs file:font-bold file:text-emerald-800 hover:file:bg-emerald-100">
                            <template x-if="editData.hasBukti">
                                <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-red-600">
                                    <input type="checkbox" name="hapus_bukti" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                    Hapus file bukti yang tersimpan
                                </label>
                            </template>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editOpen = false" class="btn-secondary py-2 text-xs">Batal</button>
                            <button type="submit" class="btn-primary py-2 text-xs">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <datalist id="listKategoriMasuk">
                @foreach ($kategoriMasukOptions as $opt)
                    <option value="{{ $opt }}"></option>
                @endforeach
            </datalist>
            <datalist id="listKategoriKeluar">
                @foreach ($kategoriKeluarOptions as $opt)
                    <option value="{{ $opt }}"></option>
                @endforeach
            </datalist>
        @endif

        {{-- Modal Preview Bukti File --}}
        <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="previewOpen = false">
            <div class="fixed inset-0 bg-slate-900/75 backdrop-blur-xs" @click="previewOpen = false"></div>
            <div class="relative z-10 flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                    <h3 class="truncate text-sm font-bold text-slate-900" x-text="previewTitle"></h3>
                    <div class="flex items-center gap-2">
                        <a :href="previewUrl + '?download=1'" class="btn-secondary py-1.5 text-xs">Unduh</a>
                        <button type="button" @click="previewOpen = false" class="rounded-lg p-1 text-slate-500 hover:bg-slate-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>
                <div class="flex-1 overflow-auto bg-slate-100 p-4 text-center">
                    <template x-if="previewOpen && previewIsPdf">
                        <iframe :src="previewUrl" class="h-[70vh] w-full rounded-lg border border-slate-300 bg-white"></iframe>
                    </template>
                    <template x-if="previewOpen && !previewIsPdf">
                        <img :src="previewUrl" :alt="previewTitle" class="mx-auto max-h-[70vh] rounded-lg shadow">
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@php
    $canManage = auth()->user()->hasAnyRole(['super_admin', 'bendahara']);
@endphp

<x-app-layout>
    <x-slot name="title">Pos Pembayaran</x-slot>
    <x-slot name="header">Master Data &middot; Pos Pembayaran</x-slot>

    <div
        x-data="{
            createModal: {{ old('_modal') === 'create' ? 'true' : 'false' }},
            editModal: {{ old('_modal') === 'edit' ? 'true' : 'false' }},
            deleteModal: false,
            editItem: {
                id: @js(old('_edit_id')),
                nama_pos: @js(old('nama_pos', '')),
                tipe: @js(old('tipe', 'bulanan')),
                nominal_default: @js(old('nominal_default', '0')),
            },
            deleteItem: { id: null, nama: '' },
            openEdit(item) {
                this.editItem = {
                    id: item.id,
                    nama_pos: item.nama_pos,
                    tipe: item.tipe,
                    nominal_default: Number(item.nominal_default),
                };
                this.editModal = true;
            },
            openDelete(item) {
                this.deleteItem = { id: item.id, nama: item.nama_pos };
                this.deleteModal = true;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pos Pembayaran</h1>
                <p class="mt-1 text-sm text-slate-600">Tentukan jenis tagihan sekolah tipe <strong>Bulanan</strong> (seperti SPP) atau <strong>Bebas</strong> (seperti Uang Gedung/Seragam).</p>
            </div>
            @if ($canManage)
                <button type="button" @click="createModal = true" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Tambah Pos Pembayaran
                </button>
            @endif
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('pos-pembayaran.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama pos pembayaran..." class="form-input">
                </div>
                <div class="sm:col-span-4">
                    <select name="tipe" class="form-input">
                        <option value="">Semua Tipe</option>
                        <option value="bulanan" {{ $tipe === 'bulanan' ? 'selected' : '' }}>Bulanan (Rutin 12 Bulan)</option>
                        <option value="bebas" {{ $tipe === 'bebas' ? 'selected' : '' }}>Bebas (Sekali / Cicilan)</option>
                    </select>
                </div>
                <div class="flex gap-2 sm:col-span-3">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    <a href="{{ route('pos-pembayaran.index') }}" class="btn-secondary">Reset</a>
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
                            <th class="table-th">Nama Pos Pembayaran</th>
                            <th class="table-th">Tipe</th>
                            <th class="table-th text-right">Nominal Default</th>
                            <th class="table-th text-center">Tagihan Terbuat</th>
                            @if ($canManage)
                                <th class="table-th text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($posPembayaran as $index => $item)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="table-td font-medium text-slate-500">{{ $posPembayaran->firstItem() + $index }}</td>
                                <td class="table-td font-bold text-slate-900">{{ $item->nama_pos }}</td>
                                <td class="table-td">
                                    @if ($item->tipe === 'bulanan')
                                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                            Bulanan
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-xs font-bold text-teal-800">
                                            Bebas
                                        </span>
                                    @endif
                                </td>
                                <td class="table-td text-right font-bold text-slate-900">{{ \App\Support\FormatHelper::rupiah($item->nominal_default) }}</td>
                                <td class="table-td text-center font-semibold text-slate-700">{{ number_format($item->tagihan_siswa_count, 0, ',', '.') }}</td>
                                @if ($canManage)
                                    <td class="table-td text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('tagihan-massal.create', ['pos_pembayaran_id' => $item->id]) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                                                Generate Tagihan
                                            </a>
                                            <button type="button" @click='openEdit(@json($item))' class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                Edit
                                            </button>
                                            <button type="button" @click='openDelete(@json($item))' class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 6 : 5 }}" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada pos pembayaran.</p>
                                    <p class="mt-1 text-xs text-slate-500">Contoh: <strong>SPP Bulanan</strong> (Rp 250.000) atau <strong>Uang Gedung</strong> (Rp 1.500.000).</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($posPembayaran->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $posPembayaran->links() }}
                </div>
            @endif
        </div>

        @if ($canManage)
            {{-- Create Modal --}}
            <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="createModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Tambah Pos Pembayaran</h3>
                        <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('pos-pembayaran.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="create">
                        <div>
                            <label class="form-label">Nama Pos Pembayaran <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_pos" value="{{ old('_modal') === 'create' ? old('nama_pos') : '' }}" placeholder="Contoh: SPP Bulanan" class="form-input" required>
                            @if (old('_modal') === 'create')@error('nama_pos')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label class="form-label">Tipe Pembayaran <span class="text-red-600">*</span></label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-800 hover:bg-emerald-50">
                                    <input type="radio" name="tipe" value="bulanan" class="text-emerald-700 focus:ring-emerald-600" {{ old('tipe', 'bulanan') === 'bulanan' ? 'checked' : '' }}>
                                    Bulanan
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-800 hover:bg-emerald-50">
                                    <input type="radio" name="tipe" value="bebas" class="text-emerald-700 focus:ring-emerald-600" {{ old('tipe') === 'bebas' ? 'checked' : '' }}>
                                    Bebas
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Nominal Default (Rp) <span class="text-red-600">*</span></label>
                            <input type="number" name="nominal_default" step="0.01" min="0" value="{{ old('_modal') === 'create' ? old('nominal_default') : '' }}" placeholder="250000" class="form-input" required>
                            @if (old('_modal') === 'create')@error('nominal_default')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div class="flex justify-end gap-2.5 pt-2">
                            <button type="button" @click="createModal = false" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Edit Modal --}}
            <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="editModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Edit Pos Pembayaran</h3>
                        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" :action="`{{ url('/pos-pembayaran') }}/${editItem.id}`" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="edit">
                        <input type="hidden" name="_edit_id" :value="editItem.id">
                        <div>
                            <label class="form-label">Nama Pos Pembayaran <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_pos" x-model="editItem.nama_pos" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label">Tipe Pembayaran <span class="text-red-600">*</span></label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-800 hover:bg-emerald-50">
                                    <input type="radio" name="tipe" value="bulanan" x-model="editItem.tipe" class="text-emerald-700 focus:ring-emerald-600">
                                    Bulanan
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-800 hover:bg-emerald-50">
                                    <input type="radio" name="tipe" value="bebas" x-model="editItem.tipe" class="text-emerald-700 focus:ring-emerald-600">
                                    Bebas
                                </label>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Nominal Default (Rp) <span class="text-red-600">*</span></label>
                            <input type="number" name="nominal_default" step="0.01" min="0" x-model="editItem.nominal_default" class="form-input" required>
                        </div>
                        <div class="flex justify-end gap-2.5 pt-2">
                            <button type="button" @click="editModal = false" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Delete Modal --}}
            <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="deleteModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-slate-900">Hapus Pos Pembayaran?</h3>
                    <p class="mt-2 text-sm text-slate-600">Apakah Anda yakin ingin menghapus pos <strong x-text="deleteItem.nama"></strong>?</p>
                    <form method="POST" :action="`{{ url('/pos-pembayaran') }}/${deleteItem.id}`" class="mt-5 flex justify-end gap-2.5">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="deleteModal = false" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-danger">Ya, Hapus</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

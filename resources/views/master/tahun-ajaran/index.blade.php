@php
    $canManage = auth()->user()->hasAnyRole(['super_admin', 'tata_usaha']);
@endphp

<x-app-layout>
    <x-slot name="title">Tahun Ajaran</x-slot>
    <x-slot name="header">Master Data &middot; Tahun Ajaran</x-slot>

    <div
        x-data="{
            createModal: {{ old('_modal') === 'create' ? 'true' : 'false' }},
            editModal: {{ old('_modal') === 'edit' ? 'true' : 'false' }},
            deleteModal: false,
            editItem: {
                id: @js(old('_edit_id')),
                nama_tahun: @js(old('nama_tahun', '')),
                is_active: {{ old('is_active') ? 'true' : 'false' }},
            },
            deleteItem: { id: null, nama: '' },
            openEdit(item) {
                this.editItem = {
                    id: item.id,
                    nama_tahun: item.nama_tahun,
                    is_active: Boolean(item.is_active),
                };
                this.editModal = true;
            },
            openDelete(item) {
                this.deleteItem = { id: item.id, nama: item.nama_tahun };
                this.deleteModal = true;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Tahun Ajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola daftar tahun ajaran sekolah. Hanya satu tahun ajaran yang dapat berstatus aktif.</p>
            </div>
            @if ($canManage)
                <button type="button" @click="createModal = true" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Tambah Tahun Ajaran
                </button>
            @endif
        </div>

        {{-- Table Card --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th w-14">No</th>
                            <th class="table-th">Nama Tahun Ajaran</th>
                            <th class="table-th">Jumlah Kelas</th>
                            <th class="table-th">Status</th>
                            @if ($canManage)
                                <th class="table-th text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($tahunAjaran as $index => $item)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="table-td font-medium text-slate-500">{{ $tahunAjaran->firstItem() + $index }}</td>
                                <td class="table-td font-bold text-slate-900">{{ $item->nama_tahun }}</td>
                                <td class="table-td text-slate-700">{{ $item->kelas_count }} kelas</td>
                                <td class="table-td">
                                    @if ($item->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td class="table-td text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            @if (! $item->is_active)
                                                <form method="POST" action="{{ route('tahun-ajaran.activate', $item) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100"
                                                    >
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endif
                                            <button
                                                type="button"
                                                @click='openEdit(@json($item))'
                                                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                @click='openDelete(@json($item))'
                                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 5 : 4 }}" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada data tahun ajaran.</p>
                                    <p class="mt-1 text-xs text-slate-500">Tambahkan tahun ajaran pertama Anda, misalnya <strong>2026/2027</strong>.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tahunAjaran->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $tahunAjaran->links() }}
                </div>
            @endif
        </div>

        @if ($canManage)
            {{-- Create Modal --}}
            <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="createModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Tambah Tahun Ajaran</h3>
                        <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('tahun-ajaran.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="create">
                        <div>
                            <label for="create_nama_tahun" class="form-label">Nama Tahun Ajaran <span class="text-red-600">*</span></label>
                            <input
                                type="text"
                                id="create_nama_tahun"
                                name="nama_tahun"
                                value="{{ old('_modal') === 'create' ? old('nama_tahun') : '' }}"
                                placeholder="Contoh: 2026/2027"
                                class="form-input"
                                required
                            >
                            @if (old('_modal') === 'create')
                                @error('nama_tahun')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" {{ old('is_active') ? 'checked' : '' }}>
                            <span class="text-sm font-semibold text-slate-800">Langsung jadikan tahun ajaran aktif</span>
                        </label>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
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
                        <h3 class="text-lg font-bold text-slate-900">Edit Tahun Ajaran</h3>
                        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" :action="`{{ url('/tahun-ajaran') }}/${editItem.id}`" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="edit">
                        <input type="hidden" name="_edit_id" :value="editItem.id">
                        <div>
                            <label for="edit_nama_tahun" class="form-label">Nama Tahun Ajaran <span class="text-red-600">*</span></label>
                            <input
                                type="text"
                                id="edit_nama_tahun"
                                name="nama_tahun"
                                x-model="editItem.nama_tahun"
                                class="form-input"
                                required
                            >
                            @if (old('_modal') === 'edit')
                                @error('nama_tahun')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editItem.is_active" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                            <span class="text-sm font-semibold text-slate-800">Status Aktif</span>
                        </label>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button type="button" @click="editModal = false" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Delete Confirm Modal --}}
            <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="deleteModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-slate-900">Hapus Tahun Ajaran?</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Apakah Anda yakin ingin menghapus tahun ajaran <strong x-text="deleteItem.nama"></strong>?
                    </p>
                    <form method="POST" :action="`{{ url('/tahun-ajaran') }}/${deleteItem.id}`" class="mt-5 flex justify-end gap-2.5">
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

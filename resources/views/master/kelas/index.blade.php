@php
    $canManage = auth()->user()->hasAnyRole(['super_admin', 'tata_usaha']);
    $defaultTahunId = $tahunAjaranList->firstWhere('is_active', true)?->id ?? $tahunAjaranList->first()?->id;
@endphp

<x-app-layout>
    <x-slot name="title">Kelas &amp; Jurusan</x-slot>
    <x-slot name="header">Master Data &middot; Kelas &amp; Jurusan</x-slot>

    <div
        x-data="{
            createModal: {{ old('_modal') === 'create' ? 'true' : 'false' }},
            editModal: {{ old('_modal') === 'edit' ? 'true' : 'false' }},
            deleteModal: false,
            editItem: {
                id: @js(old('_edit_id')),
                tahun_ajaran_id: @js(old('tahun_ajaran_id', $defaultTahunId)),
                nama_kelas: @js(old('nama_kelas', '')),
                jurusan: @js(old('jurusan', '')),
            },
            deleteItem: { id: null, nama: '' },
            openEdit(item) {
                this.editItem = {
                    id: item.id,
                    tahun_ajaran_id: item.tahun_ajaran_id,
                    nama_kelas: item.nama_kelas,
                    jurusan: item.jurusan ?? '',
                };
                this.editModal = true;
            },
            openDelete(item) {
                this.deleteItem = { id: item.id, nama: item.nama_kelas };
                this.deleteModal = true;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Kelas &amp; Jurusan</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola rombongan belajar dan kompetensi keahlian/jurusan per tahun ajaran.</p>
            </div>
            @if ($canManage)
                <button type="button" @click="createModal = true" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Tambah Kelas
                </button>
            @endif
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('kelas.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama kelas atau jurusan..." class="form-input">
                </div>
                <div class="sm:col-span-4">
                    <select name="tahun_ajaran_id" class="form-input">
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ (string) $selectedTahunId === (string) $ta->id ? 'selected' : '' }}>
                                {{ $ta->nama_tahun }}{{ $ta->is_active ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2 sm:col-span-3">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    <a href="{{ route('kelas.index') }}" class="btn-secondary">Reset</a>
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
                            <th class="table-th">Nama Kelas</th>
                            <th class="table-th">Jurusan</th>
                            <th class="table-th">Tahun Ajaran</th>
                            <th class="table-th">Jumlah Siswa</th>
                            @if ($canManage)
                                <th class="table-th text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($kelas as $index => $item)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="table-td font-medium text-slate-500">{{ $kelas->firstItem() + $index }}</td>
                                <td class="table-td font-bold text-slate-900">{{ $item->nama_kelas }}</td>
                                <td class="table-td text-slate-700">{{ $item->jurusan ?: '-' }}</td>
                                <td class="table-td">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $item->tahunAjaran?->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $item->tahunAjaran?->nama_tahun ?? '-' }}
                                    </span>
                                </td>
                                <td class="table-td font-semibold text-slate-800">{{ $item->siswa_count }} siswa</td>
                                @if ($canManage)
                                    <td class="table-td text-right">
                                        <div class="inline-flex items-center gap-2">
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
                                    <p class="text-sm font-semibold text-slate-700">Belum ada data kelas.</p>
                                    <p class="mt-1 text-xs text-slate-500">Pastikan Anda sudah menambahkan Tahun Ajaran terlebih dahulu.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kelas->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $kelas->links() }}
                </div>
            @endif
        </div>

        @if ($canManage)
            {{-- Create Modal --}}
            <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="createModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Tambah Kelas</h3>
                        <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('kelas.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="create">
                        <div>
                            <label class="form-label">Tahun Ajaran <span class="text-red-600">*</span></label>
                            <select name="tahun_ajaran_id" class="form-input" required>
                                <option value="">-- Pilih Tahun Ajaran --</option>
                                @foreach ($tahunAjaranList as $ta)
                                    <option value="{{ $ta->id }}" {{ (string) (old('_modal') === 'create' ? old('tahun_ajaran_id') : $defaultTahunId) === (string) $ta->id ? 'selected' : '' }}>
                                        {{ $ta->nama_tahun }}{{ $ta->is_active ? ' (Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create')@error('tahun_ajaran_id')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label class="form-label">Nama Kelas <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_kelas" value="{{ old('_modal') === 'create' ? old('nama_kelas') : '' }}" placeholder="Contoh: X RPL 1" class="form-input" required>
                            @if (old('_modal') === 'create')@error('nama_kelas')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label class="form-label">Jurusan <span class="text-xs font-normal text-slate-500">(opsional)</span></label>
                            <input type="text" name="jurusan" value="{{ old('_modal') === 'create' ? old('jurusan') : '' }}" placeholder="Contoh: Rekayasa Perangkat Lunak" class="form-input">
                            @if (old('_modal') === 'create')@error('jurusan')<p class="form-error">{{ $message }}</p>@enderror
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
                        <h3 class="text-lg font-bold text-slate-900">Edit Kelas</h3>
                        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" :action="`{{ url('/kelas') }}/${editItem.id}`" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="edit">
                        <input type="hidden" name="_edit_id" :value="editItem.id">
                        <div>
                            <label class="form-label">Tahun Ajaran <span class="text-red-600">*</span></label>
                            <select name="tahun_ajaran_id" x-model="editItem.tahun_ajaran_id" class="form-input" required>
                                <option value="">-- Pilih Tahun Ajaran --</option>
                                @foreach ($tahunAjaranList as $ta)
                                    <option value="{{ $ta->id }}">{{ $ta->nama_tahun }}{{ $ta->is_active ? ' (Aktif)' : '' }}</option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'edit')@error('tahun_ajaran_id')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label class="form-label">Nama Kelas <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_kelas" x-model="editItem.nama_kelas" class="form-input" required>
                            @if (old('_modal') === 'edit')@error('nama_kelas')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label class="form-label">Jurusan</label>
                            <input type="text" name="jurusan" x-model="editItem.jurusan" class="form-input">
                            @if (old('_modal') === 'edit')@error('jurusan')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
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
                    <h3 class="text-lg font-bold text-slate-900">Hapus Kelas?</h3>
                    <p class="mt-2 text-sm text-slate-600">Apakah Anda yakin ingin menghapus kelas <strong x-text="deleteItem.nama"></strong>?</p>
                    <form method="POST" :action="`{{ url('/kelas') }}/${deleteItem.id}`" class="mt-5 flex justify-end gap-2.5">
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

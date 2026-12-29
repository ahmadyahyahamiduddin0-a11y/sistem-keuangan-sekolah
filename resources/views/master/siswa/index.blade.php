@php
    $canManage = auth()->user()->hasAnyRole(['super_admin', 'tata_usaha']);
@endphp

<x-app-layout>
    <x-slot name="title">Data Siswa</x-slot>
    <x-slot name="header">Master Data &middot; Data Siswa</x-slot>

    <div
        x-data="{
            createModal: {{ old('_modal') === 'create' ? 'true' : 'false' }},
            editModal: {{ old('_modal') === 'edit' ? 'true' : 'false' }},
            importModal: {{ old('_modal') === 'import' ? 'true' : 'false' }},
            deleteModal: false,
            editItem: {
                id: @js(old('_edit_id')),
                kelas_id: @js(old('kelas_id', '')),
                nis: @js(old('nis', '')),
                nama_lengkap: @js(old('nama_lengkap', '')),
                nama_wali: @js(old('nama_wali', '')),
                no_hp_wali: @js(old('no_hp_wali', '')),
                status: @js(old('status', 'aktif')),
            },
            deleteItem: { id: null, nama: '' },
            openEdit(item) {
                this.editItem = {
                    id: item.id,
                    kelas_id: item.kelas_id,
                    nis: item.nis,
                    nama_lengkap: item.nama_lengkap,
                    nama_wali: item.nama_wali,
                    no_hp_wali: item.no_hp_wali,
                    status: item.status,
                };
                this.editModal = true;
            },
            openDelete(item) {
                this.deleteItem = { id: item.id, nama: item.nama_lengkap };
                this.deleteModal = true;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Data Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola data siswa aktif, pindah, dan lulus beserta kontak wali untuk notifikasi WhatsApp.</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                @if ($canManage)
                    <button type="button" @click="importModal = true" class="btn-secondary">
                        <svg class="h-4 w-4 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        Impor Excel / CSV
                    </button>
                    <button type="button" @click="createModal = true" class="btn-primary">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah Siswa
                    </button>
                @endif
            </div>
        </div>

        {{-- Import Errors Alert --}}
        @if (session('import_errors'))
            <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-bold">Beberapa baris dilewati saat impor:</p>
                <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-xs">
                    @foreach (session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Search & Filter --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('siswa.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIS, nama siswa, nama wali, atau no. HP..." class="form-input">
                </div>
                <div class="md:col-span-3">
                    <select name="kelas_id" class="form-input">
                        <option value="">Semua Kelas</option>
                        @foreach ($kelasList as $k)
                            <option value="{{ $k->id }}" {{ (string) $kelasId === (string) $k->id ? 'selected' : '' }}>
                                {{ $k->nama_kelas }}{{ $k->tahunAjaran ? ' (' . $k->tahunAjaran->nama_tahun . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="status" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="pindah" {{ $status === 'pindah' ? 'selected' : '' }}>Pindah</option>
                        <option value="lulus" {{ $status === 'lulus' ? 'selected' : '' }}>Lulus</option>
                    </select>
                </div>
                <div class="flex gap-2 md:col-span-2">
                    <button type="submit" class="btn-primary flex-1">Cari</button>
                    <a href="{{ route('siswa.index') }}" class="btn-secondary">Reset</a>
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
                            <th class="table-th">NIS</th>
                            <th class="table-th">Nama Lengkap</th>
                            <th class="table-th">Kelas</th>
                            <th class="table-th">Nama Wali</th>
                            <th class="table-th">No. HP Wali</th>
                            <th class="table-th">Status</th>
                            @if ($canManage)
                                <th class="table-th text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($siswa as $index => $item)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="table-td font-medium text-slate-500">{{ $siswa->firstItem() + $index }}</td>
                                <td class="table-td font-mono text-xs font-bold text-slate-800">{{ $item->nis }}</td>
                                <td class="table-td font-bold text-slate-900">{{ $item->nama_lengkap }}</td>
                                <td class="table-td text-slate-700">{{ $item->kelas?->nama_kelas ?? '-' }}</td>
                                <td class="table-td text-slate-700">{{ $item->nama_wali }}</td>
                                <td class="table-td font-mono text-xs text-slate-700">{{ $item->no_hp_wali }}</td>
                                <td class="table-td">
                                    @php
                                        $badgeClass = match ($item->status) {
                                            'aktif' => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                            'lulus' => 'border-sky-200 bg-sky-100 text-sky-800',
                                            default => 'border-amber-200 bg-amber-100 text-amber-800',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize {{ $badgeClass }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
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
                                <td colspan="{{ $canManage ? 8 : 7 }}" class="px-4 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">Belum ada data siswa yang cocok.</p>
                                    <p class="mt-1 text-xs text-slate-500">Tambahkan siswa satu per satu atau gunakan fitur <strong>Impor Excel / CSV</strong>.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($siswa->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $siswa->links() }}
                </div>
            @endif
        </div>

        @if ($canManage)
            {{-- Create Modal --}}
            <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="createModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Tambah Data Siswa</h3>
                        <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('siswa.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="create">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label">NIS <span class="text-red-600">*</span></label>
                                <input type="text" name="nis" value="{{ old('_modal') === 'create' ? old('nis') : '' }}" placeholder="2026001" class="form-input" required>
                                @if (old('_modal') === 'create')@error('nis')<p class="form-error">{{ $message }}</p>@enderror
                                @endif
                            </div>
                            <div>
                                <label class="form-label">Kelas <span class="text-red-600">*</span></label>
                                <select name="kelas_id" class="form-input" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    @foreach ($kelasList as $k)
                                        <option value="{{ $k->id }}" {{ (string) (old('_modal') === 'create' ? old('kelas_id') : '') === (string) $k->id ? 'selected' : '' }}>
                                            {{ $k->nama_kelas }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (old('_modal') === 'create')@error('kelas_id')<p class="form-error">{{ $message }}</p>@enderror
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Nama Lengkap Siswa <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_lengkap" value="{{ old('_modal') === 'create' ? old('nama_lengkap') : '' }}" placeholder="Ahmad Fauzi" class="form-input" required>
                            @if (old('_modal') === 'create')@error('nama_lengkap')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label">Nama Wali <span class="text-red-600">*</span></label>
                                <input type="text" name="nama_wali" value="{{ old('_modal') === 'create' ? old('nama_wali') : '' }}" placeholder="Bapak Fauzi" class="form-input" required>
                                @if (old('_modal') === 'create')@error('nama_wali')<p class="form-error">{{ $message }}</p>@enderror
                                @endif
                            </div>
                            <div>
                                <label class="form-label">No. HP / WA Wali <span class="text-red-600">*</span></label>
                                <input type="text" name="no_hp_wali" value="{{ old('_modal') === 'create' ? old('no_hp_wali') : '' }}" placeholder="081234567890" class="form-input" required>
                                @if (old('_modal') === 'create')@error('no_hp_wali')<p class="form-error">{{ $message }}</p>@enderror
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Status Siswa <span class="text-red-600">*</span></label>
                            <select name="status" class="form-input" required>
                                <option value="aktif" selected>Aktif</option>
                                <option value="pindah">Pindah</option>
                                <option value="lulus">Lulus</option>
                            </select>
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
                <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Edit Data Siswa</h3>
                        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" :action="`{{ url('/siswa') }}/${editItem.id}`" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="edit">
                        <input type="hidden" name="_edit_id" :value="editItem.id">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label">NIS <span class="text-red-600">*</span></label>
                                <input type="text" name="nis" x-model="editItem.nis" class="form-input" required>
                                @if (old('_modal') === 'edit')@error('nis')<p class="form-error">{{ $message }}</p>@enderror
                                @endif
                            </div>
                            <div>
                                <label class="form-label">Kelas <span class="text-red-600">*</span></label>
                                <select name="kelas_id" x-model="editItem.kelas_id" class="form-input" required>
                                    @foreach ($kelasList as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Nama Lengkap Siswa <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_lengkap" x-model="editItem.nama_lengkap" class="form-input" required>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label">Nama Wali <span class="text-red-600">*</span></label>
                                <input type="text" name="nama_wali" x-model="editItem.nama_wali" class="form-input" required>
                            </div>
                            <div>
                                <label class="form-label">No. HP / WA Wali <span class="text-red-600">*</span></label>
                                <input type="text" name="no_hp_wali" x-model="editItem.no_hp_wali" class="form-input" required>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Status Siswa <span class="text-red-600">*</span></label>
                            <select name="status" x-model="editItem.status" class="form-input" required>
                                <option value="aktif">Aktif</option>
                                <option value="pindah">Pindah</option>
                                <option value="lulus">Lulus</option>
                            </select>
                        </div>
                        <div class="flex justify-end gap-2.5 pt-2">
                            <button type="button" @click="editModal = false" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Import Modal --}}
            <div x-show="importModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="importModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">Impor Data Siswa (Excel / CSV)</h3>
                        <button type="button" @click="importModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-900">
                        <p class="font-bold">Format Kolom File:</p>
                        <p class="mt-1 font-mono">nis; nama_lengkap; nama_kelas; nama_wali; no_hp_wali; status</p>
                        <p class="mt-1 text-emerald-800">Jika NIS sudah ada di database, data siswa akan otomatis diperbarui (update). Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>).</p>
                        <a href="{{ route('siswa.template') }}" class="mt-2 inline-flex items-center gap-1.5 font-bold text-emerald-700 underline hover:text-emerald-900">
                            &darr; Unduh Template CSV (Siap Buka di Excel)
                        </a>
                    </div>

                    <form method="POST" action="{{ route('siswa.import') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="import">
                        <div>
                            <label class="form-label">Pilih File (.csv atau .xlsx) <span class="text-red-600">*</span></label>
                            <input type="file" name="file" accept=".csv,.xlsx,.txt" class="form-input py-2" required>
                            @if (old('_modal') === 'import')@error('file')<p class="form-error">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label class="form-label">Kelas Default <span class="text-xs font-normal text-slate-500">(dipakai jika kolom nama_kelas kosong)</span></label>
                            <select name="default_kelas_id" class="form-input">
                                <option value="">-- Gunakan kolom nama_kelas dari file --</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-2">
                            <button type="button" @click="importModal = false" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary">Mulai Impor</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Delete Modal --}}
            <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div @click="deleteModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-slate-900">Hapus Data Siswa?</h3>
                    <p class="mt-2 text-sm text-slate-600">Data siswa <strong x-text="deleteItem.nama"></strong> akan diarsipkan (soft delete) sehingga riwayat transaksi tetap aman.</p>
                    <form method="POST" :action="`{{ url('/siswa') }}/${deleteItem.id}`" class="mt-5 flex justify-end gap-2.5">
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

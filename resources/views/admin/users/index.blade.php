<x-app-layout>
    <x-slot name="title">Manajemen Pengguna</x-slot>
    <x-slot name="header">Sistem &middot; Manajemen Pengguna</x-slot>

    <div
        x-data="{
            createOpen: @js($errors->any() && old('_form_mode') === 'create'),
            editOpen: @js($errors->any() && old('_form_mode') === 'edit'),
            createRole: @js(old('role', 'tata_usaha')),
            editData: {
                id: @js(old('_edit_id')),
                action: @js(old('_edit_action', '')),
                name: @js(old('name', '')),
                email: @js(old('email', '')),
                role: @js(old('role', 'tata_usaha')),
                siswa_id: @js(old('siswa_id', '')),
            },
            openEdit(item) {
                this.editData = { ...item };
                this.editOpen = true;
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Manajemen Pengguna</h1>
                <p class="mt-1 text-sm text-slate-600">Tambah akun staf baru, ubah hak akses (role), atau reset kata sandi pengguna aplikasi.</p>
            </div>

            <button type="button" @click="createOpen = true" class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah User Baru
            </button>
        </div>

        {{-- Role Summary Strip --}}
        <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-5">
            @foreach ($roleOptions as $roleKey => $roleText)
                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-500">{{ $roleText }}</p>
                    <p class="mt-1 text-xl font-extrabold text-slate-900">{{ number_format($roleCounts[$roleKey] ?? 0, 0, ',', '.') }}</p>
                </div>
            @endforeach
        </div>

        {{-- Filter Bar --}}
        <div class="card mb-5 p-4">
            <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau email pengguna..." class="form-input">
                </div>
                <div class="md:col-span-3">
                    <select name="role" class="form-input">
                        <option value="">Semua Role</option>
                        @foreach ($roleOptions as $roleKey => $roleText)
                            <option value="{{ $roleKey }}" {{ $roleFilter === $roleKey ? 'selected' : '' }}>{{ $roleText }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2 md:col-span-3">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    <a href="{{ route('users.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">Pengguna</th>
                            <th class="table-th">Email</th>
                            <th class="table-th text-center">Role</th>
                            <th class="table-th">Terdaftar</th>
                            <th class="table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($users as $u)
                            @php
                                $uRole = $u->getRoleNames()->first() ?? '';
                                $uRoleLabel = $uRole ? \App\Support\FormatHelper::labelRole($uRole) : 'Tanpa Role';
                                $badgeClass = match ($uRole) {
                                    'super_admin' => 'border-indigo-200 bg-indigo-100 text-indigo-800',
                                    'bendahara' => 'border-emerald-200 bg-emerald-100 text-emerald-800',
                                    'kepala_sekolah' => 'border-amber-200 bg-amber-100 text-amber-800',
                                    'tata_usaha' => 'border-sky-200 bg-sky-100 text-sky-800',
                                    'siswa' => 'border-teal-200 bg-teal-100 text-teal-800',
                                    default => 'border-slate-200 bg-slate-100 text-slate-600',
                                };
                                $editPayload = [
                                    'id' => $u->id,
                                    'action' => route('users.update', $u),
                                    'name' => $u->name,
                                    'email' => $u->email,
                                    'role' => $uRole ?: 'tata_usaha',
                                    'siswa_id' => $u->siswa?->id ? (string) $u->siswa->id : '',
                                ];
                                $isSelf = auth()->id() === $u->id;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="table-td">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">
                                            {{ strtoupper(mb_substr($u->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900">
                                                {{ $u->name }}
                                                @if ($isSelf)
                                                    <span class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">Anda</span>
                                                @endif
                                            </p>
                                            @if ($u->siswa)
                                                <p class="text-[11px] text-slate-500">Siswa: <span class="font-mono font-semibold">{{ $u->siswa->nis }}</span> &middot; {{ $u->siswa->kelas?->nama_kelas ?? '-' }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="table-td text-sm text-slate-700">{{ $u->email }}</td>
                                <td class="table-td text-center">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $uRoleLabel }}
                                    </span>
                                </td>
                                <td class="table-td text-xs text-slate-500">{{ $u->created_at?->format('d/m/Y') }}</td>
                                <td class="table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="openEdit(@js($editPayload))"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Edit
                                        </button>
                                        @if (! $isSelf)
                                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna {{ $u->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center text-sm text-slate-500">Tidak ada pengguna sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Tambah User --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="createOpen = false">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="createOpen = false"></div>
            <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tambah Pengguna Baru</h3>
                        <p class="text-xs text-slate-500">Buat akun login baru dan tentukan hak aksesnya.</p>
                    </div>
                    <button type="button" @click="createOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('users.store') }}" class="space-y-4 p-6">
                    @csrf
                    <input type="hidden" name="_form_mode" value="create">

                    <div>
                        <label class="form-label text-xs">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-input" required placeholder="Contoh: Rina Kartika">
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="form-label text-xs">Email <span class="text-red-600">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-input" required placeholder="rina@sekolah.test">
                        @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="form-label text-xs">Role / Hak Akses <span class="text-red-600">*</span></label>
                        <select name="role" x-model="createRole" class="form-input" required>
                            @foreach ($roleOptions as $roleKey => $roleText)
                                <option value="{{ $roleKey }}">{{ $roleText }}</option>
                            @endforeach
                        </select>
                        @error('role')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="createRole === 'siswa'" x-cloak>
                        <label class="form-label text-xs">Tautkan ke Data Siswa</label>
                        <select name="siswa_id" class="form-input">
                            <option value="">— Pilih Siswa —</option>
                            @foreach ($siswaList as $s)
                                <option value="{{ $s->id }}" {{ (string) old('siswa_id') === (string) $s->id ? 'selected' : '' }}>
                                    {{ $s->nis }} — {{ $s->nama_lengkap }} ({{ $s->kelas?->nama_kelas ?? '-' }}){{ $s->user_id ? ' [Sudah Ditautkan]' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('siswa_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="form-label text-xs">Kata Sandi <span class="text-red-600">*</span></label>
                            <input type="password" name="password" class="form-input" required minlength="8" autocomplete="new-password">
                            @error('password')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label text-xs">Konfirmasi Sandi <span class="text-red-600">*</span></label>
                            <input type="password" name="password_confirmation" class="form-input" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="btn-secondary py-2 text-xs">Batal</button>
                        <button type="submit" class="btn-primary py-2 text-xs">Simpan Pengguna</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit User --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="editOpen = false">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="editOpen = false"></div>
            <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Edit Pengguna</h3>
                        <p class="text-xs text-slate-500">Kosongkan kata sandi jika tidak ingin mengganti.</p>
                    </div>
                    <button type="button" @click="editOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" :action="editData.action" class="space-y-4 p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form_mode" value="edit">
                    <input type="hidden" name="_edit_id" :value="editData.id">
                    <input type="hidden" name="_edit_action" :value="editData.action">

                    <div>
                        <label class="form-label text-xs">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input type="text" name="name" x-model="editData.name" class="form-input" required>
                    </div>

                    <div>
                        <label class="form-label text-xs">Email <span class="text-red-600">*</span></label>
                        <input type="email" name="email" x-model="editData.email" class="form-input" required>
                    </div>

                    <div>
                        <label class="form-label text-xs">Role / Hak Akses <span class="text-red-600">*</span></label>
                        <select name="role" x-model="editData.role" class="form-input" required>
                            @foreach ($roleOptions as $roleKey => $roleText)
                                <option value="{{ $roleKey }}">{{ $roleText }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="editData.role === 'siswa'" x-cloak>
                        <label class="form-label text-xs">Tautkan ke Data Siswa</label>
                        <select name="siswa_id" x-model="editData.siswa_id" class="form-input">
                            <option value="">— Tidak Ditautkan —</option>
                            @foreach ($siswaList as $s)
                                <option value="{{ $s->id }}">
                                    {{ $s->nis }} — {{ $s->nama_lengkap }} ({{ $s->kelas?->nama_kelas ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="form-label text-xs">Kata Sandi Baru</label>
                            <input type="password" name="password" class="form-input" minlength="8" autocomplete="new-password" placeholder="Opsional">
                        </div>
                        <div>
                            <label class="form-label text-xs">Konfirmasi Sandi</label>
                            <input type="password" name="password_confirmation" class="form-input" minlength="8" autocomplete="new-password" placeholder="Opsional">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="btn-secondary py-2 text-xs">Batal</button>
                        <button type="submit" class="btn-primary py-2 text-xs">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

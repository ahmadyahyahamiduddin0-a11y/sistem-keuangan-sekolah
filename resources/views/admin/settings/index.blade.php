<x-app-layout>
    <x-slot name="title">Profil & Tampilan Sekolah</x-slot>
    <x-slot name="header">Sistem &middot; Profil &amp; Tampilan Sekolah</x-slot>

    <div
        x-data="{
            selectedTheme: @js(old('warna_tema', $settings['warna_tema'])),
            previewLogo: @js($logoUrl),
            onLogoChange(event) {
                const file = event.target.files?.[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => { this.previewLogo = e.target.result; };
                reader.readAsDataURL(file);
            }
        }"
    >
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Profil &amp; Tampilan Sekolah</h1>
            <p class="mt-1 text-sm text-slate-600">Atur nama sekolah, logo, alamat, tema warna aplikasi, penanda tangan laporan, dan awalan nomor dokumen.</p>
        </div>

        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            @csrf
            @method('PUT')

            <div class="space-y-6 xl:col-span-2">
                {{-- Identitas Sekolah --}}
                <div class="card p-6">
                    <h2 class="mb-1 text-base font-bold text-slate-900">Identitas Sekolah</h2>
                    <p class="mb-5 text-xs text-slate-500">Digunakan pada halaman login, sidebar, kuitansi PDF, dan kop laporan resmi.</p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="form-label">Nama Sekolah <span class="text-red-600">*</span></label>
                            <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $settings['nama_sekolah']) }}" class="form-input" required placeholder="Contoh: SMK Negeri 1 Contoh">
                            @error('nama_sekolah')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="form-label">Subjudul / Tagline Aplikasi</label>
                            <input type="text" name="tagline_sekolah" value="{{ old('tagline_sekolah', $settings['tagline_sekolah']) }}" class="form-input" placeholder="Sistem Keuangan Sekolah">
                            @error('tagline_sekolah')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="form-label">NPSN</label>
                            <input type="text" name="npsn" value="{{ old('npsn', $settings['npsn']) }}" class="form-input" placeholder="12345678">
                            @error('npsn')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="form-label">Alamat Sekolah</label>
                            <textarea name="alamat_sekolah" rows="2" class="form-input" placeholder="Jl. Pendidikan No. 1, Kota...">{{ old('alamat_sekolah', $settings['alamat_sekolah']) }}</textarea>
                            @error('alamat_sekolah')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon_sekolah" value="{{ old('telepon_sekolah', $settings['telepon_sekolah']) }}" class="form-input" placeholder="021-1234567">
                        </div>

                        <div>
                            <label class="form-label">Email Sekolah</label>
                            <input type="email" name="email_sekolah" value="{{ old('email_sekolah', $settings['email_sekolah']) }}" class="form-input" placeholder="info@sekolah.sch.id">
                            @error('email_sekolah')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="form-label">Website</label>
                            <input type="text" name="website_sekolah" value="{{ old('website_sekolah', $settings['website_sekolah']) }}" class="form-input" placeholder="https://sekolah.sch.id">
                        </div>
                    </div>
                </div>

                {{-- Tema Warna Tampilan --}}
                <div class="card p-6">
                    <h2 class="mb-1 text-base font-bold text-slate-900">Tema Warna Aplikasi</h2>
                    <p class="mb-4 text-xs text-slate-500">Pilih nuansa warna untuk sidebar, halaman login, banner dasbor, dan tombol utama.</p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($themes as $key => $theme)
                            <label
                                class="flex cursor-pointer items-center gap-3 rounded-xl border-2 p-3 transition"
                                :class="selectedTheme === @js($key) ? 'border-slate-900 bg-slate-50 shadow-sm' : 'border-slate-200 hover:border-slate-300'"
                            >
                                <input type="radio" name="warna_tema" value="{{ $key }}" x-model="selectedTheme" class="sr-only">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg shadow-inner" style="background: linear-gradient(135deg, {{ $theme['900'] }}, {{ $theme['500'] }});">
                                    <svg x-show="selectedTheme === @js($key)" class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                </span>
                                <span class="text-xs font-bold text-slate-800">{{ $theme['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('warna_tema')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Penanda Tangan & Prefix Dokumen --}}
                <div class="card p-6">
                    <h2 class="mb-1 text-base font-bold text-slate-900">Penanda Tangan &amp; Kode Dokumen</h2>
                    <p class="mb-4 text-xs text-slate-500">Otomatis ditampilkan pada kuitansi PDF A5 dan laporan resmi PDF.</p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label text-xs">Nama Kepala Sekolah</label>
                            <input type="text" name="nama_kepala_sekolah" value="{{ old('nama_kepala_sekolah', $settings['nama_kepala_sekolah']) }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label text-xs">NIP Kepala Sekolah</label>
                            <input type="text" name="nip_kepala_sekolah" value="{{ old('nip_kepala_sekolah', $settings['nip_kepala_sekolah']) }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label text-xs">Nama Bendahara</label>
                            <input type="text" name="nama_bendahara" value="{{ old('nama_bendahara', $settings['nama_bendahara']) }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label text-xs">NIP Bendahara</label>
                            <input type="text" name="nip_bendahara" value="{{ old('nip_bendahara', $settings['nip_bendahara']) }}" class="form-input">
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
                        <div>
                            <label class="form-label text-xs">Prefix Kuitansi <span class="text-red-600">*</span></label>
                            <input type="text" name="prefix_kuitansi" value="{{ old('prefix_kuitansi', $settings['prefix_kuitansi']) }}" class="form-input font-mono uppercase" required>
                            @error('prefix_kuitansi')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label text-xs">Prefix Kas Masuk <span class="text-red-600">*</span></label>
                            <input type="text" name="prefix_kas_masuk" value="{{ old('prefix_kas_masuk', $settings['prefix_kas_masuk']) }}" class="form-input font-mono uppercase" required>
                            @error('prefix_kas_masuk')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label text-xs">Prefix Kas Keluar <span class="text-red-600">*</span></label>
                            <input type="text" name="prefix_kas_keluar" value="{{ old('prefix_kas_keluar', $settings['prefix_kas_keluar']) }}" class="form-input font-mono uppercase" required>
                            @error('prefix_kas_keluar')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Logo Sekolah & Simpan --}}
            <div class="space-y-5 xl:col-span-1">
                <div class="card p-6">
                    <h2 class="mb-1 text-base font-bold text-slate-900">Logo Sekolah</h2>
                    <p class="mb-4 text-xs text-slate-500">Tampil di halaman login, sidebar, kuitansi PDF, dan laporan PDF.</p>

                    <div class="mb-4 flex h-40 items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-4">
                        <template x-if="previewLogo">
                            <img :src="previewLogo" alt="Preview Logo" class="max-h-32 max-w-full object-contain">
                        </template>
                        <template x-if="!previewLogo">
                            <div class="text-center text-slate-400">
                                <svg class="mx-auto h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                                <p class="mt-1 text-xs">Belum ada logo diunggah</p>
                            </div>
                        </template>
                    </div>

                    <input
                        type="file"
                        name="logo_sekolah"
                        accept=".jpg,.jpeg,.png,.webp"
                        @change="onLogoChange($event)"
                        class="block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-bold file:text-slate-800 hover:file:bg-slate-200"
                    >
                    <p class="mt-1.5 text-[11px] text-slate-500">Format: PNG/JPG/WEBP, maks. 2 MB (disarankan transparan/persegi).</p>
                    @error('logo_sekolah')<p class="form-error">{{ $message }}</p>@enderror

                    @if ($settings['logo_sekolah'])
                        <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-xs text-red-600">
                            <input type="checkbox" name="hapus_logo" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                            Hapus logo &amp; kembalikan ikon default
                        </label>
                    @endif
                </div>

                <div class="card p-5">
                    <button type="submit" class="btn-primary w-full py-3">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        Simpan Profil &amp; Tampilan
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

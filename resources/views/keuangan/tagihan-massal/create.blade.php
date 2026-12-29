@php
    $posJson = $posList->mapWithKeys(fn ($p) => [
        $p->id => [
            'id' => $p->id,
            'nama_pos' => $p->nama_pos,
            'tipe' => $p->tipe,
            'nominal_default' => (float) $p->nominal_default,
        ],
    ]);

    $kelasJson = $kelasList->map(fn ($k) => [
        'id' => $k->id,
        'nama_kelas' => $k->nama_kelas,
        'tahun_ajaran_id' => $k->tahun_ajaran_id,
        'siswa_count' => (int) $k->siswa_count,
        'angkatan' => preg_split('/\s+/', trim($k->nama_kelas))[0] ?? '',
    ]);

    $preselectedPosId = old('pos_pembayaran_id', request('pos_pembayaran_id', $posList->first()?->id));
@endphp

<x-app-layout>
    <x-slot name="title">Generate Tagihan Massal</x-slot>
    <x-slot name="header">Keuangan &middot; Generate Tagihan Massal</x-slot>

    <div
        x-data="{
            posMap: @js($posJson),
            kelasList: @js($kelasJson),
            posId: @js($preselectedPosId),
            targetType: @js(old('target_type', 'kelas')),
            kelasId: @js(old('kelas_id', $kelasList->first()?->id)),
            angkatan: @js(old('angkatan', $angkatanList->first() ?? '')),
            tahunAjaranId: @js(old('tahun_ajaran_id', $tahunAktif?->id ?? '')),
            nominal: @js(old('nominal_tagihan', '')),
            modeBulan: @js(old('mode_bulan', 'tahun_ajaran_12')),
            tahunAwal: @js(old('tahun_awal', $defaultTahunAwal)),
            bulanTerpilih: @js(old('bulan_terpilih', [])),
            submitting: false,
            get selectedPos() {
                return this.posMap[this.posId] || null;
            },
            get isBulanan() {
                return this.selectedPos && this.selectedPos.tipe === 'bulanan';
            },
            get estimatedSiswa() {
                if (this.targetType === 'kelas') {
                    const k = this.kelasList.find(item => String(item.id) === String(this.kelasId));
                    return k ? k.siswa_count : 0;
                }
                if (this.targetType === 'angkatan') {
                    return this.kelasList
                        .filter(item => item.angkatan === this.angkatan && (!this.tahunAjaranId || String(item.tahun_ajaran_id) === String(this.tahunAjaranId)))
                        .reduce((acc, item) => acc + item.siswa_count, 0);
                }
                return this.kelasList
                    .filter(item => !this.tahunAjaranId || String(item.tahun_ajaran_id) === String(this.tahunAjaranId))
                    .reduce((acc, item) => acc + item.siswa_count, 0);
            },
            get estimatedPeriode() {
                if (!this.isBulanan) return 1;
                if (this.modeBulan === 'tahun_ajaran_12' || this.modeBulan === 'kalender_12') return 12;
                return this.bulanTerpilih.length;
            },
            get estimatedTotalTagihan() {
                return this.estimatedSiswa * this.estimatedPeriode;
            },
            get estimatedNominal() {
                return this.estimatedTotalTagihan * (parseFloat(this.nominal) || 0);
            },
            formatRupiah(val) {
                return 'Rp ' + Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
            },
            onPosChange() {
                if (this.selectedPos) {
                    this.nominal = this.selectedPos.nominal_default;
                }
            },
            init() {
                if ((this.nominal === '' || this.nominal === null) && this.selectedPos) {
                    this.nominal = this.selectedPos.nominal_default;
                }
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Generate Tagihan Massal</h1>
                <p class="mt-1 text-sm text-slate-600">Buat tagihan SPP 12 bulan atau tagihan bebas untuk satu kelas, satu angkatan, atau seluruh siswa aktif dalam sekali klik.</p>
            </div>
            <a href="{{ route('tagihan.index') }}" class="btn-secondary">
                Lihat Daftar Tagihan &rarr;
            </a>
        </div>

        @if ($posList->isEmpty() || $kelasList->isEmpty())
            <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900">
                <p class="font-bold">Data Master Belum Lengkap</p>
                <p class="mt-1">
                    Untuk membuat tagihan massal, pastikan minimal sudah ada
                    <strong>Pos Pembayaran</strong> ({{ $posList->count() }} tersedia),
                    <strong>Kelas</strong> ({{ $kelasList->count() }} tersedia), dan
                    <strong>Siswa Aktif</strong>.
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('tagihan-massal.store') }}" @submit="submitting = true" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @csrf

            {{-- Form Column --}}
            <div class="space-y-5 lg:col-span-2">
                {{-- Step 1: Pos Pembayaran & Nominal --}}
                <div class="card p-6">
                    <div class="mb-4 flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">1</span>
                        <h2 class="text-base font-bold text-slate-900">Pilih Pos Pembayaran &amp; Nominal</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label">Pos Pembayaran <span class="text-red-600">*</span></label>
                            <select name="pos_pembayaran_id" x-model="posId" @change="onPosChange()" class="form-input" required>
                                <option value="">-- Pilih Pos Pembayaran --</option>
                                @foreach ($posList as $p)
                                    <option value="{{ $p->id }}">
                                        {{ $p->nama_pos }} ({{ ucfirst($p->tipe) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('pos_pembayaran_id')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="form-label">Nominal per Tagihan (Rp) <span class="text-red-600">*</span></label>
                            <input type="number" name="nominal_tagihan" x-model="nominal" step="0.01" min="0" placeholder="250000" class="form-input" required>
                            @error('nominal_tagihan')<p class="form-error">{{ $message }}</p>@enderror
                            <p class="mt-1 text-xs text-slate-500">Otomatis terisi dari nominal default pos pembayaran (dapat diubah).</p>
                        </div>
                    </div>
                </div>

                {{-- Step 2: Target Siswa --}}
                <div class="card p-6">
                    <div class="mb-4 flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">2</span>
                        <h2 class="text-base font-bold text-slate-900">Target Siswa Aktif</h2>
                    </div>

                    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <label
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3.5 text-sm font-bold transition"
                            :class="targetType === 'kelas' ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                        >
                            <input type="radio" name="target_type" value="kelas" x-model="targetType" class="text-emerald-700 focus:ring-emerald-600">
                            Satu Kelas
                        </label>
                        <label
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3.5 text-sm font-bold transition"
                            :class="targetType === 'angkatan' ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                        >
                            <input type="radio" name="target_type" value="angkatan" x-model="targetType" class="text-emerald-700 focus:ring-emerald-600">
                            Satu Angkatan
                        </label>
                        <label
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3.5 text-sm font-bold transition"
                            :class="targetType === 'semua' ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                        >
                            <input type="radio" name="target_type" value="semua" x-model="targetType" class="text-emerald-700 focus:ring-emerald-600">
                            Semua Kelas
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div x-show="targetType === 'kelas'">
                            <label class="form-label">Pilih Kelas <span class="text-red-600">*</span></label>
                            <select name="kelas_id" x-model="kelasId" class="form-input">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">
                                        {{ $k->nama_kelas }} — {{ $k->siswa_count }} siswa aktif
                                    </option>
                                @endforeach
                            </select>
                            @error('kelas_id')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div x-show="targetType === 'angkatan'" x-cloak>
                            <label class="form-label">Pilih Angkatan <span class="text-red-600">*</span></label>
                            <select name="angkatan" x-model="angkatan" class="form-input">
                                <option value="">-- Pilih Angkatan --</option>
                                @foreach ($angkatanList as $ang)
                                    <option value="{{ $ang }}">Angkatan {{ $ang }}</option>
                                @endforeach
                            </select>
                            @error('angkatan')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div x-show="targetType !== 'kelas'" x-cloak>
                            <label class="form-label">Filter Tahun Ajaran</label>
                            <select name="tahun_ajaran_id" x-model="tahunAjaranId" class="form-input">
                                <option value="">Semua Tahun Ajaran</option>
                                @foreach ($tahunAjaranList as $ta)
                                    <option value="{{ $ta->id }}">{{ $ta->nama_tahun }}{{ $ta->is_active ? ' (Aktif)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Step 3: Periode Tagihan --}}
                <div class="card p-6">
                    <div class="mb-4 flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">3</span>
                        <h2 class="text-base font-bold text-slate-900">Periode Tagihan</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label" x-text="isBulanan && modeBulan === 'tahun_ajaran_12' ? 'Tahun Awal Ajaran' : 'Tahun Tagihan'"></label>
                            <input type="number" name="tahun_awal" x-model="tahunAwal" min="2020" max="2100" class="form-input" required>
                            @error('tahun_awal')<p class="form-error">{{ $message }}</p>@enderror
                            <p x-show="isBulanan && modeBulan === 'tahun_ajaran_12'" class="mt-1 text-xs text-slate-500">
                                Periode otomatis: Juli–Desember <strong x-text="tahunAwal"></strong> s/d Januari–Juni <strong x-text="Number(tahunAwal) + 1"></strong>.
                            </p>
                        </div>

                        <div x-show="isBulanan">
                            <label class="form-label">Mode Bulan</label>
                            <select name="mode_bulan" x-model="modeBulan" class="form-input">
                                <option value="tahun_ajaran_12">12 Bulan Tahun Ajaran (Jul – Jun)</option>
                                <option value="kalender_12">12 Bulan Kalender (Jan – Des)</option>
                                <option value="pilih_bulan">Pilih Bulan Tertentu</option>
                            </select>
                        </div>
                    </div>

                    <div x-show="isBulanan && modeBulan === 'pilih_bulan'" x-cloak class="mt-4">
                        <label class="form-label">Pilih Bulan yang Akan Dibuat:</label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach (\App\Support\FormatHelper::NAMA_BULAN as $num => $label)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-emerald-50">
                                    <input type="checkbox" name="bulan_terpilih[]" value="{{ $num }}" x-model="bulanTerpilih" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('bulan_terpilih')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="selectedPos && !isBulanan" x-cloak class="mt-4 rounded-xl border border-teal-200 bg-teal-50 p-3.5 text-xs font-medium text-teal-900">
                        Pos pembayaran bertipe <strong>Bebas</strong>. Sistem akan membuat <strong>1 tagihan bebas</strong> per siswa aktif pada tahun yang dipilih (bisa dicicil saat pembayaran).
                    </div>
                </div>
            </div>

            {{-- Summary Sidebar Card --}}
            <div class="lg:col-span-1">
                <div class="card sticky top-24 overflow-hidden">
                    <div class="bg-emerald-900 px-5 py-4 text-white">
                        <h3 class="text-base font-bold">Ringkasan Estimasi</h3>
                        <p class="text-xs text-emerald-200">Periksa kembali sebelum generate</p>
                    </div>
                    <div class="space-y-3 p-5 text-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-slate-600">Pos Pembayaran</span>
                            <span class="font-bold text-slate-900" x-text="selectedPos ? selectedPos.nama_pos : '-'"></span>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-slate-600">Tipe</span>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold capitalize text-emerald-800" x-text="selectedPos ? selectedPos.tipe : '-'"></span>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-slate-600">Siswa Aktif Terpilih</span>
                            <span class="font-bold text-slate-900" x-text="estimatedSiswa + ' siswa'"></span>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-slate-600">Jumlah Periode / Siswa</span>
                            <span class="font-bold text-slate-900" x-text="estimatedPeriode + ' tagihan'"></span>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-slate-600">Total Baris Tagihan</span>
                            <span class="font-extrabold text-emerald-800" x-text="estimatedTotalTagihan.toLocaleString('id-ID') + ' tagihan'"></span>
                        </div>
                        <div class="rounded-xl bg-emerald-50 p-3.5">
                            <p class="text-xs font-semibold text-emerald-800">Estimasi Total Nilai Tagihan</p>
                            <p class="mt-1 text-2xl font-extrabold text-emerald-950" x-text="formatRupiah(estimatedNominal)"></p>
                        </div>

                        <p class="text-xs text-slate-500">
                            Tagihan yang sudah pernah dibuat untuk siswa, pos, bulan, dan tahun yang sama akan otomatis <strong>dilewati</strong> (anti duplikat).
                        </p>

                        <button
                            type="submit"
                            :disabled="submitting || estimatedSiswa === 0 || estimatedPeriode === 0"
                            class="btn-primary mt-2 w-full py-3"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                            <span x-text="submitting ? 'Memproses...' : 'Generate Tagihan Sekarang'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

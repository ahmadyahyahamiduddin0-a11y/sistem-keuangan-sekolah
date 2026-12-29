<x-app-layout>
    <x-slot name="title">Pengaturan WhatsApp Gateway</x-slot>
    <x-slot name="header">Sistem &middot; Pengaturan WhatsApp Gateway</x-slot>

    <div
        x-data="{
            tab: @js(($errors->has('wa_template_kuitansi') || $errors->has('wa_template_pengingat')) && ! ($errors->has('wa_gateway_provider') || $errors->has('wa_gateway_url') || $errors->has('wa_gateway_api_key') || $errors->has('wa_gateway_sender')) ? 'templates' : 'gateway'),
            showApiKey: false,
            provider: @js(old('wa_gateway_provider', $config['wa_gateway_provider'])),
            url: @js(old('wa_gateway_url', $config['wa_gateway_url'])),
            tplKuitansi: @js(old('wa_template_kuitansi', $config['wa_template_kuitansi'])),
            tplPengingat: @js(old('wa_template_pengingat', $config['wa_template_pengingat'])),
            sample: @js($sampleData),
            insertPlaceholder(targetRef, targetProp, token) {
                const el = this.$refs[targetRef];
                if (!el) {
                    this[targetProp] += token;
                    return;
                }
                const start = el.selectionStart ?? this[targetProp].length;
                const end = el.selectionEnd ?? start;
                const val = this[targetProp] || '';
                this[targetProp] = val.substring(0, start) + token + val.substring(end);
                this.$nextTick(() => {
                    el.focus();
                    el.setSelectionRange(start + token.length, start + token.length);
                });
            },
            renderPreview(template) {
                let text = template || '';
                Object.entries(this.sample).forEach(([k, v]) => {
                    text = text.split('{' + k + '}').join(v);
                });
                return text;
            },
            onProviderChange() {
                if (this.provider === 'fonnte' && (!this.url || this.url.trim() === '')) {
                    this.url = 'https://api.fonnte.com/send';
                }
            }
        }"
    >
        {{-- Page Header --}}
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan WhatsApp Gateway</h1>
                <p class="mt-1 text-sm text-slate-600">Konfigurasi API REST WhatsApp (Fonnte/Generic), toggle notifikasi otomatis via Laravel Queue, dan manajemen template pesan dinamis.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('whatsapp.logs') }}" class="btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                    </svg>
                    Log Pengiriman WA
                    @if ($logStats['gagal'] > 0)
                        <span class="rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $logStats['gagal'] }}</span>
                    @endif
                </a>
            </div>
        </div>

        {{-- Mini Status Strip --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Status Gateway</p>
                <div class="mt-1.5 flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full {{ $config['wa_gateway_enabled'] ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    <span class="text-sm font-extrabold {{ $config['wa_gateway_enabled'] ? 'text-emerald-700' : 'text-slate-600' }}">
                        {{ $config['wa_gateway_enabled'] ? 'AKTIF (ON)' : 'NONAKTIF (OFF)' }}
                    </span>
                </div>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Antrean (Pending)</p>
                <p class="mt-1 text-xl font-extrabold text-amber-700">{{ number_format($logStats['pending'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Berhasil Terkirim</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ number_format($logStats['terkirim'], 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold text-slate-500">Gagal Terkirim</p>
                <p class="mt-1 text-xl font-extrabold {{ $logStats['gagal'] > 0 ? 'text-red-600' : 'text-slate-900' }}">{{ number_format($logStats['gagal'], 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="mb-5 flex gap-2 border-b border-slate-200">
            <button
                type="button"
                @click="tab = 'gateway'"
                class="border-b-2 px-4 py-2.5 text-sm font-bold transition"
                :class="tab === 'gateway' ? 'border-emerald-700 text-emerald-800' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
                1. Koneksi &amp; Toggle Notifikasi
            </button>
            <button
                type="button"
                @click="tab = 'templates'"
                class="border-b-2 px-4 py-2.5 text-sm font-bold transition"
                :class="tab === 'templates' ? 'border-emerald-700 text-emerald-800' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
                2. Template Pesan Dinamis
            </button>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            {{-- Main Form --}}
            <form method="POST" action="{{ route('whatsapp.settings.update') }}" class="space-y-6 xl:col-span-2">
                @csrf
                @method('PUT')

                {{-- Tab 1: Gateway & Toggles --}}
                <div x-show="tab === 'gateway'" class="space-y-6">
                    <div class="card p-6">
                        <h2 class="mb-1 text-base font-bold text-slate-900">Konfigurasi API Gateway</h2>
                        <p class="mb-5 text-xs text-slate-500">Mendukung struktur endpoint REST API <strong>Fonnte</strong> maupun provider generic dengan Bearer Token.</p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="form-label">Provider Gateway <span class="text-red-600">*</span></label>
                                <select name="wa_gateway_provider" x-model="provider" @change="onProviderChange()" class="form-input">
                                    <option value="fonnte">Fonnte (Header Authorization + Form Data)</option>
                                    <option value="generic">Generic REST (Bearer Token + JSON)</option>
                                </select>
                                @error('wa_gateway_provider')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="form-label">Nomor Pengirim / Device (Opsional)</label>
                                <input type="text" name="wa_gateway_sender" value="{{ old('wa_gateway_sender', $config['wa_gateway_sender']) }}" placeholder="Contoh: 081234567890" class="form-input">
                                @error('wa_gateway_sender')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="form-label">URL Endpoint API <span class="text-red-600">*</span></label>
                                <input type="url" name="wa_gateway_url" x-model="url" placeholder="https://api.fonnte.com/send" class="form-input font-mono text-xs" required>
                                @error('wa_gateway_url')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="form-label">
                                    API Token
                                    @if ($config['wa_gateway_api_key'] !== '')
                                        <span class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">Sudah Tersimpan</span>
                                    @endif
                                </label>
                                <div class="relative">
                                    <input
                                        :type="showApiKey ? 'text' : 'password'"
                                        name="wa_gateway_api_key"
                                        placeholder="{{ $config['wa_gateway_api_key'] !== '' ? 'Biarkan kosong jika tidak ingin mengubah token' : 'Masukkan API Token dari dashboard Fonnte / provider Anda' }}"
                                        class="form-input pr-24 font-mono text-xs"
                                        autocomplete="off"
                                    >
                                    <button
                                        type="button"
                                        @click="showApiKey = !showApiKey"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100"
                                        x-text="showApiKey ? 'Tutup' : 'Lihat'"
                                    ></button>
                                </div>
                                @if ($config['wa_gateway_api_key'] !== '')
                                    <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                        <input type="checkbox" name="clear_api_key" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                        Hapus API Token yang tersimpan
                                    </label>
                                @endif
                                @error('wa_gateway_api_key')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- Toggles ON/OFF --}}
                    <div class="card p-6">
                        <h2 class="mb-1 text-base font-bold text-slate-900">Kontrol Pengiriman Otomatis</h2>
                        <p class="mb-4 text-xs text-slate-500">Semua pesan dikirim di latar belakang menggunakan <strong>Laravel Queue (driver database)</strong> sehingga halaman kasir tetap instan.</p>

                        <div class="divide-y divide-slate-100">
                            <label class="flex cursor-pointer items-center justify-between gap-4 py-3.5">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Aktifkan WhatsApp Gateway (Master Switch)</p>
                                    <p class="text-xs text-slate-500">Jika dimatikan, tidak ada pesan otomatis yang akan dikirim ke API.</p>
                                </div>
                                <input type="checkbox" name="wa_gateway_enabled" value="1" class="h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" {{ old('wa_gateway_enabled', $config['wa_gateway_enabled']) ? 'checked' : '' }}>
                            </label>

                            <label class="flex cursor-pointer items-center justify-between gap-4 py-3.5">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Notifikasi Kuitansi Pembayaran Otomatis</p>
                                    <p class="text-xs text-slate-500">Otomatis memasukkan pesan kuitansi ke antrean setiap kali transaksi kasir berhasil disimpan.</p>
                                </div>
                                <input type="checkbox" name="wa_notif_kuitansi_enabled" value="1" class="h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" {{ old('wa_notif_kuitansi_enabled', $config['wa_notif_kuitansi_enabled']) ? 'checked' : '' }}>
                            </label>

                            <label class="flex cursor-pointer items-center justify-between gap-4 py-3.5">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Notifikasi Pengingat Tunggakan SPP</p>
                                    <p class="text-xs text-slate-500">Mengizinkan command terjadwal <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px]">php artisan wa:pengingat-tunggakan</code> mengirim pengingat.</p>
                                </div>
                                <input type="checkbox" name="wa_notif_pengingat_enabled" value="1" class="h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" {{ old('wa_notif_pengingat_enabled', $config['wa_notif_pengingat_enabled']) ? 'checked' : '' }}>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Template Pesan Dinamis --}}
                <div x-show="tab === 'templates'" x-cloak class="space-y-6">
                    {{-- Template Kuitansi --}}
                    <div class="card p-6">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Template Pesan Kuitansi Pembayaran</h2>
                                <p class="text-xs text-slate-500">Klik placeholder di bawah untuk menyisipkan otomatis ke posisi kursor.</p>
                            </div>
                            <button
                                type="button"
                                @click="tplKuitansi = @js(\App\Services\WhatsappService::defaultTemplateKuitansi())"
                                class="text-xs font-semibold text-emerald-700 hover:underline"
                            >
                                Reset Default
                            </button>
                        </div>

                        <div class="mb-3 flex flex-wrap gap-1.5">
                            @foreach ($placeholdersKuitansi as $token => $desc)
                                <button
                                    type="button"
                                    title="{{ $desc }}"
                                    @click="insertPlaceholder('tplKuitansiRef', 'tplKuitansi', @js($token))"
                                    class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-1 font-mono text-[11px] font-bold text-emerald-800 transition hover:bg-emerald-100"
                                >
                                    {{ $token }}
                                </button>
                            @endforeach
                        </div>

                        <textarea
                            x-ref="tplKuitansiRef"
                            name="wa_template_kuitansi"
                            x-model="tplKuitansi"
                            rows="9"
                            class="form-input font-mono text-xs"
                            required
                        ></textarea>
                        @error('wa_template_kuitansi')<p class="form-error">{{ $message }}</p>@enderror

                        <div class="mt-3 rounded-xl border border-slate-200 bg-emerald-50/40 p-4">
                            <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-800">Pratinjau Pesan Kuitansi</p>
                            <pre class="whitespace-pre-wrap font-sans text-xs leading-relaxed text-slate-800" x-text="renderPreview(tplKuitansi)"></pre>
                        </div>
                    </div>

                    {{-- Template Pengingat --}}
                    <div class="card p-6">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Template Pesan Pengingat Tunggakan SPP</h2>
                                <p class="text-xs text-slate-500">Digunakan oleh command terjadwal <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px]">wa:pengingat-tunggakan</code>.</p>
                            </div>
                            <button
                                type="button"
                                @click="tplPengingat = @js(\App\Services\WhatsappService::defaultTemplatePengingat())"
                                class="text-xs font-semibold text-emerald-700 hover:underline"
                            >
                                Reset Default
                            </button>
                        </div>

                        <div class="mb-3 flex flex-wrap gap-1.5">
                            @foreach ($placeholdersPengingat as $token => $desc)
                                <button
                                    type="button"
                                    title="{{ $desc }}"
                                    @click="insertPlaceholder('tplPengingatRef', 'tplPengingat', @js($token))"
                                    class="rounded-md border border-teal-200 bg-teal-50 px-2 py-1 font-mono text-[11px] font-bold text-teal-800 transition hover:bg-teal-100"
                                >
                                    {{ $token }}
                                </button>
                            @endforeach
                        </div>

                        <textarea
                            x-ref="tplPengingatRef"
                            name="wa_template_pengingat"
                            x-model="tplPengingat"
                            rows="8"
                            class="form-input font-mono text-xs"
                            required
                        ></textarea>
                        @error('wa_template_pengingat')<p class="form-error">{{ $message }}</p>@enderror

                        <div class="mt-3 rounded-xl border border-slate-200 bg-teal-50/40 p-4">
                            <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-teal-800">Pratinjau Pesan Pengingat</p>
                            <pre class="whitespace-pre-wrap font-sans text-xs leading-relaxed text-slate-800" x-text="renderPreview(tplPengingat)"></pre>
                        </div>
                    </div>
                </div>

                {{-- Submit Bar --}}
                <div class="flex items-center justify-end gap-3">
                    <button type="submit" class="btn-primary px-6 py-3">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        Simpan Pengaturan &amp; Template
                    </button>
                </div>
            </form>

            {{-- Side Panel: Uji Coba & Panduan Queue --}}
            <div class="space-y-5 xl:col-span-1">
                <div class="card overflow-hidden">
                    <div class="bg-emerald-900 px-5 py-4 text-white">
                        <h3 class="text-base font-bold">Uji Coba Kirim Pesan</h3>
                        <p class="text-xs text-emerald-200">Masukkan 1 pesan tes ke antrean queue database.</p>
                    </div>
                    <form method="POST" action="{{ route('whatsapp.test') }}" class="space-y-3.5 p-5">
                        @csrf
                        <div>
                            <label class="form-label text-xs">Nomor WhatsApp Tujuan <span class="text-red-600">*</span></label>
                            <input type="text" name="no_tujuan_test" placeholder="081234567890" class="form-input py-2 text-sm" required>
                            @error('no_tujuan_test')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label text-xs">Isi Pesan (Opsional)</label>
                            <textarea name="isi_pesan_test" rows="3" placeholder="Kosongkan untuk pesan uji coba standar..." class="form-input py-2 text-xs"></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full py-2.5 text-xs">
                            Kirim Pesan Uji Coba (Queue)
                        </button>
                    </form>
                </div>

                <div class="card p-5">
                    <h3 class="text-sm font-bold text-slate-900">Menjalankan Queue &amp; Scheduler</h3>
                    <p class="mt-1 text-xs text-slate-600">Karena memakai driver <code class="rounded bg-slate-100 px-1 py-0.5 font-mono">database</code>, jalankan worker berikut di server:</p>

                    <div class="mt-3 space-y-2.5">
                        <div>
                            <p class="text-[11px] font-bold text-slate-700">1. Queue Worker (proses kirim WA):</p>
                            <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 px-3 py-2 font-mono text-[11px] text-emerald-300">php artisan queue:work --tries=2</pre>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-700">2. Uji Simulasi Pengingat SPP:</p>
                            <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 px-3 py-2 font-mono text-[11px] text-emerald-300">php artisan wa:pengingat-tunggakan --dry-run</pre>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-700">3. Jalankan Pengingat Manual:</p>
                            <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 px-3 py-2 font-mono text-[11px] text-emerald-300">php artisan wa:pengingat-tunggakan</pre>
                        </div>
                    </div>

                    <p class="mt-3 text-[11px] text-slate-500">
                        Jadwal otomatis aktif setiap <strong>tanggal 10 pukul 08:00</strong> (dengan jeda <strong>10 detik</strong> antar pesan) melalui Laravel Scheduler (<code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px]">php artisan schedule:run</code>).
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

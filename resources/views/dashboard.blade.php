<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="header">Dashboard</x-slot>

    {{-- Welcome Banner --}}
    <div class="mb-6 overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-900 via-emerald-800 to-emerald-700 p-6 text-white shadow-md">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-200">Selamat Datang</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ auth()->user()->name }}</h1>
                <p class="mt-1 text-sm text-emerald-100">
                    Anda masuk sebagai <span class="font-bold text-white">{{ \App\Support\FormatHelper::labelRole(auth()->user()->getRoleNames()->first() ?? '') }}</span>.
                    @if ($tahunAktif)
                        Tahun ajaran aktif saat ini: <span class="font-bold text-white">{{ $tahunAktif->nama_tahun }}</span>.
                    @else
                        Belum ada tahun ajaran aktif yang ditetapkan.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                @hasanyrole('super_admin|tata_usaha|bendahara')
                    <a href="{{ route('kasir.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-emerald-900 shadow-sm transition hover:bg-emerald-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                        </svg>
                        Buka Kasir
                    </a>
                @endhasanyrole
                @hasanyrole('super_admin|bendahara')
                    <a href="{{ route('tagihan-massal.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                        </svg>
                        Generate Tagihan
                    </a>
                @endhasanyrole
            </div>
        </div>
    </div>

    {{-- Metric Cards --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-600">Siswa Aktif</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ number_format($totalSiswaAktif, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs font-medium text-slate-500">Terdaftar di seluruh kelas</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-600">Total Kelas</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ number_format($totalKelas, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs font-medium text-slate-500">{{ $tahunAktif ? 'Tahun ajaran ' . $tahunAktif->nama_tahun : 'Semua tahun ajaran' }}</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-600">Pos Pembayaran</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ number_format($totalPosPembayaran, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs font-medium text-slate-500">Jenis tagihan bulanan &amp; bebas</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-600">Total Sisa Tagihan</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ \App\Support\FormatHelper::rupiah($nominalPiutang) }}</p>
            <p class="mt-1 text-xs font-medium text-slate-500">{{ number_format($totalTagihanBelumLunas, 0, ',', '.') }} tagihan belum lunas</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Ringkasan Kelas --}}
        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Ringkasan Kelas</h2>
                    <p class="text-xs text-slate-500">Jumlah siswa aktif per rombongan belajar</p>
                </div>
                <a href="{{ route('kelas.index') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                    Lihat Semua &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">Kelas</th>
                            <th class="table-th">Jurusan</th>
                            <th class="table-th">Tahun Ajaran</th>
                            <th class="table-th text-right">Siswa Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($kelasSummary as $kelas)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="table-td font-bold text-slate-900">{{ $kelas->nama_kelas }}</td>
                                <td class="table-td text-slate-600">{{ $kelas->jurusan ?? '-' }}</td>
                                <td class="table-td text-slate-600">{{ $kelas->tahunAjaran->nama_tahun ?? '-' }}</td>
                                <td class="table-td text-right font-bold text-emerald-800">{{ $kelas->siswa_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada data kelas. Mulai dengan menambahkan <strong>Tahun Ajaran</strong> lalu <strong>Kelas &amp; Jurusan</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Akses Cepat Master Data --}}
        <div class="card p-5">
            <h2 class="text-base font-bold text-slate-900">Langkah Penyiapan Awal</h2>
            <p class="mt-1 text-xs text-slate-500">Urutan singkat menyiapkan data sebelum mencatat pembayaran.</p>

            <div class="mt-4 space-y-3">
                <a href="{{ route('tahun-ajaran.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">1</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Tahun Ajaran</p>
                        <p class="truncate text-xs text-slate-500">Tambah &amp; aktifkan satu tahun ajaran</p>
                    </div>
                </a>

                <a href="{{ route('kelas.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">2</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Kelas &amp; Jurusan</p>
                        <p class="truncate text-xs text-slate-500">Buat rombel seperti X RPL 1, XI TKJ 1</p>
                    </div>
                </a>

                <a href="{{ route('siswa.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">3</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Data Siswa</p>
                        <p class="truncate text-xs text-slate-500">Input manual atau impor Excel/CSV</p>
                    </div>
                </a>

                @hasanyrole('super_admin|bendahara|kepala_sekolah')
                <a href="{{ route('pos-pembayaran.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/60">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-xs font-bold text-white">4</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900">Pos Pembayaran</p>
                        <p class="truncate text-xs text-slate-500">SPP bulanan &amp; biaya bebas</p>
                    </div>
                </a>
                @endhasanyrole

                @hasanyrole('super_admin|bendahara')
                <a href="{{ route('tagihan-massal.create') }}" class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 transition hover:bg-emerald-100">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-xs font-bold text-white">5</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-emerald-950">Generate Tagihan Massal</p>
                        <p class="truncate text-xs text-emerald-800">Buat tagihan 12 bulan sekali klik</p>
                    </div>
                </a>
                @endhasanyrole
            </div>
        </div>
    </div>
</x-app-layout>

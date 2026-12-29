@php
    $user = auth()->user();
    $namaSekolah = \App\Models\Setting::getValue('nama_sekolah', config('app.name'));
    $taglineSekolah = \App\Models\Setting::getValue('tagline_sekolah', 'Sistem Keuangan Sekolah') ?: 'Sistem Keuangan Sekolah';
    $alamatSekolah = \App\Models\Setting::getValue('alamat_sekolah', '');
    $logoUrl = \App\Support\ThemeHelper::logoUrl();
    $themeCssVars = \App\Support\ThemeHelper::cssVariablesInline();
    $tahunAktif = \App\Models\TahunAjaran::active()->first();
    $roleName = $user?->getRoleNames()->first() ?? 'pengguna';
    $roleLabel = \App\Support\FormatHelper::labelRole($roleName);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="{{ $themeCssVars }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — ' : '' }}{{ $namaSekolah }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900" x-data="{ sidebarOpen: false }">
        <x-toast />

        <div class="flex min-h-screen">
            {{-- Mobile Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-xs lg:hidden"
            ></div>

            {{-- Sidebar --}}
            @include('layouts.sidebar', [
                'namaSekolah' => $namaSekolah,
                'taglineSekolah' => $taglineSekolah,
                'logoUrl' => $logoUrl,
                'roleLabel' => $roleLabel,
                'user' => $user,
            ])

            {{-- Main Column --}}
            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Topbar --}}
                <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-100 lg:hidden"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            @isset($header)
                                <div class="truncate text-lg font-bold tracking-tight text-slate-900">
                                    {{ $header }}
                                </div>
                            @endisset
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        @if ($tahunAktif)
                            <span class="hidden items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800 sm:inline-flex">
                                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                TA {{ $tahunAktif->nama_tahun }}
                            </span>
                        @else
                            <a
                                href="{{ route('tahun-ajaran.index') }}"
                                class="hidden items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800 hover:bg-amber-100 sm:inline-flex"
                            >
                                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                Belum ada TA Aktif
                            </a>
                        @endif

                        {{-- Profile Dropdown --}}
                        <div class="relative" x-data="{ open: false }">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-left transition hover:bg-slate-50"
                            >
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-700 text-xs font-bold text-white">
                                    {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                                </div>
                                <div class="hidden md:block">
                                    <p class="text-xs font-bold leading-tight text-slate-900">{{ $user->name }}</p>
                                    <p class="text-[11px] font-medium text-emerald-700">{{ $roleLabel }}</p>
                                </div>
                                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                x-transition
                                class="absolute right-0 mt-2 w-52 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg"
                            >
                                <div class="border-b border-slate-100 px-4 py-2 md:hidden">
                                    <p class="text-sm font-bold text-slate-900">{{ $user->name }}</p>
                                    <p class="text-xs font-medium text-emerald-700">{{ $roleLabel }}</p>
                                </div>
                                <a
                                    href="{{ route('profile.edit') }}"
                                    class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"
                                >
                                    Profil Saya
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50"
                                    >
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Content Area --}}
                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>

                <footer class="border-t border-slate-200 bg-white px-4 py-3 text-center text-xs font-medium text-slate-500 sm:px-6 lg:px-8">
                    &copy; {{ date('Y') }} {{ $namaSekolah }}
                    @if ($alamatSekolah) &middot; {{ $alamatSekolah }} @endif
                    &middot; {{ $taglineSekolah }}
                </footer>
            </div>
        </div>
    </body>
</html>

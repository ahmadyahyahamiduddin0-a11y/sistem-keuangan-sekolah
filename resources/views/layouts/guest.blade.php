@php
    $namaSekolah = \App\Models\Setting::getValue('nama_sekolah', config('app.name'));
    $taglineSekolah = \App\Models\Setting::getValue('tagline_sekolah', 'Sistem Keuangan Sekolah') ?: 'Sistem Keuangan Sekolah';
    $alamatSekolah = \App\Models\Setting::getValue('alamat_sekolah', '');
    $logoUrl = \App\Support\ThemeHelper::logoUrl();
    $themeCssVars = \App\Support\ThemeHelper::cssVariablesInline();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="{{ $themeCssVars }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk — {{ $namaSekolah }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900">
        <div class="theme-login-bg flex min-h-screen flex-col items-center justify-center px-4 py-10">
            <div class="mb-6 flex flex-col items-center text-center">
                @if ($logoUrl)
                    <div class="mb-3 flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 shadow-lg">
                        <img src="{{ $logoUrl }}" alt="Logo {{ $namaSekolah }}" class="h-full w-full object-contain">
                    </div>
                @else
                    <div class="theme-accent-box mb-3 flex h-14 w-14 items-center justify-center rounded-2xl shadow-lg">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                        </svg>
                    </div>
                @endif
                <h1 class="text-xl font-extrabold text-white">{{ $namaSekolah }}</h1>
                <p class="text-sm font-medium text-white/80">{{ $taglineSekolah }}</p>
                @if ($alamatSekolah)
                    <p class="mt-1 max-w-md text-xs text-white/65">{{ $alamatSekolah }}</p>
                @endif
            </div>

            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-white/20 bg-white p-6 shadow-2xl sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>

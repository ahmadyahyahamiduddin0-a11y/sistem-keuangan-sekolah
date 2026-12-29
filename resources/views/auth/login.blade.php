<x-guest-layout>
    <div class="mb-5">
        <h2 class="text-xl font-extrabold text-slate-900">Masuk ke Aplikasi</h2>
        <p class="mt-1 text-sm text-slate-600">Gunakan akun staf atau admin yang telah terdaftar.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" class="form-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="admin@sekolah.test">
            @error('email')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="form-label">Kata Sandi</label>
            <input id="password" class="form-input" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            @error('password')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" name="remember">
                <span class="text-sm font-medium text-slate-600">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 hover:underline" href="{{ route('password.request') }}">
                    Lupa sandi?
                </a>
            @endif
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">
            Masuk
        </button>
    </form>

    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-900">
        <p class="font-bold">Akun Demo (password: <code>password</code>):</p>
        <ul class="mt-1 space-y-0.5 text-emerald-800">
            <li>Super Admin: <code>admin@sekolah.test</code></li>
            <li>Tata Usaha: <code>tu@sekolah.test</code></li>
            <li>Bendahara: <code>bendahara@sekolah.test</code></li>
            <li>Kepala Sekolah: <code>kepsek@sekolah.test</code></li>
            <li>Siswa / Wali: <code>ahmad.fauzi@siswa.test</code></li>
        </ul>
    </div>
</x-guest-layout>

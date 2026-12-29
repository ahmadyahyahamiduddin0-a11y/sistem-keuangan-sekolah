<?php

namespace App\Http\Controllers;

use App\Models\KasUmum;
use App\Models\Pembayaran;
use App\Models\Siswa;
use App\Models\User;
use App\Support\FormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public const AVAILABLE_ROLES = [
        'super_admin',
        'tata_usaha',
        'bendahara',
        'kepala_sekolah',
        'siswa',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $users = User::with(['roles', 'siswa.kelas'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, self::AVAILABLE_ROLES, true), fn ($q) => $q->role($roleFilter))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roleCounts = [];
        foreach (self::AVAILABLE_ROLES as $roleName) {
            $roleCounts[$roleName] = User::role($roleName)->count();
        }

        $roleOptions = collect(self::AVAILABLE_ROLES)
            ->mapWithKeys(fn (string $r) => [$r => FormatHelper::labelRole($r)])
            ->all();

        $siswaList = Siswa::with('kelas')->orderBy('nama_lengkap')->get(['id', 'user_id', 'kelas_id', 'nis', 'nama_lengkap']);

        return view('admin.users.index', compact(
            'users',
            'search',
            'roleFilter',
            'roleCounts',
            'roleOptions',
            'siswaList',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(self::AVAILABLE_ROLES)],
            'siswa_id' => ['nullable', 'exists:siswa,id'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $siswaToLink = null;
        if ($validated['role'] === 'siswa' && filled($validated['siswa_id'] ?? null)) {
            $siswaToLink = Siswa::findOrFail((int) $validated['siswa_id']);
            if ($siswaToLink->user_id !== null) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', "Siswa {$siswaToLink->nama_lengkap} sudah ditautkan ke akun lain.");
            }
        }

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([$validated['role']]);

        if ($siswaToLink) {
            $siswaToLink->update(['user_id' => $user->id]);
        }

        activity('manajemen_user')
            ->causedBy($request->user())
            ->performedOn($user)
            ->event('created')
            ->withProperties([
                'name' => $user->name,
                'email' => $user->email,
                'role' => $validated['role'],
            ])
            ->log("Menambahkan pengguna baru {$user->name} ({$user->email}) dengan role " . FormatHelper::labelRole($validated['role']) . '.');

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(self::AVAILABLE_ROLES)],
            'siswa_id' => ['nullable', 'exists:siswa,id'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email tersebut sudah digunakan pengguna lain.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $oldRole = $user->getRoleNames()->first() ?? '';

        // Cegah super_admin terakhir menurunkan role-nya sendiri
        if ($oldRole === 'super_admin' && $validated['role'] !== 'super_admin' && User::role('super_admin')->count() <= 1) {
            return redirect()
                ->back()
                ->with('error', 'Tidak dapat mengubah role Super Admin terakhir di sistem.');
        }

        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $oldRole,
        ];

        $updatePayload = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
        ];

        $passwordChanged = false;
        if (filled($validated['password'] ?? null)) {
            $updatePayload['password'] = Hash::make($validated['password']);
            $passwordChanged = true;
        }

        $user->update($updatePayload);
        $user->syncRoles([$validated['role']]);

        if ($validated['role'] === 'siswa' && filled($validated['siswa_id'] ?? null)) {
            $targetSiswa = Siswa::findOrFail((int) $validated['siswa_id']);
            if ($targetSiswa->user_id !== null && (int) $targetSiswa->user_id !== (int) $user->id) {
                return redirect()
                    ->back()
                    ->with('error', "Siswa {$targetSiswa->nama_lengkap} sudah ditautkan ke akun lain.");
            }
        }

        Siswa::where('user_id', $user->id)->update(['user_id' => null]);
        if ($validated['role'] === 'siswa' && filled($validated['siswa_id'] ?? null)) {
            Siswa::where('id', (int) $validated['siswa_id'])->update(['user_id' => $user->id]);
        }

        activity('manajemen_user')
            ->causedBy($request->user())
            ->performedOn($user)
            ->event('updated')
            ->withProperties([
                'old' => $oldData,
                'new' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $validated['role'],
                ],
                'password_changed' => $passwordChanged,
            ])
            ->log("Memperbarui data pengguna {$user->name} ({$user->email}).");

        return redirect()
            ->route('users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return redirect()
                ->back()
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->hasRole('super_admin') && User::role('super_admin')->count() <= 1) {
            return redirect()
                ->back()
                ->with('error', 'Tidak dapat menghapus Super Admin terakhir di sistem.');
        }

        $hasFinancialRecords = Pembayaran::withTrashed()->where('user_id', $user->id)->exists()
            || KasUmum::withTrashed()->where('user_id', $user->id)->exists();

        if ($hasFinancialRecords) {
            return redirect()
                ->back()
                ->with('error', "Pengguna {$user->name} tidak dapat dihapus karena masih tercatat pada riwayat pembayaran atau kas umum.");
        }

        $snapshot = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first() ?? '-',
        ];

        $user->delete();

        activity('manajemen_user')
            ->causedBy($request->user())
            ->event('deleted')
            ->withProperties($snapshot)
            ->log("Menghapus pengguna {$snapshot['name']} ({$snapshot['email']}).");

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$snapshot['name']} berhasil dihapus.");
    }
}

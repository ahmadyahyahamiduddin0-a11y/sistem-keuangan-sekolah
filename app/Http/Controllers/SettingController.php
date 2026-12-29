<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\ThemeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'nama_sekolah' => Setting::getValue('nama_sekolah', config('app.name')),
            'tagline_sekolah' => Setting::getValue('tagline_sekolah', 'Sistem Keuangan Sekolah'),
            'npsn' => Setting::getValue('npsn', ''),
            'alamat_sekolah' => Setting::getValue('alamat_sekolah', ''),
            'telepon_sekolah' => Setting::getValue('telepon_sekolah', ''),
            'email_sekolah' => Setting::getValue('email_sekolah', ''),
            'website_sekolah' => Setting::getValue('website_sekolah', ''),
            'logo_sekolah' => Setting::getValue('logo_sekolah'),
            'warna_tema' => ThemeHelper::activeKey(),
            'nama_kepala_sekolah' => Setting::getValue('nama_kepala_sekolah', ''),
            'nip_kepala_sekolah' => Setting::getValue('nip_kepala_sekolah', ''),
            'nama_bendahara' => Setting::getValue('nama_bendahara', ''),
            'nip_bendahara' => Setting::getValue('nip_bendahara', ''),
            'prefix_kuitansi' => Setting::getValue('prefix_kuitansi', 'KWT'),
            'prefix_kas_masuk' => Setting::getValue('prefix_kas_masuk', 'KM'),
            'prefix_kas_keluar' => Setting::getValue('prefix_kas_keluar', 'KK'),
        ];

        $themes = ThemeHelper::THEMES;
        $logoUrl = ThemeHelper::logoUrl();

        return view('admin.settings.index', compact('settings', 'themes', 'logoUrl'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'tagline_sekolah' => ['nullable', 'string', 'max:100'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'alamat_sekolah' => ['nullable', 'string', 'max:500'],
            'telepon_sekolah' => ['nullable', 'string', 'max:50'],
            'email_sekolah' => ['nullable', 'email', 'max:150'],
            'website_sekolah' => ['nullable', 'string', 'max:150'],
            'warna_tema' => ['required', Rule::in(array_keys(ThemeHelper::THEMES))],
            'logo_sekolah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
            'nama_kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:50'],
            'nama_bendahara' => ['nullable', 'string', 'max:150'],
            'nip_bendahara' => ['nullable', 'string', 'max:50'],
            'prefix_kuitansi' => ['required', 'string', 'max:15', 'alpha_num'],
            'prefix_kas_masuk' => ['required', 'string', 'max:15', 'alpha_num'],
            'prefix_kas_keluar' => ['required', 'string', 'max:15', 'alpha_num'],
        ], [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'logo_sekolah.image' => 'Logo harus berupa file gambar.',
            'logo_sekolah.mimes' => 'Format logo harus JPG, PNG, atau WEBP.',
            'logo_sekolah.max' => 'Ukuran logo maksimal 2 MB.',
            'prefix_kuitansi.alpha_num' => 'Prefix kuitansi hanya boleh huruf dan angka.',
            'prefix_kas_masuk.alpha_num' => 'Prefix kas masuk hanya boleh huruf dan angka.',
            'prefix_kas_keluar.alpha_num' => 'Prefix kas keluar hanya boleh huruf dan angka.',
        ]);

        $textFields = [
            'nama_sekolah',
            'tagline_sekolah',
            'npsn',
            'alamat_sekolah',
            'telepon_sekolah',
            'email_sekolah',
            'website_sekolah',
            'warna_tema',
            'nama_kepala_sekolah',
            'nip_kepala_sekolah',
            'nama_bendahara',
            'nip_bendahara',
        ];

        $oldValues = [];
        $newValues = [];

        foreach ($textFields as $field) {
            $oldValues[$field] = Setting::getValue($field);
            $val = trim((string) ($validated[$field] ?? ''));
            Setting::setValue($field, $val);
            $newValues[$field] = $val;
        }

        foreach (['prefix_kuitansi', 'prefix_kas_masuk', 'prefix_kas_keluar'] as $prefixField) {
            $oldValues[$prefixField] = Setting::getValue($prefixField);
            $val = strtoupper(trim($validated[$prefixField]));
            Setting::setValue($prefixField, $val);
            $newValues[$prefixField] = $val;
        }

        // Upload / Hapus logo sekolah
        $logoAction = 'unchanged';
        $currentLogo = Setting::getValue('logo_sekolah');

        if ($request->hasFile('logo_sekolah')) {
            if ($currentLogo && Storage::disk('local')->exists($currentLogo)) {
                Storage::disk('local')->delete($currentLogo);
            }
            $newLogoPath = $request->file('logo_sekolah')->store('sekolah', 'local');
            Setting::setValue('logo_sekolah', $newLogoPath);
            Setting::setValue('logo_sekolah_version', (string) time());
            $logoAction = 'updated';
        } elseif ($request->boolean('hapus_logo') && $currentLogo) {
            if (Storage::disk('local')->exists($currentLogo)) {
                Storage::disk('local')->delete($currentLogo);
            }
            if (Storage::disk('public')->exists($currentLogo)) {
                Storage::disk('public')->delete($currentLogo);
            }
            Setting::setValue('logo_sekolah', null);
            Setting::setValue('logo_sekolah_version', (string) time());
            $logoAction = 'removed';
        }

        activity('pengaturan_sekolah')
            ->causedBy($request->user())
            ->event('updated')
            ->withProperties([
                'nama_sekolah' => $newValues['nama_sekolah'],
                'alamat_sekolah' => $newValues['alamat_sekolah'],
                'warna_tema' => $newValues['warna_tema'],
                'logo_action' => $logoAction,
                'old_nama_sekolah' => $oldValues['nama_sekolah'],
                'old_warna_tema' => $oldValues['warna_tema'],
            ])
            ->log("Memperbarui profil & tampilan sekolah ({$newValues['nama_sekolah']}).");

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan profil sekolah, logo, dan tampilan berhasil disimpan.');
    }

    /**
     * Sajikan file logo sekolah secara publik agar muncul di halaman login, sidebar, dan laporan.
     */
    public function logo(): StreamedResponse
    {
        $logoPath = Setting::getValue('logo_sekolah');
        abort_if(! $logoPath, 404);

        $disk = Storage::disk('local')->exists($logoPath)
            ? 'local'
            : (Storage::disk('public')->exists($logoPath) ? 'public' : null);

        abort_if($disk === null, 404);

        return Storage::disk($disk)->response($logoPath, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}

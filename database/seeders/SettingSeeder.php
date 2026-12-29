<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            // Profil Sekolah
            'nama_sekolah' => 'SMK Negeri Contoh',
            'npsn' => '12345678',
            'alamat_sekolah' => 'Jl. Pendidikan No. 1, Indonesia',
            'telepon_sekolah' => '021-1234567',
            'email_sekolah' => 'info@sekolah.test',
            'website_sekolah' => 'https://sekolah.test',
            'logo_sekolah' => null,
            'nama_kepala_sekolah' => 'Drs. Budi Santoso, M.Pd.',
            'nip_kepala_sekolah' => '197001011995011001',
            'nama_bendahara' => 'Siti Aminah, S.E.',
            'nip_bendahara' => '198505102010012002',

            // Pengaturan Keuangan
            'prefix_kuitansi' => 'KWT',
            'prefix_kas_masuk' => 'KM',
            'prefix_kas_keluar' => 'KK',
            'no_hp_rekap_harian' => '',

            // Konfigurasi WhatsApp Gateway
            'wa_gateway_enabled' => '0',
            'wa_gateway_provider' => 'fonnte',
            'wa_gateway_url' => 'https://api.fonnte.com/send',
            'wa_gateway_api_key' => '',
            'wa_gateway_sender' => '',
            'wa_notif_kuitansi_enabled' => '1',
            'wa_notif_pengingat_enabled' => '1',
            'wa_template_kuitansi' => \App\Services\WhatsappService::defaultTemplateKuitansi(),
            'wa_template_pengingat' => \App\Services\WhatsappService::defaultTemplatePengingat(),
        ];

        foreach ($defaults as $key => $value) {
            Setting::setValue($key, $value);
        }
    }
}

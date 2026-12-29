<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [
            'super_admin',
            'tata_usaha',
            'bendahara',
            'kepala_sekolah',
            'siswa',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $demoUsers = [
            [
                'name' => 'Super Admin',
                'email' => 'admin@sekolah.test',
                'password' => 'password',
                'role' => 'super_admin',
            ],
            [
                'name' => 'Staf Tata Usaha',
                'email' => 'tu@sekolah.test',
                'password' => 'password',
                'role' => 'tata_usaha',
            ],
            [
                'name' => 'Bendahara Sekolah',
                'email' => 'bendahara@sekolah.test',
                'password' => 'password',
                'role' => 'bendahara',
            ],
            [
                'name' => 'Kepala Sekolah',
                'email' => 'kepsek@sekolah.test',
                'password' => 'password',
                'role' => 'kepala_sekolah',
            ],
        ];

        foreach ($demoUsers as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$data['role']]);
        }
    }
}

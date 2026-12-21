<?php

namespace Database\Seeders;

use App\Models\TechnicalGroup;
use App\Models\TechnicalGroupUnitCategory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Pastikan Grup Teknis Utama tersedia
        $grupTekpol = TechnicalGroup::updateOrCreate(['nama' => 'Tekpol']);
        TechnicalGroupUnitCategory::firstOrCreate([
            'technical_group_id' => $grupTekpol->id,
            'kategori' => 'pks',
        ]);

        $grupTanaman = TechnicalGroup::updateOrCreate(['nama' => 'Tanaman']);
        TechnicalGroupUnitCategory::firstOrCreate([
            'technical_group_id' => $grupTanaman->id,
            'kategori' => 'kebun',
        ]);

        $grupDpm = TechnicalGroup::updateOrCreate(['nama' => 'DPM']);
        TechnicalGroupUnitCategory::firstOrCreate([
            'technical_group_id' => $grupDpm->id,
            'kategori' => 'kebun',
        ]);

        $grupPmo = TechnicalGroup::updateOrCreate(['nama' => 'PMO']);
        TechnicalGroupUnitCategory::firstOrCreate([
            'technical_group_id' => $grupPmo->id,
            'kategori' => 'biogas',
        ]);

        // 2. Superadmin (Akses Penuh ke Seluruh Unit & Fitur Master Data)
        User::updateOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name' => 'Superadmin',
                'username' => 'superadmin',
                'password' => $password,
                'role' => User::ROLE_SUPERADMIN,
                'technical_group_id' => null,
                'unit_id' => null,
            ]
        );

        // 3. Akun Tingkat Bagian (Department Level)
        // a. Tekpol -> Mengakses seluruh unit PKS
        User::updateOrCreate(
            ['email' => 'tekpol@cctv.local'],
            [
                'name' => 'Bagian Tekpol',
                'username' => 'tekpol',
                'password' => $password,
                'role' => User::ROLE_TEKNIS,
                'technical_group_id' => $grupTekpol->id,
                'unit_id' => null,
            ]
        );

        // b. Tanaman -> Mengakses seluruh unit Kebun
        User::updateOrCreate(
            ['email' => 'tanaman@cctv.local'],
            [
                'name' => 'Bagian Tanaman',
                'username' => 'tanaman',
                'password' => $password,
                'role' => User::ROLE_TEKNIS,
                'technical_group_id' => $grupTanaman->id,
                'unit_id' => null,
            ]
        );

        // c. DPM -> Mengakses seluruh unit Kebun
        User::updateOrCreate(
            ['email' => 'dpm@cctv.local'],
            [
                'name' => 'Bagian DPM',
                'username' => 'dpm',
                'password' => $password,
                'role' => User::ROLE_TEKNIS,
                'technical_group_id' => $grupDpm->id,
                'unit_id' => null,
            ]
        );

        // d. PMO -> Mengakses seluruh unit Biogas
        User::updateOrCreate(
            ['email' => 'pmo@cctv.local'],
            [
                'name' => 'Bagian PMO',
                'username' => 'pmo',
                'password' => $password,
                'role' => User::ROLE_TEKNIS,
                'technical_group_id' => $grupPmo->id,
                'unit_id' => null,
            ]
        );

        // 4. Akun Khusus Per-Unit PKS (Unit-Specific Level)
        // Setiap PKS memiliki akun tersendiri yang hanya mengakses unit PKS miliknya
        $pksUnits = Unit::where('kategori', 'pks')->get();
        foreach ($pksUnits as $unit) {
            // Tentukan format username & email yang rapi berdasarkan nama / kode unit
            $slug = Str::slug($unit->nama, '');
            if (Str::contains($slug, 'tanjungmedan')) {
                $username = 'pks.tanjungmedan';
            } elseif (Str::contains($slug, 'seigaluh')) {
                $username = 'pks.seigaluh';
            } else {
                // Contoh: PKS-03 -> pks.03
                $codePart = Str::lower(str_replace('PKS-', '', $unit->kode));
                $username = 'pks.' . $codePart;
            }

            $email = "{$username}@cctv.local";

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => "Staf {$unit->nama}",
                    'username' => $username,
                    'password' => $password,
                    'role' => User::ROLE_TEKNIS,
                    'technical_group_id' => $grupTekpol->id,
                    'unit_id' => $unit->id,
                ]
            );
        }

        // 5. Bersihkan akun generik lama yang sudah dipecah
        User::whereIn('email', [
            'pks@cctv.local',
            'kebun@cctv.local',
            'biogas@cctv.local',
        ])->delete();
    }
}

<?php

namespace Database\Seeders;

use App\Models\TechnicalGroup;
use App\Models\TechnicalGroupUnitCategory;
use Illuminate\Database\Seeder;

class TechnicalGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'Tekpol' => ['pks'],
            'Tanaman' => ['kebun'],
            'DPM' => ['kebun'],
            'PMO' => ['biogas'],
        ];

        foreach ($groups as $nama => $kategoris) {
            $group = TechnicalGroup::updateOrCreate(['nama' => $nama]);

            // Sync categories for this group
            TechnicalGroupUnitCategory::where('technical_group_id', $group->id)->delete();
            foreach ($kategoris as $kategori) {
                TechnicalGroupUnitCategory::create([
                    'technical_group_id' => $group->id,
                    'kategori' => $kategori,
                ]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Camera;
use App\Models\Dvr;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat 20 Unit Kebun (Kebun 1, Kebun 2, dst)
        for ($i = 1; $i <= 20; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $unit = Unit::updateOrCreate(
                ['kode' => "KBN-{$num}"],
                ['nama' => "Kebun {$i}", 'kategori' => 'kebun']
            );

            $this->seedDvrAndCameras($unit, 38040 + ($i - 1), [
                ['ch' => 1, 'lokasi' => 'Pos Satpam Utama', 'kat' => 'Keamanan'],
                ['ch' => 2, 'lokasi' => 'Gerbang Masuk Kebun', 'kat' => 'Gerbang'],
                ['ch' => 3, 'lokasi' => 'Timbangan TBS', 'kat' => 'Timbangan'],
                ['ch' => 4, 'lokasi' => 'Gudang Pupuk & Logistik', 'kat' => 'Gudang'],
            ]);
        }

        // 2. Buat 12 Unit PKS (PKS Tanjung Medan, PKS Sei Galuh, PKS 3, PKS 4, dst)
        $pksCustomNames = [
            1 => 'PKS Tanjung Medan',
            2 => 'PKS Sei Galuh',
        ];

        for ($i = 1; $i <= 12; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $nama = $pksCustomNames[$i] ?? "PKS {$i}";

            $unit = Unit::updateOrCreate(
                ['kode' => "PKS-{$num}"],
                ['nama' => $nama, 'kategori' => 'pks']
            );

            if ($i === 1) {
                $this->seedPksTanjungMedan($unit);
            } elseif ($i === 2) {
                $this->seedPksSeiGaluh($unit);
            } else {
                $this->seedDvrAndCameras($unit, 38020 + ($i - 1), [
                    ['ch' => 1, 'lokasi' => 'Loading Ramp TBS', 'kat' => 'Loading'],
                    ['ch' => 2, 'lokasi' => 'Stasiun Rebusan (Sterilizer)', 'kat' => 'Produksi'],
                    ['ch' => 3, 'lokasi' => 'Stasiun Klarifikasi', 'kat' => 'Produksi'],
                    ['ch' => 4, 'lokasi' => 'Engine Room & Turbin', 'kat' => 'Power'],
                ]);
            }
        }

        // 3. Buat 6 Unit Biogas (Biogas 1, Biogas 2, dst)
        for ($i = 1; $i <= 6; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $unit = Unit::updateOrCreate(
                ['kode' => "BGS-{$num}"],
                ['nama' => "Biogas {$i}", 'kategori' => 'biogas']
            );

            $this->seedDvrAndCameras($unit, 38031 + $i, [
                ['ch' => 1, 'lokasi' => 'Reaktor Anaerobik', 'kat' => 'Reaktor'],
                ['ch' => 2, 'lokasi' => 'Gas Flare Stasiun', 'kat' => 'Flare'],
                ['ch' => 3, 'lokasi' => 'Gas Holder & Scrubber', 'kat' => 'Storage'],
                ['ch' => 4, 'lokasi' => 'Control Room Biogas', 'kat' => 'Control'],
            ]);
        }
    }

    /**
     * @param array<int, array{ch: int, lokasi: string, kat: string}> $cameraSpecs
     */
    private function seedDvrAndCameras(Unit $unit, int $port, array $cameraSpecs): void
    {
        $dvrName = "DVR {$unit->nama}";

        $dvr = Dvr::updateOrCreate(
            ['unit_id' => $unit->id],
            [
                'nama' => $dvrName,
                'ip_local' => '118.97.163.51',
                'port_local' => $port,
                'ip_public' => '118.97.163.51',
                'port_public' => $port,
                'username' => 'admin',
                'password' => 'Xtend123',
            ]
        );

        $dvr->update(['nama' => $dvrName]);

        foreach ($cameraSpecs as $spec) {
            Camera::updateOrCreate(
                ['dvr_id' => $dvr->id, 'channel' => $spec['ch']],
                [
                    'nama_lokasi' => $spec['lokasi'],
                    'kategori' => $spec['kat'],
                    'is_online' => true,
                    'last_checked_at' => now(),
                ]
            );
        }
    }

    private function seedPksSeiGaluh(Unit $unit): void
    {
        $dvr = Dvr::updateOrCreate(
            ['unit_id' => $unit->id],
            [
                'nama' => 'DVR PKS Sei Galuh (Port 38005)',
                'ip_local' => '118.97.163.51',
                'port_local' => 38005,
                'ip_public' => '118.97.163.51',
                'port_public' => 38005,
                'username' => 'admin',
                'password' => 'Xtend123',
            ]
        );

        $dvr->update(['nama' => 'DVR PKS Sei Galuh (Port 38005)']);

        $cameraSpecs = [
            ['ch' => 1,  'lokasi' => 'PINTU GERBANG',     'kat' => 'GERBANG'],
            ['ch' => 2,  'lokasi' => 'TIMBANGAN 2 depan', 'kat' => 'JEMBATAN TIMBANG'],
            ['ch' => 3,  'lokasi' => 'LOADING RAMP I',    'kat' => 'LOADING RAMP'],
            ['ch' => 4,  'lokasi' => 'LOADING RAMP II',   'kat' => 'LOADING RAMP'],
            ['ch' => 5,  'lokasi' => 'TIMBANGAN 1 DEPAN', 'kat' => 'JEMBATAN TIMBANG'],
            ['ch' => 6,  'lokasi' => 'SORTASI 2',         'kat' => 'LOADING RAMP'],
            ['ch' => 7,  'lokasi' => 'SORTASI 1',         'kat' => 'LOADING RAMP'],
            ['ch' => 8,  'lokasi' => 'LOADING SHEET',     'kat' => 'LOADING RAMP'],
            ['ch' => 9,  'lokasi' => 'POWERPLANT',        'kat' => 'KAMAR MESIN'],
            ['ch' => 10, 'lokasi' => 'LABORATORIUM',      'kat' => 'LABORATORIUM'],
            ['ch' => 11, 'lokasi' => 'RAILTRACK',         'kat' => 'RAIL TRACK'],
            ['ch' => 12, 'lokasi' => 'GUDANG',            'kat' => 'GUDANG'],
            ['ch' => 13, 'lokasi' => 'KERNEL',            'kat' => 'PENGOLAHAN INTI SAWIT'],
            ['ch' => 14, 'lokasi' => 'DEPAN BENGKEL',     'kat' => 'AREA BARANG BEKAS'],
            ['ch' => 15, 'lokasi' => 'CONTROL REBUSAN',   'kat' => 'STERILIZER'],
            ['ch' => 16, 'lokasi' => 'KLARIFIKASI',       'kat' => 'KLARIFIKASI'],
        ];

        foreach ($cameraSpecs as $spec) {
            Camera::updateOrCreate(
                ['dvr_id' => $dvr->id, 'channel' => $spec['ch']],
                [
                    'nama_lokasi' => $spec['lokasi'],
                    'kategori' => $spec['kat'],
                    'is_online' => true,
                    'last_checked_at' => now(),
                ]
            );
        }
    }

    private function seedPksTanjungMedan(Unit $unit): void
    {
        $dvr = Dvr::updateOrCreate(
            ['unit_id' => $unit->id],
            [
                'nama' => 'DVR PKS Tanjung Medan (Port 38003)',
                'ip_local' => '118.97.163.51',
                'port_local' => 38003,
                'ip_public' => '118.97.163.51',
                'port_public' => 38003,
                'username' => 'admin',
                'password' => 'Xtend123',
            ]
        );

        $dvr->update(['nama' => 'DVR PKS Tanjung Medan (Port 38003)']);

        $cameraSpecs = [
            ['ch' => 1,  'lokasi' => 'PAGAR',         'kat' => 'GERBANG'],
            ['ch' => 2,  'lokasi' => 'TIMBANGAN 2',   'kat' => 'JEMBATAN TIMBANG'],
            ['ch' => 3,  'lokasi' => 'TIMBANGAN 1',   'kat' => 'JEMBATAN TIMBANG'],
            ['ch' => 4,  'lokasi' => 'PEKARANGAN',    'kat' => 'PEKARANGAN'],
            ['ch' => 5,  'lokasi' => 'SORTASI 1',     'kat' => 'LOADING RAMP'],
            ['ch' => 6,  'lokasi' => 'SORTASI 2',     'kat' => 'LOADING RAMP'],
            ['ch' => 7,  'lokasi' => 'LOADING SHEET', 'kat' => 'PENGISIAN CPO'],
            ['ch' => 8,  'lokasi' => 'LOADING RAMP',  'kat' => 'LOADING RAMP'],
            ['ch' => 9,  'lokasi' => 'KLARIFIKASI',   'kat' => 'KLARIFIKASI'],
            ['ch' => 10, 'lokasi' => 'KERNEL',        'kat' => 'PENGOLAHAN INTI SAWIT'],
            ['ch' => 11, 'lokasi' => 'REBUSAN',       'kat' => 'STERILIZER'],
            ['ch' => 12, 'lokasi' => 'KAMARMESIN',    'kat' => 'KAMAR MESIN'],
            ['ch' => 13, 'lokasi' => 'BENGKEL',       'kat' => 'BENGKEL'],
            ['ch' => 14, 'lokasi' => 'BOILER',        'kat' => 'BOILER'],
            ['ch' => 15, 'lokasi' => 'RANTAIAN',      'kat' => 'THRESHER & HOISTING CRANE'],
            ['ch' => 16, 'lokasi' => 'PRESS',         'kat' => 'PRESSAN'],
        ];

        foreach ($cameraSpecs as $spec) {
            Camera::updateOrCreate(
                ['dvr_id' => $dvr->id, 'channel' => $spec['ch']],
                [
                    'nama_lokasi' => $spec['lokasi'],
                    'kategori' => $spec['kat'],
                    'is_online' => true,
                    'last_checked_at' => now(),
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\Regu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data contoh modul HSSE bulanan: regu A-D, tipe equipment, item checklist,
 * dan beberapa equipment. Struktur mengikuti form checklist HSSE (As Found /
 * As Left, skala 0/1/4).
 */
class HsseSeeder extends Seeder
{
    public function run(): void
    {
        $regus = [];

        foreach (['A', 'B', 'C', 'D'] as $name) {
            $regus[$name] = Regu::firstOrCreate(['name' => 'Regu '.$name], ['is_active' => true]);
        }

        // Tandai beberapa user HSSE ke regu (bila ada).
        $hsseUsers = User::query()->where('fungsi', 'HSSE')->orderBy('id')->get();

        foreach ($hsseUsers as $index => $user) {
            $label = ['A', 'B', 'C', 'D'][$index % 4];
            $user->forceFill(['regu_id' => $regus[$label]->id])->save();
        }

        $area = Area::query()->orderBy('id')->first();

        $definitions = [
            'HIDRANT' => [
                'items' => ['RETAKAN & KEBOCORAN', 'FLANGE & SUPPORT', 'KOROSI', 'CAT', 'GREASING', 'KEBERSIHAN'],
                'equipment' => ['No. 1', 'No. 2', 'No. 3', 'No. 4'],
            ],
            'VALVE' => [
                'items' => ['RETAKAN/KERUSAKAN', 'FLANGE & SUPPORT', 'KOROSI', 'CAT', 'GREASING', 'KEBERSIHAN'],
                'equipment' => ['16"-GV-542', '10"-GV-545', '10"-GV-543'],
            ],
            'APAR DCP' => [
                'items' => ['AKSES', 'KOROSI', 'CAT', 'NOZZLE', 'SELANG', 'HANDLE', 'PIN', 'CATRIDGE*'],
                'equipment' => ['APAR-01', 'APAR-03', 'APAR-05'],
            ],
            'APAR CO2' => [
                'items' => ['AKSES', 'BERAT*', 'CAT', 'KOROSI', 'SELANG', 'NOZZLE', 'HANDLE', 'PIN'],
                'equipment' => ['CO2-02', 'CO2-04', 'CO2-06'],
            ],
            'SMOKE DETECTOR' => [
                'items' => ['RETAKAN/KERUSAKAN', 'BEBAS HALANGAN', 'KOROSI', 'KONEKSI KABEL', 'LAMPU INDIKATOR', 'KEBERSIHAN', 'OPERASI NORMAL'],
                'equipment' => ['SD-01', 'SD-02', 'SD-03'],
            ],
            'HEAT DETECTOR' => [
                'items' => ['RETAKAN/KERUSAKAN', 'BEBAS HALANGAN', 'KOROSI', 'KONEKSI KABEL', 'LAMPU INDIKATOR', 'KEBERSIHAN', 'OPERASI NORMAL'],
                'equipment' => ['HD-01', 'HD-02'],
            ],
            'FLAME DETECTOR' => [
                'items' => ['RETAKAN/KERUSAKAN', 'BEBAS HALANGAN', 'KOROSI', 'KONEKSI KABEL', 'KEBERSIHAN', 'OPERASI NORMAL'],
                'equipment' => ['FD. 1', 'FD. 2', 'FD. 3'],
            ],
            'MCP' => [
                'items' => ['RETAKAN/KERUSAKAN', 'BEBAS HALANGAN', 'KOROSI', 'KONEKSI KABEL', 'KEBERSIHAN', 'OPERASI NORMAL'],
                'equipment' => ['MCP-007', 'MCP-008', 'MCP-015'],
            ],
            'HOSEBOX' => [
                'items' => ['RETAKAN & KEBOCORAN', 'PONDASI, BAUT & CLAMP', 'KOROSI', 'CAT', 'KEBERSIHAN'],
                'equipment' => ['No. 1', 'No. 2', 'No. 3'],
            ],
            'APAB DCP' => [
                'items' => ['AKSES', 'KOROSI', 'CAT', 'TEKANAN*', 'REGULATOR', 'SELANG', 'NOZZLE', 'RODA', 'SEGEL'],
                'equipment' => ['APAB-01', 'APAB-03'],
            ],
        ];

        $reguCycle = ['A', 'B', 'C', 'D'];
        $sort = 0;

        foreach ($definitions as $typeName => $definition) {
            $type = HsseEquipmentType::firstOrCreate(
                ['code' => Str::slug($typeName)],
                [
                    'name' => $typeName,
                    'sort_order' => $sort++,
                    'is_active' => true,
                ],
            );

            foreach ($definition['items'] as $order => $itemName) {
                HsseChecklistItem::firstOrCreate(
                    ['hsse_equipment_type_id' => $type->id, 'name' => $itemName],
                    ['sort_order' => $order, 'is_active' => true],
                );
            }

            foreach ($definition['equipment'] as $index => $code) {
                HsseEquipment::firstOrCreate(
                    ['hsse_equipment_type_id' => $type->id, 'code' => $code],
                    [
                        'area_id' => $area?->id,
                        'regu_id' => $regus[$reguCycle[$index % 4]]->id,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}

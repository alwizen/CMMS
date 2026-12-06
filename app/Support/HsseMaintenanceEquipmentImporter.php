<?php

namespace App\Support;

use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin master Equipment Type & Equipment MOS (maintenance) menjadi
 * master Tipe Equipment & Equipment HSSE.
 *
 * Idempotent: tipe memakai kunci `code`, equipment memakai kunci
 * (tipe HSSE + code). Import ulang akan memperbarui data yang sudah ada,
 * bukan membuat duplikat. `regu_id` dibiarkan null dan diisi belakangan.
 */
class HsseMaintenanceEquipmentImporter
{
    /**
     * @param  array<int, int|string>  $equipmentIds
     * @return array{type: HsseEquipmentType, created: int, updated: int}
     */
    public function import(EquipmentType $equipmentType, array $equipmentIds): array
    {
        return DB::transaction(function () use ($equipmentType, $equipmentIds): array {
            $hsseType = $this->upsertType($equipmentType);

            $created = 0;
            $updated = 0;

            $equipments = Equipment::query()
                ->where('equipment_type_id', $equipmentType->getKey())
                ->whereIn('id', $equipmentIds)
                ->get();

            foreach ($equipments as $equipment) {
                $code = trim((string) $equipment->tag_number);

                if ($code === '') {
                    continue;
                }

                $hsseEquipment = HsseEquipment::query()
                    ->where('hsse_equipment_type_id', $hsseType->getKey())
                    ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
                    ->first();

                $isExisting = $hsseEquipment !== null;

                $hsseEquipment ??= new HsseEquipment([
                    'hsse_equipment_type_id' => $hsseType->getKey(),
                    'code' => $code,
                ]);

                $hsseEquipment->fill([
                    'area_id' => $equipment->area_id,
                    'description' => $equipment->description,
                    'is_active' => $equipment->status === 'active',
                ]);

                $hsseEquipment->save();

                $isExisting ? $updated++ : $created++;
            }

            return [
                'type' => $hsseType,
                'created' => $created,
                'updated' => $updated,
            ];
        });
    }

    private function upsertType(EquipmentType $equipmentType): HsseEquipmentType
    {
        $code = trim((string) $equipmentType->code);

        $hsseType = HsseEquipmentType::query()->firstOrNew(['code' => $code]);

        $hsseType->fill([
            'name' => $equipmentType->name,
            'description' => $equipmentType->description,
            'is_active' => (bool) $equipmentType->status,
        ]);

        if (! $hsseType->exists) {
            $hsseType->sort_order = ((int) HsseEquipmentType::query()->max('sort_order')) + 1;
        }

        $hsseType->save();

        return $hsseType;
    }
}

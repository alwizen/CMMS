<?php

namespace App\Http\Resources;

use App\Support\HsseVisibility;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HsseInspectionItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $equipment = $this->equipment;
        $checklist = $this->checklistItem;

        return [
            'id' => $this->id,
            'as_found' => $this->as_found,
            'as_left' => $this->as_left,
            'executed' => $this->executed,
            'note' => $this->note,
            'photos' => Media::urls($this->photos),
            'can_fill' => HsseVisibility::canFillItem($this->resource, $user),
            'equipment' => $equipment ? [
                'id' => $equipment->id,
                'code' => $equipment->code,
                'description' => $equipment->description,
                'area' => $equipment->relationLoaded('area') && $equipment->area ? [
                    'id' => $equipment->area->id,
                    'name' => $equipment->area->name,
                ] : null,
                'type' => $equipment->relationLoaded('equipmentType') && $equipment->equipmentType ? [
                    'id' => $equipment->equipmentType->id,
                    'name' => $equipment->equipmentType->name,
                    'sort_order' => $equipment->equipmentType->sort_order,
                ] : null,
            ] : null,
            'checklist_item' => $checklist ? [
                'id' => $checklist->id,
                'name' => $checklist->name,
                'sort_order' => $checklist->sort_order,
            ] : null,
            'regu' => $this->whenLoaded('regu', fn () => $this->regu ? [
                'id' => $this->regu->id,
                'name' => $this->regu->name,
            ] : null),
        ];
    }
}

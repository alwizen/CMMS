<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'operation_status' => $this->operation_status,
            'description' => $this->description,
            'damage_date' => $this->damage_date?->format('Y-m-d'),
            'damage_time' => $this->damage_time?->format('H:i'),
            'equipment_condition' => $this->equipment_condition,
            'impact' => $this->impact,
            'early_action' => $this->early_action,
            'status' => $this->status,
            'photo' => Media::urls($this->photo),
            'approval_notes' => $this->approval_notes,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'downtime_allowed' => (bool) $this->downtime_allowed,
            'downtime_estimated_minutes' => $this->downtime_estimated_minutes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'equipment' => $this->whenLoaded('equipment', fn () => [
                'id' => $this->equipment->id,
                'tag_number' => $this->equipment->tag_number,
                'equipment_type' => $this->equipment->equipmentType?->name,
                'area' => $this->when($this->equipment?->relationLoaded('area'), fn () => [
                    'id' => $this->equipment->area->id,
                    'name' => $this->equipment->area->name,
                ]),
            ]),
            'reported_by' => $this->whenLoaded('reportedBy', fn () => [
                'id' => $this->reportedBy->id,
                'name' => $this->reportedBy->name,
            ]),
            'approved_by' => $this->whenLoaded('approvedBy', fn () => [
                'id' => $this->approvedBy->id,
                'name' => $this->approvedBy->name,
            ]),
            'work_orders' => WorkOrderResource::collection($this->whenLoaded('workOrders')),
        ];
    }
}

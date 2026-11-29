<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HsseInspectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isDetail = $this->relationLoaded('items');

        return [
            'id' => $this->id,
            'inspection_number' => $this->inspection_number,
            'period' => $this->period,
            'period_label' => $this->periodLabel(),
            'status' => $this->status,
            'overall_status' => $this->overallStatus(),
            'approval_status' => $this->approval_status,
            'final_approval_status' => $this->final_approval_status,
            'approval_notes' => $this->approval_notes,
            'final_approval_notes' => $this->final_approval_notes,
            'total_items' => $this->totalItemsCount(),
            'filled_items' => $this->filledItemsCount(),
            'progress_percent' => $this->progressPercent(),
            'is_final_approved' => $this->isFinalApproved(),
            // Status periode dihitung di server agar konsisten dengan aturan
            // pengisian (bulan berjalan), tanpa bergantung jam perangkat.
            'is_current_period' => $this->isCurrentPeriod(),
            'is_future_period' => $this->isFuturePeriod(),
            'is_fillable' => $this->isFillablePeriod(),
            'created_at' => $this->created_at?->toIso8601String(),
            'approved_by' => $this->whenLoaded('approvedBy', fn () => $this->approvedBy ? [
                'id' => $this->approvedBy->id,
                'name' => $this->approvedBy->name,
            ] : null),
            'final_approved_by' => $this->whenLoaded('finalApprovedBy', fn () => $this->finalApprovedBy ? [
                'id' => $this->finalApprovedBy->id,
                'name' => $this->finalApprovedBy->name,
            ] : null),
            'items' => $this->when($isDetail, function () use ($request) {
                $sorted = $this->items
                    ->sortBy(fn ($item) => sprintf(
                        '%05d|%s|%05d',
                        (int) ($item->equipment?->equipmentType?->sort_order ?? 0),
                        (string) ($item->equipment?->code ?? ''),
                        (int) ($item->checklistItem?->sort_order ?? 0),
                    ))
                    ->values();

                return HsseInspectionItemResource::collection($sorted)->resolve($request);
            }),
        ];
    }
}

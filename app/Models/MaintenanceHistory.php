<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class MaintenanceHistory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'equipment_id',
        'work_order_id',
        'work_order_number',
        'classification',
        'description',
        'maintenance_date',
        'performed_by',
        'findings',
        'actions_taken',
        'status',
        'duration_minutes',
        'notes',
    ];

    protected $casts = [
        'maintenance_date' => 'datetime',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * Downtime mengikuti keputusan approval pada maintenance request terkait.
     */
    public function isUnplannedDowntime(): bool
    {
        return (bool) $this->workOrder?->maintenanceRequest?->isUnplannedDowntime();
    }

    public function downtimeStart(): ?CarbonInterface
    {
        if (! $this->isUnplannedDowntime()) {
            return null;
        }

        return $this->workOrder?->maintenanceRequest?->downtimeStart();
    }

    public function downtimeEnd(): ?Carbon
    {
        if (! $this->isUnplannedDowntime()) {
            return null;
        }

        $end = $this->workOrder?->finish_at ?? $this->maintenance_date;

        return $end ? Carbon::parse($end) : null;
    }

    public function downtimeMinutes(): ?int
    {
        $start = $this->downtimeStart();
        $end = $this->downtimeEnd();

        if (! $start || ! $end) {
            return null;
        }

        return max(0, (int) $start->diffInMinutes($end));
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Observers\MaintenanceRequestObserver;
use App\Support\DocumentNumber;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[ObservedBy([MaintenanceRequestObserver::class])]
class MaintenanceRequest extends Model
{
    use LogsActivity;
    use SoftDeletes;

    public const STATUSES = [
        'Open' => 'Open',
        'Approved' => 'Approved',
        'Assigned' => 'Assigned',
        'In Progress' => 'In Progress',
        'Completed' => 'Completed',
        'Rejected' => 'Rejected',
    ];

    protected static function booted(): void
    {
        static::creating(function (MaintenanceRequest $record) {
            if (blank($record->request_number)) {
                $record->request_number = DocumentNumber::generate(
                    'maintenance_request',
                    static::class,
                    'request_number',
                );
            }
        });
    }

    protected $fillable = [
        'equipment_id',
        'request_number',
        'reported_by',
        'operation_status',
        'description',
        'damage_date',
        'damage_time',
        'equipment_condition',
        'impact',
        'early_action',
        'status',
        'photo',
        'approval_notes',
        'approved_by',
        'approved_at',
        'downtime_allowed',
        'downtime_estimated_minutes',
    ];

    protected $casts = [
        'damage_date' => 'date',
        'damage_time' => 'datetime',
        'photo' => 'array',
        'approved_at' => 'datetime',
        'downtime_allowed' => 'boolean',
        'downtime_estimated_minutes' => 'integer',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /**
     * Downtime ditentukan saat approval: approver dapat mengizinkan downtime
     * apa pun status operasi equipment-nya.
     */
    public function isUnplannedDowntime(): bool
    {
        if ($this->status === self::STATUSES['Rejected']) {
            return false;
        }

        return (bool) $this->downtime_allowed;
    }

    /**
     * Downtime mulai dihitung sejak request disetujui (approved_at).
     */
    public function downtimeStart(): ?CarbonInterface
    {
        if (! $this->isUnplannedDowntime() || ! $this->approved_at) {
            return null;
        }

        return $this->approved_at;
    }

    public function downtimeOngoing(): bool
    {
        if (! $this->isUnplannedDowntime()) {
            return false;
        }

        if (in_array($this->status, [self::STATUSES['Completed'], self::STATUSES['Rejected']], true)) {
            return false;
        }

        $workOrders = $this->relationLoaded('workOrders')
            ? $this->workOrders
            : $this->workOrders()->get(['id', 'status', 'finish_at']);

        return $workOrders
            ->where('status', '!=', WorkOrder::STATUSES['Cancelled'])
            ->whereNotNull('finish_at')
            ->isEmpty();
    }

    public function downtimeEnd(): ?CarbonInterface
    {
        if (! $this->isUnplannedDowntime()) {
            return null;
        }

        $workOrders = $this->relationLoaded('workOrders')
            ? $this->workOrders
            : $this->workOrders()->get(['id', 'status', 'finish_at']);

        $finish = $workOrders
            ->where('status', '!=', WorkOrder::STATUSES['Cancelled'])
            ->max('finish_at');

        if ($finish) {
            return $finish instanceof CarbonInterface ? $finish : Carbon::parse($finish);
        }

        if ($this->downtimeOngoing()) {
            return now();
        }

        if ($this->status === self::STATUSES['Completed']) {
            return $this->updated_at;
        }

        return null;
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

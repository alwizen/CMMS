<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\DocumentNumber;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Inspection bulanan HSSE.
 *
 * Satu record mewakili satu periode (bulan). Seluruh checklist equipment HSSE
 * harus diisi dalam rentang bulan tersebut, lalu direview SPV HSSE dan
 * disetujui final oleh FTM.
 */
class HsseMonthlyInspection extends Model
{
    use LogsActivity;
    use SoftDeletes;

    public const STATUSES = [
        'Draft' => 'Draft',
        'In Progress' => 'In Progress',
        'Completed' => 'Completed',
    ];

    public const APPROVAL_PENDING = 'Pending';

    public const APPROVAL_APPROVED = 'Approved';

    public const APPROVAL_REJECTED = 'Rejected';

    /**
     * Review tahap 1 oleh SPV HSSE.
     */
    public const APPROVAL_STATUSES = [
        self::APPROVAL_PENDING => 'Menunggu Review SPV HSSE',
        self::APPROVAL_APPROVED => 'Disetujui SPV HSSE',
        self::APPROVAL_REJECTED => 'Ditolak SPV HSSE',
    ];

    /**
     * Review tahap 2 (final) oleh FTM.
     */
    public const FINAL_APPROVAL_STATUSES = [
        self::APPROVAL_PENDING => 'Menunggu Approval FTM',
        self::APPROVAL_APPROVED => 'Disetujui FTM',
        self::APPROVAL_REJECTED => 'Ditolak FTM',
    ];

    protected $attributes = [
        'status' => self::STATUSES['Draft'],
        'approval_status' => self::APPROVAL_PENDING,
        'final_approval_status' => self::APPROVAL_PENDING,
    ];

    protected $fillable = [
        'inspection_number',
        'period',
        'status',
        'approval_status',
        'approval_notes',
        'approved_by',
        'approved_at',
        'final_approval_status',
        'final_approval_notes',
        'final_approved_by',
        'final_approved_at',
        'notes',
        'generated_by',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'final_approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (HsseMonthlyInspection $inspection): void {
            if (blank($inspection->inspection_number)) {
                $inspection->inspection_number = DocumentNumber::generate(
                    'hsse_inspection',
                    static::class,
                    'inspection_number',
                );
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(HsseInspectionItem::class);
    }

    /**
     * Eager-load hitungan item (total & terisi) agar daftar inspection tidak
     * memicu query per baris (N+1).
     */
    public function scopeWithProgressCounts($query)
    {
        return $query->withCount([
            'items as total_items_count',
            'items as filled_items_count' => fn ($q) => $q->whereNotNull('as_found')->whereNotNull('as_left'),
        ]);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function finalApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_approved_by');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * Label periode yang ramah dibaca, mis. "November 2026".
     */
    public function periodLabel(): string
    {
        try {
            return Carbon::createFromFormat('Y-m', $this->period)
                ->translatedFormat('F Y');
        } catch (\Throwable) {
            return (string) $this->period;
        }
    }

    /**
     * Apakah inspection berada pada bulan berjalan. Pengisian hanya boleh
     * dilakukan pada bulan berjalan; bulan yang belum masuk (masa depan)
     * maupun bulan lalu tidak dapat dikerjakan.
     */
    public function isCurrentPeriod(): bool
    {
        return $this->period === now()->format('Y-m');
    }

    /**
     * Apakah periode inspection belum dimulai (bulan setelah bulan berjalan).
     */
    public function isFuturePeriod(): bool
    {
        return $this->period > now()->format('Y-m');
    }

    /**
     * Boleh mengisi checklist: periode berjalan & belum final approved.
     */
    public function isFillablePeriod(): bool
    {
        return $this->isCurrentPeriod() && ! $this->isFinalApproved();
    }

    public function isApprovedBySpv(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function isFinalApproved(): bool
    {
        return $this->final_approval_status === self::APPROVAL_APPROVED;
    }

    /**
     * Persentase item yang sudah terisi (As Found & As Left tidak kosong).
     */
    public function progressPercent(): int
    {
        $total = $this->totalItemsCount();

        if ($total === 0) {
            return 0;
        }

        return (int) round($this->filledItemsCount() / $total * 100);
    }

    /**
     * Jumlah item terisi. Memakai count hasil `withCount` bila tersedia agar
     * daftar inspection tidak memicu query per baris (N+1).
     */
    public function filledItemsCount(): int
    {
        if (array_key_exists('filled_items_count', $this->attributes)) {
            return (int) $this->attributes['filled_items_count'];
        }

        if ($this->relationLoaded('items')) {
            return $this->items
                ->filter(fn ($item): bool => filled($item->as_found) && filled($item->as_left))
                ->count();
        }

        return $this->items()
            ->whereNotNull('as_found')
            ->whereNotNull('as_left')
            ->count();
    }

    public function totalItemsCount(): int
    {
        if (array_key_exists('total_items_count', $this->attributes)) {
            return (int) $this->attributes['total_items_count'];
        }

        if ($this->relationLoaded('items')) {
            return $this->items->count();
        }

        return $this->items()->count();
    }

    public function isFullyFilled(): bool
    {
        $total = $this->totalItemsCount();

        return $total > 0 && $this->filledItemsCount() === $total;
    }

    /**
     * Rentang tanggal periode (awal & akhir bulan).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function periodRange(): array
    {
        $start = Carbon::createFromFormat('Y-m', $this->period)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return [$start, $end];
    }

    /**
     * Apakah tanggal tertentu berada pada periode inspection ini.
     */
    public function periodContains(CarbonInterface $date): bool
    {
        [$start, $end] = $this->periodRange();

        return $date->between($start, $end);
    }

    /**
     * Status keseluruhan untuk badge.
     */
    public function overallStatus(): string
    {
        if ($this->isFinalApproved()) {
            return 'Selesai';
        }

        if ($this->final_approval_status === self::APPROVAL_REJECTED) {
            return 'Ditolak FTM';
        }

        if ($this->isApprovedBySpv()) {
            return 'Menunggu FTM';
        }

        if ($this->approval_status === self::APPROVAL_REJECTED) {
            return 'Ditolak SPV HSSE';
        }

        return 'Berjalan';
    }
}

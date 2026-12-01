<?php

namespace App\Support;

use App\Models\HsseEquipmentType;
use App\Models\HsseInspectionItem;
use App\Models\HsseMonthlyInspection;
use App\Notifications\HsseMonthlyInspectionCreatedNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Membuat inspection bulanan HSSE: satu inspection per periode (YYYY-MM)
 * berisi seluruh item checklist (equipment aktif × item checklist aktif)
 * untuk tipe equipment HSSE.
 *
 * Generator idempotent: bila inspection periode sudah ada, tidak membuat
 * duplikat (kecuali diminta memaksa).
 */
class HsseMonthlyInspectionGenerator
{
    /**
     * @return array{created: bool, inspection: HsseMonthlyInspection|null, items: int, skipped: string|null}
     */
    public function generate(
        string $period,
        ?int $generatedBy = null,
        bool $force = false,
    ): array {
        $period = $this->normalizePeriod($period);

        $existing = HsseMonthlyInspection::query()->where('period', $period)->first();

        if ($existing !== null && ! $force) {
            return [
                'created' => false,
                'inspection' => $existing,
                'items' => $existing->items()->count(),
                'skipped' => 'Inspection periode '.$period.' sudah ada.',
            ];
        }

        $types = HsseEquipmentType::query()
            ->where('is_active', true)
            ->with([
                'activeChecklistItems',
                'equipment' => fn ($query) => $query->where('is_active', true),
            ])
            ->get();

        if ($types->isEmpty()) {
            return [
                'created' => false,
                'inspection' => $existing,
                'items' => 0,
                'skipped' => 'Belum ada tipe equipment HSSE aktif.',
            ];
        }

        $isNew = $existing === null;

        $result = DB::transaction(function () use ($period, $generatedBy, $existing, $types): array {
            if ($existing !== null) {
                // Regenerate: buang item lama lalu isi ulang dari master terbaru.
                $existing->items()->delete();
                $inspection = $existing;
            } else {
                $inspection = HsseMonthlyInspection::create([
                    'period' => $period,
                    'status' => HsseMonthlyInspection::STATUSES['Draft'],
                    'notes' => 'Dibuat otomatis untuk periode '.$period,
                    'generated_by' => $generatedBy,
                ]);
            }

            $count = $this->fillItems($inspection, $types);

            return [
                'created' => true,
                'inspection' => $inspection->fresh(),
                'items' => $count,
                'skipped' => null,
            ];
        });

        // Hanya inspection yang benar-benar baru yang diberitahukan ke petugas HSSE.
        if ($isNew && $result['inspection'] !== null) {
            $this->notifyCreated($result['inspection']);
        }

        return $result;
    }

    /**
     * Beri tahu petugas HSSE bahwa inspection bulanan baru sudah dibuat.
     */
    protected function notifyCreated(HsseMonthlyInspection $inspection): void
    {
        $recipients = Notify::hsseTeam();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new HsseMonthlyInspectionCreatedNotification($inspection));
    }

    /**
     * @param  Collection<int, HsseEquipmentType>  $types
     */
    protected function fillItems(HsseMonthlyInspection $inspection, $types): int
    {
        $rows = [];
        $now = now();

        foreach ($types as $type) {
            $checklistItems = $type->activeChecklistItems;

            if ($checklistItems->isEmpty()) {
                continue;
            }

            foreach ($type->equipment as $equipment) {
                foreach ($checklistItems as $checklistItem) {
                    $rows[] = [
                        'hsse_monthly_inspection_id' => $inspection->id,
                        'hsse_equipment_id' => $equipment->id,
                        'hsse_checklist_item_id' => $checklistItem->id,
                        'regu_id' => $equipment->regu_id,
                        'as_found' => null,
                        'as_left' => null,
                        'executed' => false,
                        'note' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            HsseInspectionItem::query()->insert($chunk);
        }

        return count($rows);
    }

    /**
     * Normalisasi periode ke format YYYY-MM.
     */
    public function normalizePeriod(string $period): string
    {
        try {
            return Carbon::parse($period.'-01')->format('Y-m');
        } catch (\Throwable) {
            return Carbon::now()->format('Y-m');
        }
    }

    /**
     * Periode berikutnya (default: bulan berjalan).
     */
    public function currentPeriod(): string
    {
        return Carbon::now()->format('Y-m');
    }

    /**
     * Daftar periode yang bisa dipilih (mis. 12 bulan terakhir + 1 bulan ke depan).
     *
     * @return array<string, string>
     */
    public static function periodOptions(int $back = 12, int $forward = 1): array
    {
        $options = [];
        $cursor = Carbon::now()->startOfMonth()->subMonths($back);

        for ($i = 0; $i <= $back + $forward; $i++) {
            $key = $cursor->format('Y-m');
            $options[$key] = $cursor->translatedFormat('F Y');
            $cursor->addMonth();
        }

        return $options;
    }
}

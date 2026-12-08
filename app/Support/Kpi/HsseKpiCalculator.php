<?php

namespace App\Support\Kpi;

use App\Models\HsseInspectionItem;
use App\Models\HsseMonthlyInspection;
use App\Models\Regu;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Hitung metrik KPI HSSE per Regu.
 *
 * Catatan definisi:
 * - HSSE bersifat bulanan & kolaboratif per regu, sehingga objek penilaian
 *   adalah Regu (bukan per user).
 * - Periode memakai `hsse_monthly_inspections.period` (YYYY-MM); inspection
 *   diikutkan bila bulannya berada di dalam rentang periode.
 * - Item dinilai hanya milik regu tersebut (snapshot `regu_id` pada item).
 */
class HsseKpiCalculator
{
    public function calculate(string $periodFrom, string $periodTo): Collection
    {
        $metrics = KpiRegistry::metrics(KpiRegistry::SOURCE_HSSE);

        if ($metrics === []) {
            return collect();
        }

        $fromPeriod = Carbon::parse($periodFrom)->format('Y-m');
        $toPeriod = Carbon::parse($periodTo)->format('Y-m');

        $inspections = HsseMonthlyInspection::query()
            ->whereBetween('period', [$fromPeriod, $toPeriod])
            ->with([
                'items:id,hsse_monthly_inspection_id,hsse_checklist_item_id,regu_id,as_found,as_left,photos',
                'items.checklistItem:id,answer_type,optimum,minimum,maximum,unit',
            ])
            ->get();

        if ($inspections->isEmpty()) {
            return collect();
        }

        // Kumpulkan item per regu lintas inspection pada periode.
        $itemsByRegu = collect();
        $inspectionsByRegu = collect();

        foreach ($inspections as $inspection) {
            foreach ($inspection->items as $item) {
                if ($item->regu_id === null) {
                    continue;
                }

                $itemsByRegu->getOrPut($item->regu_id, fn () => collect())->push($item);
                $inspectionsByRegu->getOrPut($item->regu_id, fn () => collect())
                    ->put($inspection->id, $inspection);
            }
        }

        if ($itemsByRegu->isEmpty()) {
            return collect();
        }

        $regus = Regu::query()
            ->whereIn('id', $itemsByRegu->keys()->all())
            ->get()
            ->keyBy('id');

        $results = collect();

        foreach ($itemsByRegu as $reguId => $items) {
            $regu = $regus->get($reguId);

            if (! $regu) {
                continue;
            }

            $reguInspections = $inspectionsByRegu->get($reguId, collect())->values();

            $values = $this->metricValues($items, $reguInspections, $metrics);

            $result = KpiScorer::build(
                source: KpiRegistry::SOURCE_HSSE,
                objectType: KpiRegistry::OBJECT_REGU,
                objectId: (string) $reguId,
                objectName: $regu->name,
                values: $values,
                metrics: $metrics,
                periodLabel: '',
            );

            $result->context = [
                'total_items' => $items->count(),
                'filled_items' => $items->filter(fn (HsseInspectionItem $item): bool => $item->isFilled())->count(),
                'inspections' => $reguInspections->count(),
                'final_approved' => $reguInspections->filter(fn (HsseMonthlyInspection $inspection): bool => $inspection->isFinalApproved())->count(),
            ];

            $results->push($result);
        }

        return $results->sortByDesc('score')->values();
    }

    /**
     * @param  Collection<int, HsseInspectionItem>  $items
     * @param  Collection<int, HsseMonthlyInspection>  $inspections
     * @param  array<string, array<string, mixed>>  $metrics
     * @return array<string, float|int|null>
     */
    protected function metricValues(Collection $items, Collection $inspections, array $metrics): array
    {
        $values = array_fill_keys(array_keys($metrics), null);

        $total = $items->count();
        $filled = $items->filter(fn (HsseInspectionItem $item): bool => $item->isFilled());

        if ($total > 0) {
            $values['item_completion_rate'] = round($filled->count() / $total * 100, 1);
        }

        $filledCount = $filled->count();

        if ($filledCount > 0) {
            $withPhoto = $filled->filter(fn (HsseInspectionItem $item): bool => count($item->photos ?? []) > 0)->count();
            $values['documentation_compliance'] = round($withPhoto / $filledCount * 100, 1);

            $abnormal = $filled->filter(fn (HsseInspectionItem $item): bool => $item->isAbnormal())->count();
            $values['abnormal_rate'] = round($abnormal / $filledCount * 100, 1);
        }

        $inspectionCount = $inspections->count();

        if ($inspectionCount > 0) {
            $finalApproved = $inspections
                ->filter(fn (HsseMonthlyInspection $inspection): bool => $inspection->isFinalApproved())
                ->count();

            $values['approval_compliance'] = round($finalApproved / $inspectionCount * 100, 1);
            $values['open_backlog'] = $inspectionCount - $finalApproved;
        }

        return $values;
    }
}

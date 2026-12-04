<?php

namespace App\Http\Controllers;

use App\Models\HousekeepingPlan;
use App\Support\HousekeepingVisibility;
use App\Support\Report\DailyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HousekeepingPlanReportPdfController extends Controller
{
    /**
     * Laporan PDF untuk satu Plan Harian housekeeping.
     *
     * Query:
     * - preview=1 : pratinjau (boleh sebelum disetujui SPV GOS).
     *
     * Unduhan final hanya tersedia setelah plan direview/disetujui SPV GOS.
     */
    public function __invoke(Request $request, HousekeepingPlan $plan): Response
    {
        abort_unless(
            HousekeepingVisibility::canViewPlan($request->user(), $plan->id),
            403,
            'Anda tidak berhak membuka laporan ini.',
        );

        $isPreview = (bool) $request->boolean('preview');

        if (! $isPreview) {
            abort_unless(
                $plan->isApproved(),
                422,
                'Laporan hanya dapat diunduh setelah direview/disetujui SPV GOS.',
            );
        }

        $report = app(DailyReport::class)->buildForPlan($plan, $request->user());

        $pdf = Pdf::loadView('pdf.daily-report', [
            'report' => $report,
            'scope' => 'housekeeping',
            'awaitingReview' => ! $plan->isApproved(),
            'previewPlan' => $plan,
        ])->setPaper('a4', 'portrait');

        $area = Str::slug((string) $plan->area?->name);
        $filename = 'laporan-housekeeping-'.($plan->plan_number ?: $plan->id)
            .($area !== '' ? '-'.$area : '')
            .'.pdf';

        return $isPreview
            ? $pdf->stream('preview-'.$filename)
            : $pdf->download($filename);
    }
}

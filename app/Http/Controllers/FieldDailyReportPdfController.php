<?php

namespace App\Http\Controllers;

use App\Support\HousekeepingPlanSelection;
use App\Support\HousekeepingReportGate;
use App\Support\Report\DailyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class FieldDailyReportPdfController extends Controller
{
    /**
     * Laporan harian housekeeping untuk panel lapangan (`/app`).
     *
     * Query:
     * - date        : tanggal laporan (default hari ini)
     * - plan_ids    : daftar plan yang dicetak (opsional, default semua milik user)
     * - work_status : all | done | done_and_in_progress (default all)
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user?->can('View:HousekeepingReport'),
            403,
            'Anda tidak berhak mengunduh laporan ini.',
        );

        $date = $request->query('date') ?: now()->toDateString();

        $workStatus = DailyReport::normalizeWorkStatus($request->query('work_status'));

        $planIds = HousekeepingPlanSelection::ensureAllowed(
            HousekeepingPlanSelection::fromRequest($request),
            $date,
            $user,
        );

        $inspection = HousekeepingReportGate::inspect($date, $user);

        abort_unless(
            $inspection['allowed'],
            422,
            HousekeepingReportGate::message($inspection),
        );

        $report = app(DailyReport::class)->build($date, $planIds, $user, $workStatus);

        $pdf = Pdf::loadView('pdf.daily-report', [
            'report' => $report,
            'scope' => 'housekeeping',
        ])->setPaper('a4', 'portrait');

        return $pdf->download('laporan-harian-housekeeping-'.date('Ymd', strtotime($date)).'.pdf');
    }
}

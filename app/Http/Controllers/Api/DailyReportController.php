<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\HousekeepingPlanSelection;
use App\Support\HousekeepingReportGate;
use App\Support\Report\DailyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DailyReportController extends Controller
{
    /**
     * Daftar plan housekeeping yang bisa dipilih untuk dicetak pada tanggal
     * tertentu (dibatasi ke plan milik user).
     */
    public function plans(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_unless($this->canAccess($user), 403, 'Anda tidak berhak mengunduh laporan ini.');

        $date = $request->query('date') ?: now()->toDateString();

        $plans = app(DailyReport::class)
            ->plansForDate($date, $user)
            ->map(fn ($plan): array => [
                'id' => $plan->id,
                'plan_number' => $plan->plan_number,
                'area' => $plan->area?->name,
                'supervisor' => $plan->area?->supervisor?->name,
                'status' => $plan->status,
                'approval_status' => $plan->approval_status,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    /**
     * Generate laporan harian housekeeping untuk aplikasi mobile.
     *
     * Query:
     * - date        : tanggal laporan (default hari ini)
     * - scope       : housekeeping (default) | all
     * - plan_ids    : daftar plan yang dicetak (opsional, default semua milik user)
     * - work_status : all | done | done_and_in_progress (default all)
     *
     * Hanya user housekeeping (patra-jasa) atau role akses penuh yang boleh
     * mengunduh laporan ini.
     */
    public function housekeeping(Request $request): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_unless($this->canAccess($user), 403, 'Anda tidak berhak mengunduh laporan ini.');

        $date = $request->query('date') ?: now()->toDateString();

        $workStatus = DailyReport::normalizeWorkStatus($request->query('work_status'));

        $planIds = HousekeepingPlanSelection::ensureAllowed(
            HousekeepingPlanSelection::fromRequest($request),
            $date,
            $user,
        );

        $inspection = HousekeepingReportGate::inspect($date, $user);

        if (! $inspection['allowed']) {
            return response()->json([
                'success' => false,
                'message' => HousekeepingReportGate::message($inspection),
                'data' => [
                    'pending_plans' => array_map(
                        fn ($plan): string => (string) $plan->plan_number,
                        $inspection['pending'],
                    ),
                    'rejected_plans' => array_map(
                        fn ($plan): string => (string) $plan->plan_number,
                        $inspection['rejected'],
                    ),
                ],
            ], 422);
        }

        $scope = 'housekeeping';

        $report = app(DailyReport::class)->build($date, $planIds, $user, $workStatus);

        $pdf = Pdf::loadView('pdf.daily-report', [
            'report' => $report,
            'scope' => $scope,
        ])->setPaper('a4', 'portrait');

        $areaSlugs = collect($report['housekeeping']['plan_list'])
            ->map(fn ($plan): ?string => $plan->area?->name)
            ->filter()
            ->map(fn (string $name): string => Str::slug($name))
            ->filter()
            ->unique()
            ->values();

        $areaPart = match (true) {
            $areaSlugs->count() === 1 => '-'.$areaSlugs->first(),
            $areaSlugs->count() > 1 => '-semua-area',
            default => '',
        };

        $filename = 'laporan-harian-housekeeping-'.date('Ymd', strtotime($date)).$areaPart.'.pdf';

        $contents = $pdf->output();

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($contents),
        ]);
    }

    protected function canAccess(?User $user): bool
    {
        if (! $user || ! $user->status) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'spv_gos', 'pengawas', 'patra-jasa']);
    }
}

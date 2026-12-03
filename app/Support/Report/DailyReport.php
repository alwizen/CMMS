<?php

namespace App\Support\Report;

use App\Models\HousekeepingPlan;
use App\Models\HousekeepingPlanTask;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderActivity;
use App\Support\HousekeepingVisibility;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun data Laporan Harian (maintenance + housekeeping) untuk satu tanggal.
 *
 * Bagian housekeeping dibatasi ke plan yang boleh dilihat user (`$user`) dan
 * bisa dipersempit ke plan tertentu (`$planIds`). Bila keduanya null, seluruh
 * plan approved pada tanggal tersebut ikut (perilaku lama).
 */
class DailyReport
{
    /**
     * Filter status pekerjaan housekeeping saat laporan digenerate.
     */
    public const WORK_STATUS_ALL = 'all';

    public const WORK_STATUS_DONE = 'done';

    public const WORK_STATUS_DONE_IN_PROGRESS = 'done_and_in_progress';

    public const WORK_STATUSES = [
        self::WORK_STATUS_ALL => 'Semua status pekerjaan',
        self::WORK_STATUS_DONE => 'Hanya Done',
        self::WORK_STATUS_DONE_IN_PROGRESS => 'Done dan In Progress',
    ];

    /**
     * @param  array<int, int>|null  $planIds
     */
    public function build(
        CarbonInterface|string $date,
        ?array $planIds = null,
        ?User $user = null,
        ?string $workStatus = null,
    ): array {
        $day = Carbon::parse($date)->startOfDay();
        $workStatus = self::normalizeWorkStatus($workStatus);

        return [
            'date' => $day,
            'maintenance' => $this->maintenance($day),
            'housekeeping' => $this->housekeeping($day, $planIds, $user, $workStatus),
            'requests' => $this->requests($day),
        ];
    }

    /**
     * Normalisasi nilai filter status pekerjaan; nilai tak dikenal -> semua.
     */
    public static function normalizeWorkStatus(?string $workStatus): string
    {
        return array_key_exists((string) $workStatus, self::WORK_STATUSES)
            ? (string) $workStatus
            : self::WORK_STATUS_ALL;
    }

    /**
     * Daftar status task yang ikut laporan. Null berarti semua status.
     *
     * @return array<int, string>|null
     */
    public static function statusesForWorkStatus(?string $workStatus): ?array
    {
        return match (self::normalizeWorkStatus($workStatus)) {
            self::WORK_STATUS_DONE => ['Done'],
            self::WORK_STATUS_DONE_IN_PROGRESS => ['Done', 'In Progress'],
            default => null,
        };
    }

    /**
     * Daftar plan yang bisa dipilih untuk dicetak pada tanggal tertentu.
     * Hanya plan yang disetujui SPV GOS dan terlihat oleh user.
     *
     * @return Collection<int, HousekeepingPlan>
     */
    public function plansForDate(CarbonInterface|string $date, ?User $user = null): Collection
    {
        $day = Carbon::parse($date)->startOfDay();

        [$started, $active, $completed] = $this->resolvePlans($day, $user);

        return $started
            ->merge($active)
            ->merge($completed)
            ->unique('id')
            ->sortBy('plan_date')
            ->values();
    }

    /**
     * Susun laporan PDF untuk satu Plan Harian housekeeping, termasuk plan
     * yang belum direview/disetujui SPV GOS (dipakai untuk pratinjau).
     */
    public function buildForPlan(HousekeepingPlan $plan, ?User $user = null): array
    {
        $plan->loadMissing([
            'area.company',
            'area.supervisor',
            'approvedBy:id,name',
            'tasks.facility',
        ]);

        $day = Carbon::parse($plan->plan_date ?? now())->startOfDay();

        $tasks = $plan->tasks
            ->sortBy(fn (HousekeepingPlanTask $task): string => sprintf(
                '%s|%010d',
                (string) $task->facility?->name,
                (int) $task->id,
            ))
            ->values();

        $done = $tasks->where('status', 'Done')->count();
        $supervisor = (string) ($plan->area?->supervisor?->name ?: 'Tanpa Penanggung Jawab');
        $plans = collect([$plan]);

        return [
            'date' => $day,
            'maintenance' => $this->maintenance($day),
            'housekeeping' => [
                'work_status' => self::WORK_STATUS_ALL,
                'task_statuses' => null,
                'plans' => 1,
                'tasks_total' => $tasks->count(),
                'tasks_done' => $done,
                'tasks_in_progress' => $tasks->where('status', 'In Progress')->count(),
                'tasks_pending' => $tasks->where('status', 'Pending')->count(),
                'completion_rate' => $tasks->count() > 0
                    ? (int) round(($done / $tasks->count()) * 100)
                    : 0,
                'plans_started' => $plans,
                'plans_active' => collect(),
                'plans_completed_today' => collect(),
                'tasks_completed_today' => $tasks->where('status', 'Done')->values(),
                'tasks_today' => $tasks,
                'plans_by_supervisor' => collect([[
                    'supervisor' => $supervisor,
                    'started' => $plans,
                    'active' => collect(),
                    'completed' => collect(),
                ]]),
                'plan_list' => $plans,
            ],
            'requests' => $this->requests($day),
        ];
    }

    protected function maintenance(CarbonInterface $day): array
    {
        $base = WorkOrder::query()
            ->whereDate('start_at', $day)
            ->with(['equipment.equipmentType', 'equipment.area', 'technicianCoordinator']);

        $workOrders = (clone $base)->orderBy('start_at')->get();

        $workOrderIds = $workOrders->pluck('id');

        $checklistTotal = WorkOrderActivity::query()
            ->whereIn('work_order_id', $workOrderIds)
            ->count();

        $checklistDone = WorkOrderActivity::query()
            ->whereIn('work_order_id', $workOrderIds)
            ->where('executed', true)
            ->count();

        return [
            'total' => $workOrders->count(),
            'completed' => $workOrders->where('status', WorkOrder::STATUSES['Completed'])->count(),
            'in_progress' => $workOrders->where('status', WorkOrder::STATUSES['In Progress'])->count(),
            'pending' => $workOrders->where('status', WorkOrder::STATUSES['Pending'])->count(),
            'preventive' => $workOrders->where('classification', 'Preventive')->count(),
            'corrective' => $workOrders->where('classification', 'Corrective')->count(),
            'checklist_total' => $checklistTotal,
            'checklist_done' => $checklistDone,
            'completion_rate' => $workOrders->count() > 0
                ? (int) round(($workOrders->where('status', WorkOrder::STATUSES['Completed'])->count() / $workOrders->count()) * 100)
                : 0,
            'work_orders' => $workOrders,
        ];
    }

    /**
     * Ambil plan (started/active/completed) yang muncul pada laporan tanggal
     * tertentu, dengan batas visibilitas user dan filter plan terpilih.
     *
     * @param  array<int, int>|null  $planIds
     * @return array{0: Collection<int, HousekeepingPlan>, 1: Collection<int, HousekeepingPlan>, 2: Collection<int, HousekeepingPlan>}
     */
    protected function resolvePlans(CarbonInterface $day, ?User $user = null, ?array $planIds = null): array
    {
        $with = ['area.company', 'area.supervisor', 'approvedBy:id,name', 'tasks.facility'];

        $planIds = $planIds ?: null;

        // Laporan hanya memuat plan yang sudah direview & disetujui SPV GOS.
        // Plan yang masih menunggu/ditolak tidak menahan laporan, cukup
        // dilewati (lihat HousekeepingReportGate untuk daftar yang dilewati).
        $apply = function (Builder $query) use ($user, $planIds): Builder {
            $query->where('approval_status', HousekeepingPlan::APPROVAL_APPROVED);

            if ($user !== null) {
                HousekeepingVisibility::scopePlans($query, $user);
            }

            if ($planIds !== null) {
                $query->whereIn('id', $planIds);
            }

            return $query;
        };

        // Plan yang dimulai pada tanggal laporan.
        $started = $apply(
            HousekeepingPlan::query()
                ->whereDate('plan_date', $day)
                ->with($with)
                ->orderBy('id'),
        )->get();

        // Seluruh pekerjaan yang masih berjalan pada tanggal laporan, termasuk
        // yang sudah melewati SLA agar tidak ada pekerjaan yang "hilang" dari
        // laporan harian. Plan dengan SLA 14 hari tetap muncul setiap hari
        // sampai benar-benar selesai.
        $active = $apply(
            HousekeepingPlan::query()
                ->whereDate('plan_date', '<=', $day)
                ->where('status', '!=', HousekeepingPlan::STATUSES['Completed'])
                ->with($with)
                ->orderBy('plan_date'),
        )->get();

        // Plan yang selesai pada tanggal laporan (task terakhir Done di hari itu).
        $completedPlans = $apply(
            HousekeepingPlan::query()
                ->whereDate('plan_date', '<=', $day)
                ->where('status', HousekeepingPlan::STATUSES['Completed'])
                ->with($with)
                ->orderBy('plan_date'),
        )->get()
            ->filter(fn (HousekeepingPlan $plan): bool => $plan->completed_at?->toDateString() === $day->toDateString());

        return [$started, $active, $completedPlans];
    }

    /**
     * @param  array<int, int>|null  $planIds
     */
    protected function housekeeping(
        CarbonInterface $day,
        ?array $planIds = null,
        ?User $user = null,
        ?string $workStatus = null,
    ): array {
        $planIds = $planIds ?: null;
        $workStatus = self::normalizeWorkStatus($workStatus);
        $statuses = self::statusesForWorkStatus($workStatus);

        [$started, $active, $completedPlans] = $this->resolvePlans($day, $user, $planIds);

        // Task yang selesai pada tanggal laporan (bisa dari plan mana pun).
        $completedTasks = HousekeepingPlanTask::query()
            ->whereDate('completed_at', $day)
            ->when($statuses !== null, fn (Builder $query): Builder => $query->whereIn('status', $statuses))
            ->whereHas('plan', function (Builder $query) use ($user, $planIds): void {
                $query->where('approval_status', HousekeepingPlan::APPROVAL_APPROVED);

                if ($user !== null) {
                    HousekeepingVisibility::scopePlans($query, $user);
                }

                if ($planIds !== null) {
                    $query->whereIn('id', $planIds);
                }
            })
            ->with(['plan.area.company', 'plan.area.supervisor', 'facility'])
            ->orderBy('completed_at')
            ->get();

        // Saat filter status aktif, plan yang tidak punya satu pun pekerjaan
        // dengan status tersebut tidak perlu ditampilkan.
        if ($statuses !== null) {
            $hasMatchingTask = fn (HousekeepingPlan $plan): bool => $plan->tasks
                ->whereIn('status', $statuses)
                ->isNotEmpty();

            $started = $started->filter($hasMatchingTask)->values();
            $active = $active->filter($hasMatchingTask)->values();
            $completedPlans = $completedPlans->filter($hasMatchingTask)->values();
        }

        $planList = $active
            ->merge($completedPlans)
            ->merge($started)
            ->unique('id')
            ->sortBy('plan_date');

        $tasksOf = fn (HousekeepingPlan $plan): Collection => $statuses === null
            ? $plan->tasks
            : $plan->tasks->whereIn('status', $statuses)->values();

        $tasks = $active->flatMap($tasksOf);

        $done = $tasks->where('status', 'Done')->count();

        // Satu daftar berisi seluruh pekerjaan pada tanggal laporan:
        // checklist plan yang masih berjalan + pekerjaan yang selesai hari ini.
        // Dengan begitu sekali generate laporan seluruh pekerjaan tampil,
        // baik yang masih In Progress/Pending maupun yang sudah Done.
        $tasksToday = $active
            ->flatMap($tasksOf)
            ->merge($completedTasks)
            ->unique('id')
            ->sortBy([
                fn (HousekeepingPlanTask $task): string => (string) $task->plan?->area?->name,
                fn (HousekeepingPlanTask $task): int => (int) $task->plan?->plan_date?->getTimestamp(),
                fn (HousekeepingPlanTask $task): string => (string) $task->facility?->name,
                fn (HousekeepingPlanTask $task): int => (int) $task->id,
            ])
            ->values();

        // Plan yang dimulai hari ini tetapi belum masuk dua seksi lain.
        $startedOnly = $started
            ->reject(fn (HousekeepingPlan $plan): bool => $active->contains('id', $plan->id)
                || $completedPlans->contains('id', $plan->id))
            ->values();

        // Pisahkan laporan per penanggung jawab (PJ) area agar mudah dibaca
        // dan ditandatangani masing-masing PJ.
        $pjOf = fn (HousekeepingPlan $plan): string => (string) ($plan->area?->supervisor?->name ?: 'Tanpa Penanggung Jawab');

        $bySupervisor = $planList
            ->groupBy($pjOf)
            ->sortKeys()
            ->map(fn (Collection $plans, string $supervisor): array => [
                'supervisor' => $supervisor,
                'started' => $startedOnly->filter(fn (HousekeepingPlan $plan): bool => $pjOf($plan) === $supervisor)->values(),
                'active' => $active->filter(fn (HousekeepingPlan $plan): bool => $pjOf($plan) === $supervisor)->values(),
                'completed' => $completedPlans->filter(fn (HousekeepingPlan $plan): bool => $pjOf($plan) === $supervisor)->values(),
            ])
            ->values();

        return [
            'work_status' => $workStatus,
            'task_statuses' => $statuses,
            'plans' => $planList->count(),
            'tasks_total' => $tasks->count(),
            'tasks_done' => $done,
            'tasks_in_progress' => $tasks->where('status', 'In Progress')->count(),
            'tasks_pending' => $tasks->where('status', 'Pending')->count(),
            'completion_rate' => $tasks->count() > 0
                ? (int) round(($done / $tasks->count()) * 100)
                : 0,
            'plans_started' => $started,
            'plans_active' => $active,
            'plans_completed_today' => $completedPlans,
            'tasks_completed_today' => $completedTasks,
            'tasks_today' => $tasksToday,
            'plans_by_supervisor' => $bySupervisor,
            // Dipertahankan untuk kompatibilitas view/laporan lama.
            'plan_list' => $planList,
        ];
    }

    protected function requests(CarbonInterface $day): array
    {
        $maintenance = MaintenanceRequest::query()
            ->whereDate('damage_date', $day)
            ->with(['equipment.equipmentType', 'equipment.area'])
            ->orderBy('id')
            ->get();

        return [
            'maintenance_total' => $maintenance->count(),
            'maintenance_open' => $maintenance->where('status', MaintenanceRequest::STATUSES['Open'])->count(),
            'maintenance_completed' => $maintenance->where('status', MaintenanceRequest::STATUSES['Completed'])->count(),
            'maintenance_rejected' => $maintenance->where('status', MaintenanceRequest::STATUSES['Rejected'])->count(),
            'maintenance_list' => $maintenance,
        ];
    }
}

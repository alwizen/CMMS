<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\OverdueWorkOrderNotification;
use App\Support\Notify;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class NotifyOverdueWorkOrders extends Command
{
    protected $signature = 'work-orders:notify-overdue
        {--dry-run : Tampilkan penerima tanpa mengirim notifikasi}
        {--force : Abaikan jeda pengulangan dan kirim ulang}';

    protected $description = 'Kirim pengingat WO yang melewati expired_at, dengan eskalasi ke SPV MOS.';

    public function handle(): int
    {
        if (! config('maintenance.overdue.enabled', true)) {
            $this->info('Pengingat overdue nonaktif. Dilewati.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $repeatHours = (int) config('maintenance.overdue.repeat_after_hours', 20);
        $escalateDays = (int) config('maintenance.overdue.escalate_after_days', 3);
        $now = now();

        $query = WorkOrder::query()
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', $now)
            ->whereIn('status', [
                WorkOrder::STATUSES['Pending'],
                WorkOrder::STATUSES['In Progress'],
            ])
            ->with(['equipment', 'technicianCoordinator']);

        if (! $this->option('force')) {
            $cutoff = $now->copy()->subHours($repeatHours);
            $query->where(function ($query) use ($cutoff): void {
                $query->whereNull('overdue_notified_at')
                    ->orWhere('overdue_notified_at', '<=', $cutoff);
            });
        }

        $orders = $query->get();
        $sent = 0;

        foreach ($orders as $workOrder) {
            $overdueDays = (int) $workOrder->expired_at->diffInDays($now);
            $escalate = $overdueDays >= $escalateDays;
            $recipients = $this->recipients($workOrder, $escalate);

            if ($recipients->isEmpty()) {
                continue;
            }

            if ($dryRun) {
                $this->line(sprintf(
                    '[dry-run] WO %s overdue %d hari -> %s',
                    $workOrder->work_order_number ?? '#'.$workOrder->id,
                    $overdueDays,
                    $recipients->pluck('name')->implode(', '),
                ));
            } else {
                Notification::send($recipients, new OverdueWorkOrderNotification($workOrder));

                $workOrder->forceFill([
                    'overdue_notified_at' => $now,
                    'overdue_escalated_at' => $escalate
                        ? ($workOrder->overdue_escalated_at ?? $now)
                        : $workOrder->overdue_escalated_at,
                ])->saveQuietly();

                $this->info(sprintf(
                    'WO %s overdue %d hari -> %d penerima%s',
                    $workOrder->work_order_number ?? '#'.$workOrder->id,
                    $overdueDays,
                    $recipients->count(),
                    $escalate ? ' (eskalasi SPV)' : '',
                ));
            }

            $sent++;
        }

        $this->info(sprintf('%d notifikasi %s.', $sent, $dryRun ? 'calon terkirim' : 'diproses'));

        return self::SUCCESS;
    }

    /**
     * Koordinator + pool fungsi selalu menerima pengingat. Setelah melewati
     * ambang eskalasi, SPV MOS ikut menerima.
     *
     * @return Collection<int, User>
     */
    protected function recipients(WorkOrder $workOrder, bool $escalate): Collection
    {
        $users = collect();

        if ($workOrder->technicianCoordinator) {
            $users->push($workOrder->technicianCoordinator);
        }

        $users = $users->merge(Notify::forFungsi($workOrder->fungsi));

        if ($escalate) {
            $users = $users->merge(Notify::supervisors());
        }

        return $users
            ->filter()
            ->filter(fn (User $user): bool => (bool) $user->status)
            ->unique('id')
            ->values();
    }
}

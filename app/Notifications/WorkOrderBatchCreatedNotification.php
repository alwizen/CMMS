<?php

namespace App\Notifications;

use App\Filament\App\Resources\WorkOrders\WorkOrderResource;
use App\Models\WorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class WorkOrderBatchCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, int>  $workOrderIds
     */
    public function __construct(
        public string $fungsi,
        public array $workOrderIds,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $workOrders = $this->workOrders();
        $total = count($this->workOrderIds);

        $mail = (new MailMessage)
            ->subject("{$total} work order baru untuk fungsi {$this->fungsi}")
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Sebanyak {$total} work order baru dibuat otomatis untuk fungsi {$this->fungsi}.");

        $workOrders
            ->take(20)
            ->each(function (WorkOrder $wo) use ($mail): void {
                $mail->line(sprintf(
                    '- %s · %s · mulai %s',
                    $wo->work_order_number ?? '#'.$wo->id,
                    $wo->equipment?->tag_number ?? '-',
                    $wo->start_at?->format('d M Y') ?? '-',
                ));
            });

        if ($total > 20) {
            $mail->line('... dan '.($total - 20).' work order lainnya.');
        }

        return $mail
            ->action('Buka Daftar Work Order', WorkOrderResource::getUrl('index', panel: 'app'))
            ->line('Silakan kerjakan sesuai checklist.');
    }

    public function toArray(object $notifiable): array
    {
        $total = count($this->workOrderIds);

        return [
            'format' => 'filament',
            'duration' => 'persistent',
            'type' => 'work_order_batch_created',
            'fungsi' => $this->fungsi,
            'total' => $total,
            'work_order_ids' => $this->workOrderIds,
            'title' => 'Work Order Baru',
            'message' => "{$total} work order baru dibuat untuk fungsi {$this->fungsi}.",
            'body' => "{$total} work order baru dibuat untuk fungsi {$this->fungsi}.",
        ];
    }

    /**
     * @return Collection<int, WorkOrder>
     */
    protected function workOrders(): Collection
    {
        return WorkOrder::query()
            ->with('equipment')
            ->whereIn('id', $this->workOrderIds)
            ->orderBy('start_at')
            ->get();
    }
}

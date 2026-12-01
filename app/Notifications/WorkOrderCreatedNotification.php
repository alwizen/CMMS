<?php

namespace App\Notifications;

use App\Filament\App\Resources\WorkOrders\WorkOrderResource;
use App\Models\WorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkOrderCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public WorkOrder $workOrder) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $wo = $this->workOrder->loadMissing('equipment');

        return (new MailMessage)
            ->subject('Work order baru: '.($wo->work_order_number ?? '#'.$wo->id))
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Ada work order baru untuk equipment '.($wo->equipment?->tag_number ?? '-').'.')
            ->line('Klasifikasi: '.($wo->classification ?? '-'))
            ->when($wo->start_at, fn (MailMessage $mail) => $mail->line('Jadwal mulai: '.$wo->start_at->format('d M Y H:i')))
            ->when($wo->note, fn (MailMessage $mail) => $mail->line('Catatan: '.$wo->note))
            ->action('Buka Work Order', WorkOrderResource::getUrl('view', ['record' => $wo], panel: 'app'))
            ->line('Silakan mulai kerjakan sesuai checklist.');
    }

    public function toArray(object $notifiable): array
    {
        $wo = $this->workOrder;

        $message = sprintf(
            'WO %s (%s) baru dibuat.',
            $wo->work_order_number ?? "#{$wo->id}",
            $wo->equipment?->tag_number ?? '-'
        );

        return [
            'format' => 'filament',
            'duration' => 'persistent',
            'type' => 'work_order_created',
            'work_order_id' => $wo->id,
            'work_order_number' => $wo->work_order_number,
            'equipment_id' => $wo->equipment_id,
            'title' => 'Work Order Baru',
            'message' => $message,
            'body' => $message,
        ];
    }
}

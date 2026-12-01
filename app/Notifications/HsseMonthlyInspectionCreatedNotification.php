<?php

namespace App\Notifications;

use App\Filament\App\Resources\HsseMonthlyInspections\HsseMonthlyInspectionResource;
use App\Models\HsseMonthlyInspection;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HsseMonthlyInspectionCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public HsseMonthlyInspection $inspection) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inspection = $this->inspection;

        return (new MailMessage)
            ->subject('Inspection HSSE periode '.$inspection->period.' dibuat')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Inspection HSSE bulanan untuk periode '.$inspection->period.' telah dibuat.')
            ->line('Nomor inspection: '.($inspection->inspection_number ?? '#'.$inspection->id))
            ->line('Total item checklist: '.$inspection->items()->count())
            ->action('Buka Inspection HSSE', HsseMonthlyInspectionResource::getUrl('view', ['record' => $inspection], panel: 'app'))
            ->line('Silakan isi checklist inspection sesuai regu Anda sebelum akhir periode.');
    }

    public function toArray(object $notifiable): array
    {
        $inspection = $this->inspection;

        $message = sprintf(
            'Inspection HSSE %s periode %s baru dibuat.',
            $inspection->inspection_number ?? "#{$inspection->id}",
            $inspection->period
        );

        return [
            'format' => 'filament',
            'duration' => 'persistent',
            'type' => 'hsse_inspection_created',
            'inspection_id' => $inspection->id,
            'inspection_number' => $inspection->inspection_number,
            'period' => $inspection->period,
            'title' => 'Inspection HSSE Baru',
            'message' => $message,
            'body' => $message,
        ];
    }
}

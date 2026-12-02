<?php

namespace App\Notifications;

use App\Filament\Resources\MaintenanceRequests\MaintenanceRequestResource;
use App\Models\MaintenanceRequest;
use App\Support\Downtime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Pemberitahuan bahwa sebuah equipment tercatat downtime saat request
 * disetujui. Dikirim ke seluruh user aktif kecuali role patra-jasa.
 */
class EquipmentDowntimeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public MaintenanceRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $request = $this->request->loadMissing('equipment.area', 'approvedBy');
        $equipment = $request->equipment;

        return (new MailMessage)
            ->subject('Downtime equipment: '.($equipment?->tag_number ?? $request->request_number))
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Equipment '.($equipment?->tag_number ?? '-').' ('.($equipment?->area?->name ?? '-').') tercatat downtime.')
            ->line('Request: '.($request->request_number ?? '#'.$request->id))
            ->when($request->description, fn (MailMessage $mail) => $mail->line('Masalah: '.$request->description))
            ->when(
                $request->downtime_estimated_minutes,
                fn (MailMessage $mail) => $mail->line('Estimasi downtime: '.Downtime::formatMinutes($request->downtime_estimated_minutes)),
            )
            ->when($request->approvedBy, fn (MailMessage $mail) => $mail->line('Disetujui oleh: '.$request->approvedBy->name))
            ->action('Buka Request', MaintenanceRequestResource::getUrl('view', ['record' => $request]));
    }

    public function toArray(object $notifiable): array
    {
        $request = $this->request;
        $equipment = $request->equipment;
        $tag = $equipment?->tag_number ?? '-';

        $message = sprintf(
            'Equipment %s tercatat downtime (request %s).',
            $tag,
            $request->request_number ?? "#{$request->id}",
        );

        if ($request->downtime_estimated_minutes) {
            $message .= ' Estimasi '.Downtime::formatMinutes($request->downtime_estimated_minutes).'.';
        }

        return [
            'format' => 'filament',
            'duration' => 'persistent',
            'type' => 'equipment_downtime',
            'request_id' => $request->id,
            'request_number' => $request->request_number,
            'equipment_id' => $request->equipment_id,
            'equipment_tag_number' => $equipment?->tag_number,
            'downtime_estimated_minutes' => $request->downtime_estimated_minutes,
            'title' => 'Downtime Equipment',
            'message' => $message,
            'body' => $message,
        ];
    }
}

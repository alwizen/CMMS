<?php

namespace App\Notifications;

use App\Filament\App\Resources\HousekeepingPlans\HousekeepingPlanResource;
use App\Models\HousekeepingPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HousekeepingPlanAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public HousekeepingPlan $plan) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plan = $this->plan->loadMissing('area');

        return (new MailMessage)
            ->subject('Plan Harian housekeeping baru: '.($plan->plan_number ?? '#'.$plan->id))
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Anda ditugaskan pada Plan Harian housekeeping area '.($plan->area?->name ?? '-').'.')
            ->when($plan->plan_date, fn (MailMessage $mail) => $mail->line('Tanggal plan: '.$plan->plan_date->format('d M Y')))
            ->line('Total item checklist: '.$plan->tasks()->count())
            ->action('Buka Plan Harian', HousekeepingPlanResource::getUrl('view', ['record' => $plan], panel: 'app'))
            ->line('Silakan kerjakan checklist beserta dokumentasi foto before/after.');
    }

    public function toArray(object $notifiable): array
    {
        $plan = $this->plan;

        $message = sprintf(
            'Plan %s (%s) ditugaskan kepada Anda.',
            $plan->plan_number ?? "#{$plan->id}",
            $plan->area?->name ?? '-'
        );

        return [
            'format' => 'filament',
            'duration' => 'persistent',
            'type' => 'housekeeping_plan_assigned',
            'plan_id' => $plan->id,
            'plan_number' => $plan->plan_number,
            'housekeeping_area_id' => $plan->housekeeping_area_id,
            'title' => 'Plan Harian Baru',
            'message' => $message,
            'body' => $message,
        ];
    }
}

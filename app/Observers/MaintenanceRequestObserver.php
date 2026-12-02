<?php

namespace App\Observers;

use App\Models\MaintenanceRequest;
use App\Notifications\EquipmentDowntimeNotification;
use App\Notifications\MaintenanceRequestPendingNotification;
use App\Support\Notify;
use Illuminate\Support\Facades\Notification;

class MaintenanceRequestObserver
{
    public function created(MaintenanceRequest $request): void
    {
        if ($request->status !== MaintenanceRequest::STATUSES['Open']) {
            return;
        }

        $recipients = Notify::supervisors();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new MaintenanceRequestPendingNotification($request));
    }

    /**
     * Beri tahu seluruh user (kecuali patra-jasa) saat downtime diizinkan
     * pada approval request.
     */
    public function updated(MaintenanceRequest $request): void
    {
        if (! $request->downtime_allowed) {
            return;
        }

        // Downtime baru berlaku setelah request disetujui.
        if (! in_array($request->status, [
            MaintenanceRequest::STATUSES['Approved'],
            MaintenanceRequest::STATUSES['Assigned'],
            MaintenanceRequest::STATUSES['In Progress'],
            MaintenanceRequest::STATUSES['Completed'],
        ], true)) {
            return;
        }

        $becameApproved = $request->wasChanged('status')
            && $request->status === MaintenanceRequest::STATUSES['Approved'];

        $downtimeEnabled = $request->wasChanged('downtime_allowed');

        if (! $becameApproved && ! $downtimeEnabled) {
            return;
        }

        $recipients = Notify::downtimeRecipients();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new EquipmentDowntimeNotification($request));
    }
}

<?php

namespace App\Observers;

use App\Models\HousekeepingPlan;

/**
 * Notifikasi verifikasi SPV GOS dikirim oleh HousekeepingPlan ketika
 * pekerjaan selesai (`syncStatusFromTasks` -> `notifyPendingVerification`),
 * bukan saat plan dibuat. Observer ini menangani penautan PJ area saat plan
 * dibuat dan pengajuan ulang setelah plan ditolak.
 */
class HousekeepingPlanObserver
{
    public function created(HousekeepingPlan $plan): void
    {
        $plan->loadMissing('area.supervisor');

        $supervisor = $plan->area?->supervisor;

        // PJ area (patra-jasa) otomatis ditugaskan ke plan agar muncul di
        // daftar tugasnya dan menerima notifikasi email.
        if ($supervisor !== null && $supervisor->status) {
            $plan->users()->syncWithoutDetaching([$supervisor->id]);
        }
    }

    public function updated(HousekeepingPlan $plan): void
    {
        if (! $plan->wasChanged('approval_status')) {
            return;
        }

        if ($plan->approval_status !== HousekeepingPlan::APPROVAL_PENDING) {
            return;
        }

        // Plan yang sebelumnya ditolak diajukan ulang: minta verifikasi lagi.
        if ($plan->status === HousekeepingPlan::STATUSES['Completed']) {
            $plan->notifyPendingVerification();
        }
    }
}

<?php

namespace App\Support;

use App\Models\User;
use App\Support\Report\DailyReport;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/**
 * Membaca dan memvalidasi pilihan plan (`plan_ids`) untuk laporan harian
 * housekeeping.
 */
class HousekeepingPlanSelection
{
    /**
     * Baca `plan_ids` dari request (boleh array atau nilai tunggal) menjadi
     * daftar id unik yang valid.
     *
     * @return array<int, int>
     */
    public static function fromRequest(Request $request): array
    {
        $raw = $request->query('plan_ids', []);

        if (! is_array($raw)) {
            $raw = [$raw];
        }

        return collect($raw)
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pastikan seluruh plan terpilih termasuk plan yang boleh dilihat user
     * pada tanggal tersebut.
     *
     * @param  array<int, int>  $planIds
     * @return array<int, int>
     */
    public static function ensureAllowed(array $planIds, CarbonInterface|string $date, ?User $user): array
    {
        if ($planIds === []) {
            return [];
        }

        $allowed = app(DailyReport::class)
            ->plansForDate($date, $user)
            ->pluck('id')
            ->all();

        abort_if(
            array_diff($planIds, $allowed) !== [],
            403,
            'Sebagian laporan yang dipilih bukan milik Anda.',
        );

        return array_values(array_intersect($planIds, $allowed));
    }
}

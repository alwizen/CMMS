<?php

namespace App\Support;

use App\Models\HsseInspectionItem;
use App\Models\HsseMonthlyInspection;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Batas visibilitas modul HSSE bulanan.
 *
 * - SPV HSSE, FTM, super admin, pengawas: melihat seluruh inspection.
 * - Petugas HSSE: hanya item milik regunya, dan inspection yang punya item
 *   regu tersebut.
 */
class HsseVisibility
{
    /**
     * @var list<string>
     */
    public const FULL_ACCESS_ROLES = [
        'spv_hsse',
        'ftm',
        'super_admin',
        'pengawas',
    ];

    public static function hasFullAccess(?User $user): bool
    {
        if (! $user || ! $user->status) {
            return false;
        }

        return $user->hasAnyRole(static::FULL_ACCESS_ROLES);
    }

    /**
     * Inspection yang boleh dilihat user.
     */
    public static function scopeInspections(Builder $query, ?User $user): Builder
    {
        if (! $user || ! $user->status) {
            return $query->whereRaw('1 = 0');
        }

        if (static::hasFullAccess($user)) {
            return $query;
        }

        if ($user->regu_id === null) {
            return $query->whereRaw('1 = 0');
        }

        $reguId = $user->regu_id;

        return $query->whereHas(
            'items',
            fn (Builder $items) => $items->where('regu_id', $reguId),
        );
    }

    /**
     * Item checklist yang boleh diisi/dilihat user.
     */
    public static function scopeItems(Builder $query, ?User $user): Builder
    {
        if (! $user || ! $user->status) {
            return $query->whereRaw('1 = 0');
        }

        if (static::hasFullAccess($user)) {
            return $query;
        }

        if ($user->regu_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('regu_id', $user->regu_id);
    }

    public static function canViewInspection(HsseMonthlyInspection $inspection, ?User $user): bool
    {
        if (! $user || ! $user->status) {
            return false;
        }

        if (static::hasFullAccess($user)) {
            return true;
        }

        if ($user->regu_id === null) {
            return false;
        }

        return $inspection->items()
            ->where('regu_id', $user->regu_id)
            ->exists();
    }

    /**
     * Boleh mengisi item: item milik regu user, inspection belum final, dan
     * periode inspection adalah bulan berjalan.
     */
    public static function canFillItem(HsseInspectionItem $item, ?User $user): bool
    {
        if (! $user || ! $user->status) {
            return false;
        }

        $inspection = $item->inspection;

        if ($inspection === null || ! $inspection->isFillablePeriod()) {
            return false;
        }

        if (static::hasFullAccess($user)) {
            return true;
        }

        return $user->regu_id !== null && $item->regu_id === $user->regu_id;
    }
}

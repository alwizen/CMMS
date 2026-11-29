<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HsseMonthlyInspection;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class HsseMonthlyInspectionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HsseMonthlyInspection');
    }

    public function view(AuthUser $authUser, HsseMonthlyInspection $hsseMonthlyInspection): bool
    {
        return $authUser->can('View:HsseMonthlyInspection');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HsseMonthlyInspection');
    }

    public function update(AuthUser $authUser, HsseMonthlyInspection $hsseMonthlyInspection): bool
    {
        return $authUser->can('Update:HsseMonthlyInspection');
    }

    public function delete(AuthUser $authUser, HsseMonthlyInspection $hsseMonthlyInspection): bool
    {
        return $authUser->can('Delete:HsseMonthlyInspection');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HsseMonthlyInspection');
    }

    public function restore(AuthUser $authUser, HsseMonthlyInspection $hsseMonthlyInspection): bool
    {
        return $authUser->can('Restore:HsseMonthlyInspection');
    }

    public function forceDelete(AuthUser $authUser, HsseMonthlyInspection $hsseMonthlyInspection): bool
    {
        return $authUser->can('ForceDelete:HsseMonthlyInspection');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HsseMonthlyInspection');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HsseMonthlyInspection');
    }

    public function replicate(AuthUser $authUser, HsseMonthlyInspection $hsseMonthlyInspection): bool
    {
        return $authUser->can('Replicate:HsseMonthlyInspection');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HsseMonthlyInspection');
    }
}

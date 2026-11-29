<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HsseEquipment;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class HsseEquipmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HsseEquipment');
    }

    public function view(AuthUser $authUser, HsseEquipment $hsseEquipment): bool
    {
        return $authUser->can('View:HsseEquipment');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HsseEquipment');
    }

    public function update(AuthUser $authUser, HsseEquipment $hsseEquipment): bool
    {
        return $authUser->can('Update:HsseEquipment');
    }

    public function delete(AuthUser $authUser, HsseEquipment $hsseEquipment): bool
    {
        return $authUser->can('Delete:HsseEquipment');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HsseEquipment');
    }

    public function restore(AuthUser $authUser, HsseEquipment $hsseEquipment): bool
    {
        return $authUser->can('Restore:HsseEquipment');
    }

    public function forceDelete(AuthUser $authUser, HsseEquipment $hsseEquipment): bool
    {
        return $authUser->can('ForceDelete:HsseEquipment');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HsseEquipment');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HsseEquipment');
    }

    public function replicate(AuthUser $authUser, HsseEquipment $hsseEquipment): bool
    {
        return $authUser->can('Replicate:HsseEquipment');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HsseEquipment');
    }
}

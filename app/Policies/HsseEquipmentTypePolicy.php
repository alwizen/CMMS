<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HsseEquipmentType;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class HsseEquipmentTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HsseEquipmentType');
    }

    public function view(AuthUser $authUser, HsseEquipmentType $hsseEquipmentType): bool
    {
        return $authUser->can('View:HsseEquipmentType');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HsseEquipmentType');
    }

    public function update(AuthUser $authUser, HsseEquipmentType $hsseEquipmentType): bool
    {
        return $authUser->can('Update:HsseEquipmentType');
    }

    public function delete(AuthUser $authUser, HsseEquipmentType $hsseEquipmentType): bool
    {
        return $authUser->can('Delete:HsseEquipmentType');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HsseEquipmentType');
    }

    public function restore(AuthUser $authUser, HsseEquipmentType $hsseEquipmentType): bool
    {
        return $authUser->can('Restore:HsseEquipmentType');
    }

    public function forceDelete(AuthUser $authUser, HsseEquipmentType $hsseEquipmentType): bool
    {
        return $authUser->can('ForceDelete:HsseEquipmentType');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HsseEquipmentType');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HsseEquipmentType');
    }

    public function replicate(AuthUser $authUser, HsseEquipmentType $hsseEquipmentType): bool
    {
        return $authUser->can('Replicate:HsseEquipmentType');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HsseEquipmentType');
    }
}

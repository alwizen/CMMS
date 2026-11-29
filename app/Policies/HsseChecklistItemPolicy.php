<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HsseChecklistItem;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class HsseChecklistItemPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HsseChecklistItem');
    }

    public function view(AuthUser $authUser, HsseChecklistItem $model): bool
    {
        return $authUser->can('View:HsseChecklistItem');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HsseChecklistItem');
    }

    public function update(AuthUser $authUser, HsseChecklistItem $model): bool
    {
        return $authUser->can('Update:HsseChecklistItem');
    }

    public function delete(AuthUser $authUser, HsseChecklistItem $model): bool
    {
        return $authUser->can('Delete:HsseChecklistItem');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HsseChecklistItem');
    }

    public function restore(AuthUser $authUser, HsseChecklistItem $model): bool
    {
        return $authUser->can('Restore:HsseChecklistItem');
    }

    public function forceDelete(AuthUser $authUser, HsseChecklistItem $model): bool
    {
        return $authUser->can('ForceDelete:HsseChecklistItem');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HsseChecklistItem');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HsseChecklistItem');
    }

    public function replicate(AuthUser $authUser, HsseChecklistItem $model): bool
    {
        return $authUser->can('Replicate:HsseChecklistItem');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HsseChecklistItem');
    }
}

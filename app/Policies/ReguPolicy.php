<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Regu;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ReguPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Regu');
    }

    public function view(AuthUser $authUser, Regu $regu): bool
    {
        return $authUser->can('View:Regu');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Regu');
    }

    public function update(AuthUser $authUser, Regu $regu): bool
    {
        return $authUser->can('Update:Regu');
    }

    public function delete(AuthUser $authUser, Regu $regu): bool
    {
        return $authUser->can('Delete:Regu');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Regu');
    }

    public function restore(AuthUser $authUser, Regu $regu): bool
    {
        return $authUser->can('Restore:Regu');
    }

    public function forceDelete(AuthUser $authUser, Regu $regu): bool
    {
        return $authUser->can('ForceDelete:Regu');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Regu');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Regu');
    }

    public function replicate(AuthUser $authUser, Regu $regu): bool
    {
        return $authUser->can('Replicate:Regu');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Regu');
    }
}

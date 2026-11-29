<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\WorkOrderFinding;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class WorkOrderFindingPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkOrderFinding');
    }

    public function view(AuthUser $authUser, WorkOrderFinding $workOrderFinding): bool
    {
        return $authUser->can('View:WorkOrderFinding');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkOrderFinding');
    }

    public function update(AuthUser $authUser, WorkOrderFinding $workOrderFinding): bool
    {
        return $authUser->can('Update:WorkOrderFinding');
    }

    public function delete(AuthUser $authUser, WorkOrderFinding $workOrderFinding): bool
    {
        return $authUser->can('Delete:WorkOrderFinding');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkOrderFinding');
    }

    public function restore(AuthUser $authUser, WorkOrderFinding $workOrderFinding): bool
    {
        return $authUser->can('Restore:WorkOrderFinding');
    }

    public function forceDelete(AuthUser $authUser, WorkOrderFinding $workOrderFinding): bool
    {
        return $authUser->can('ForceDelete:WorkOrderFinding');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkOrderFinding');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkOrderFinding');
    }

    public function replicate(AuthUser $authUser, WorkOrderFinding $workOrderFinding): bool
    {
        return $authUser->can('Replicate:WorkOrderFinding');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkOrderFinding');
    }
}

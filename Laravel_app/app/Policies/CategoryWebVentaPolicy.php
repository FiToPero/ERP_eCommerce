<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CategoryWebVenta;
use Illuminate\Auth\Access\HandlesAuthorization;

class CategoryWebVentaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CategoryWebVenta');
    }

    public function view(AuthUser $authUser, CategoryWebVenta $categoryWebVenta): bool
    {
        return $authUser->can('View:CategoryWebVenta');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CategoryWebVenta');
    }

    public function update(AuthUser $authUser, CategoryWebVenta $categoryWebVenta): bool
    {
        return $authUser->can('Update:CategoryWebVenta');
    }

    public function delete(AuthUser $authUser, CategoryWebVenta $categoryWebVenta): bool
    {
        return $authUser->can('Delete:CategoryWebVenta');
    }

    public function restore(AuthUser $authUser, CategoryWebVenta $categoryWebVenta): bool
    {
        return $authUser->can('Restore:CategoryWebVenta');
    }

    public function forceDelete(AuthUser $authUser, CategoryWebVenta $categoryWebVenta): bool
    {
        return $authUser->can('ForceDelete:CategoryWebVenta');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CategoryWebVenta');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CategoryWebVenta');
    }

    public function replicate(AuthUser $authUser, CategoryWebVenta $categoryWebVenta): bool
    {
        return $authUser->can('Replicate:CategoryWebVenta');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CategoryWebVenta');
    }

}
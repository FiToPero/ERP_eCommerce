<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CategoryWebEcommerce;
use Illuminate\Auth\Access\HandlesAuthorization;

class CategoryWebEcommercePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CategoryWebEcommerce');
    }

    public function view(AuthUser $authUser, CategoryWebEcommerce $categoryWebEcommerce): bool
    {
        return $authUser->can('View:CategoryWebEcommerce');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CategoryWebEcommerce');
    }

    public function update(AuthUser $authUser, CategoryWebEcommerce $categoryWebEcommerce): bool
    {
        return $authUser->can('Update:CategoryWebEcommerce');
    }

    public function delete(AuthUser $authUser, CategoryWebEcommerce $categoryWebEcommerce): bool
    {
        return $authUser->can('Delete:CategoryWebEcommerce');
    }

    public function restore(AuthUser $authUser, CategoryWebEcommerce $categoryWebEcommerce): bool
    {
        return $authUser->can('Restore:CategoryWebEcommerce');
    }

    public function forceDelete(AuthUser $authUser, CategoryWebEcommerce $categoryWebEcommerce): bool
    {
        return $authUser->can('ForceDelete:CategoryWebEcommerce');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CategoryWebEcommerce');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CategoryWebEcommerce');
    }

    public function replicate(AuthUser $authUser, CategoryWebEcommerce $categoryWebEcommerce): bool
    {
        return $authUser->can('Replicate:CategoryWebEcommerce');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CategoryWebEcommerce');
    }

}
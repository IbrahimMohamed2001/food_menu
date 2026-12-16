<?php

namespace Modules\Menu\Policies;

use App\Models\User;
use Modules\Menu\Models\MenuItem;

/**
 * Menu managers and administrators manage the menu items. Order operators open the Items list
 * only to mark items sold out and available again, because the kitchen notices shortages first.
 */
class MenuItemPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->canManageMenu() || $user->canProcessOrders();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MenuItem $menuItem): bool
    {
        return $user->canManageMenu();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->canManageMenu();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MenuItem $menuItem): bool
    {
        return $user->canManageMenu();
    }

    /**
     * Determine whether the user can mark the item sold out or available again.
     */
    public function changeAvailability(User $user, MenuItem $menuItem): bool
    {
        return $user->canManageMenu() || $user->canProcessOrders();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MenuItem $menuItem): bool
    {
        return $user->canManageMenu();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MenuItem $menuItem): bool
    {
        return $user->canManageMenu();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MenuItem $menuItem): bool
    {
        return false;
    }
}

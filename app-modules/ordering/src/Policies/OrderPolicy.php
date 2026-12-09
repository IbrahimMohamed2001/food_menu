<?php

namespace Modules\Ordering\Policies;

use App\Models\User;
use Modules\Ordering\Models\Order;

/**
 * Administrators and order operators handle orders. Orders come only from tablets and are
 * never edited or deleted by staff; Filament allows abilities a policy leaves out, so they
 * are denied explicitly.
 */
class OrderPolicy
{
    /**
     * Determine whether the user can view any orders.
     */
    public function viewAny(User $user): bool
    {
        return $user->canProcessOrders();
    }

    /**
     * Determine whether the user can view the order.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->canProcessOrders();
    }

    /**
     * Determine whether the user can move the order through the status workflow.
     */
    public function changeStatus(User $user, Order $order): bool
    {
        return $user->canProcessOrders();
    }

    /**
     * Determine whether the user can create orders.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the order.
     */
    public function update(User $user, Order $order): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the order.
     */
    public function delete(User $user, Order $order): bool
    {
        return false;
    }
}

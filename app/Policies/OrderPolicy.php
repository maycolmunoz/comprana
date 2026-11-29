<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class OrderPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Order');
    }

    public function author(AuthUser $authUser, Order $order): bool
    {
        return $authUser->id === $order->customer_id;
    }

    public function view(AuthUser $authUser, Order $order): bool
    {
        return $authUser->can('View:Order');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, Order $order): bool
    {
        if (! $authUser->can('Update:Order') || ! $order->isPaid()) {
            return false;
        }

        if ($authUser->isDispatcher()
            && $order->status === OrderStatus::Processing
            && ($order->dispatcher_id === null || $order->dispatcher_id === $authUser->id)) {
            return true;
        }

        if ($authUser->isDelivery()
            && $order->status === OrderStatus::InTransit
            && ($order->delivery_id === null || $order->delivery_id === $authUser->id)) {
            return true;
        }

        return false;
    }

    public function delete(AuthUser $authUser, Order $order): bool
    {
        return false;
    }

    public function restore(AuthUser $authUser, Order $order): bool
    {
        return false;
    }

    public function forceDelete(AuthUser $authUser, Order $order): bool
    {
        return false;
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function replicate(AuthUser $authUser, Order $order): bool
    {
        return false;
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Order');
    }
}

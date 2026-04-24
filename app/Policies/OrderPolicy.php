<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->organization_id === $user->organization_id
            && $order->unit_id === $user->unit_id;
    }
}

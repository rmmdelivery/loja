<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['cliente', 'adm', 'gerente', 'desenvolvedor']);
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        if ($user->hasRole(['adm', 'gerente', 'desenvolvedor'])) {
            return true;
        }

        return $ticket->user_id === $user->id;
    }

    public function create(User $user, Order $order): bool
    {
        if ($user->hasRole(['adm', 'gerente', 'desenvolvedor'])) {
            return true;
        }

        return $order->user_id === $user->id;
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        if ($user->hasRole(['adm', 'gerente', 'desenvolvedor'])) {
            return true;
        }

        return $ticket->user_id === $user->id;
    }

    public function close(User $user): bool
    {
        return $user->hasRole(['adm', 'gerente', 'desenvolvedor']);
    }
}

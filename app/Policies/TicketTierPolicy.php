<?php

namespace App\Policies;

use App\Models\TicketTier;
use App\Models\User;

/**
 * Permission names used by this policy (must exist in the `permissions`
 * table and be seeded by PermissionSeeder):
 *
 *  - tickettier.view
 *  - tickettier.create
 *  - tickettier.update
 *  - tickettier.delete
 *  - tickettier.publish
 */
class TicketTierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('tickettier.view');
    }

    public function view(User $user, TicketTier $ticketTier): bool
    {
        return $user->hasPermissionTo('tickettier.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('tickettier.create');
    }

    public function update(User $user, TicketTier $ticketTier): bool
    {
        return $user->hasPermissionTo('tickettier.update');
    }

    public function delete(User $user, TicketTier $ticketTier): bool
    {
        return $user->hasPermissionTo('tickettier.delete');
    }

    public function publish(User $user, TicketTier $ticketTier): bool
    {
        return $user->hasPermissionTo('tickettier.publish');
    }
}

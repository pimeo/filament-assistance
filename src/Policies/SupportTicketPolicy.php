<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class SupportTicketPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return FilamentAssistance::access()->canUseAssistance($user)
            || FilamentAssistance::access()->isAgent($user);
    }

    public function view(Authenticatable $user, SupportTicket $ticket): bool
    {
        return FilamentAssistance::access()->isAgent($user) || $ticket->isCreatedBy($user);
    }

    public function create(Authenticatable $user): bool
    {
        return FilamentAssistance::access()->canUseAssistance($user);
    }

    public function reply(Authenticatable $user, SupportTicket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function updateStatus(Authenticatable $user, SupportTicket $ticket): bool
    {
        return FilamentAssistance::access()->isAgent($user);
    }

    public function assign(Authenticatable $user, SupportTicket $ticket): bool
    {
        return FilamentAssistance::access()->isAgent($user);
    }

    /** Agents triage, creators may label their own tickets. */
    public function updateTags(Authenticatable $user, SupportTicket $ticket): bool
    {
        return FilamentAssistance::access()->isAgent($user) || $ticket->isCreatedBy($user);
    }

    public function writeInternalNote(Authenticatable $user, SupportTicket $ticket): bool
    {
        return FilamentAssistance::access()->isAgent($user);
    }

    public function update(Authenticatable $user, SupportTicket $ticket): bool
    {
        return false;
    }

    public function delete(Authenticatable $user, SupportTicket $ticket): bool
    {
        return false;
    }
}

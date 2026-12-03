<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Pimeo\FilamentAssistance\Models\SupportMessage;

/**
 * Only the author may edit or delete a message, and only while they can still see the ticket.
 */
class SupportMessagePolicy
{
    public function update(Authenticatable $user, SupportMessage $message): bool
    {
        return $message->isAuthoredBy($user)
            && $message->ticket !== null
            && Gate::forUser($user)->allows('reply', $message->ticket);
    }

    public function delete(Authenticatable $user, SupportMessage $message): bool
    {
        return $this->update($user, $message);
    }
}

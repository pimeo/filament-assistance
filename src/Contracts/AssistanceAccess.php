<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Single seam between the plugin and the host application's authorization model.
 */
interface AssistanceAccess
{
    /** May open the hub, create tickets and follow their own tickets. */
    public function canUseAssistance(?Authenticatable $user): bool;

    /** Support agent: sees every ticket, writes internal notes, can be assigned, receives new-ticket mails. */
    public function isAgent(?Authenticatable $user): bool;

    /** May manage FAQ entries and release notes. */
    public function canManageContent(?Authenticatable $user): bool;

    /**
     * Query of every support agent.
     *
     * @return Builder<covariant Model>
     */
    public function agentsQuery(): Builder;
}

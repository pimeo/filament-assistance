<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Services;

use Pimeo\FilamentAssistance\FilamentAssistance;

/**
 * Auto-assigns new tickets when exactly one support agent exists.
 */
class AutoAssignAgent
{
    public function soleAgentId(): int|string|null
    {
        $agents = FilamentAssistance::access()->agentsQuery()->limit(2)->get();

        return $agents->count() === 1 ? $agents->first()->getKey() : null;
    }
}

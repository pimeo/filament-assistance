<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Access;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Pimeo\FilamentAssistance\Contracts\AssistanceAccess;
use Pimeo\FilamentAssistance\FilamentAssistance;

/**
 * Default access: compares one user attribute (e.g. "role") against configured lists.
 */
class RoleAttributeAccess implements AssistanceAccess
{
    public function canUseAssistance(?Authenticatable $user): bool
    {
        return $this->hasRoleIn($user, 'users');
    }

    public function isAgent(?Authenticatable $user): bool
    {
        return $this->hasRoleIn($user, 'agents');
    }

    public function canManageContent(?Authenticatable $user): bool
    {
        return $this->hasRoleIn($user, 'managers');
    }

    public function agentsQuery(): Builder
    {
        /** @var class-string<Model> $model */
        $model = FilamentAssistance::userModel();

        return $model::query()->whereIn($this->attribute(), $this->roles('agents'));
    }

    private function hasRoleIn(?Authenticatable $user, string $list): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        return in_array($user->getAttribute($this->attribute()), $this->roles($list), true);
    }

    private function attribute(): string
    {
        return (string) config('filament-assistance.roles.attribute', 'role');
    }

    /**
     * @return list<string>
     */
    private function roles(string $list): array
    {
        return array_values((array) config('filament-assistance.roles.'.$list, []));
    }
}

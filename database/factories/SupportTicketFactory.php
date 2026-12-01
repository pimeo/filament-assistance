<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Database\Factories;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    protected $model = SupportTicket::class;

    public function definition(): array
    {
        return [
            'created_by' => FilamentAssistance::userModel()::factory(),
            'assignee_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => SupportTicketStatus::Open,
            'page_url' => fake()->url(),
            'user_agent' => fake()->userAgent(),
            'app_version' => 'local',
        ];
    }

    public function assignedTo(Authenticatable $agent): static
    {
        return $this->state(fn (): array => ['assignee_id' => $agent->getAuthIdentifier()]);
    }

    public function status(SupportTicketStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }
}

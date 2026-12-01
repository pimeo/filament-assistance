<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;

/**
 * @extends Factory<SupportMessage>
 */
class SupportMessageFactory extends Factory
{
    protected $model = SupportMessage::class;

    public function definition(): array
    {
        return [
            'support_ticket_id' => SupportTicket::factory(),
            'user_id' => FilamentAssistance::userModel()::factory(),
            'body' => fake()->paragraph(),
            'is_internal' => false,
        ];
    }

    public function internal(): static
    {
        return $this->state(fn (): array => ['is_internal' => true]);
    }
}

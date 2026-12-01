<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => 'staff',
        ];
    }

    public function agent(): static
    {
        return $this->state(fn (): array => ['role' => 'developer']);
    }

    public function owner(): static
    {
        return $this->state(fn (): array => ['role' => 'owner']);
    }

    public function client(): static
    {
        return $this->state(fn (): array => ['role' => 'client']);
    }
}

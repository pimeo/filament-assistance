<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pimeo\FilamentAssistance\Models\ReleaseNote;

/**
 * @extends Factory<ReleaseNote>
 */
class ReleaseNoteFactory extends Factory
{
    protected $model = ReleaseNote::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'body' => fake()->paragraph(),
            'published_at' => now()->subDay(),
            'is_published' => true,
        ];
    }
}

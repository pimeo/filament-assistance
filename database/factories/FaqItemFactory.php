<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pimeo\FilamentAssistance\Models\FaqCategory;
use Pimeo\FilamentAssistance\Models\FaqItem;

/**
 * @extends Factory<FaqItem>
 */
class FaqItemFactory extends Factory
{
    protected $model = FaqItem::class;

    public function definition(): array
    {
        return [
            'staff_faq_category_id' => FaqCategory::factory(),
            'question' => rtrim(fake()->sentence(), '.').' ?',
            'body' => '<p>'.e(fake()->paragraph()).'</p>',
            'media' => null,
            'sort' => 0,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }
}

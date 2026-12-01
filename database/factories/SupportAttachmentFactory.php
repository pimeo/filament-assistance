<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;
use Pimeo\FilamentAssistance\Models\SupportAttachment;
use Pimeo\FilamentAssistance\Models\SupportMessage;

/**
 * @extends Factory<SupportAttachment>
 */
class SupportAttachmentFactory extends Factory
{
    protected $model = SupportAttachment::class;

    public function definition(): array
    {
        return [
            'support_message_id' => SupportMessage::factory(),
            'disk' => 'local',
            'path' => 'support/'.fake()->uuid().'.pdf',
            'original_name' => 'document.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => 1024,
            'kind' => SupportAttachmentKind::Upload,
            'recorded_at' => null,
        ];
    }
}

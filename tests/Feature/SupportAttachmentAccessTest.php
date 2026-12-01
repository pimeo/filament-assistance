<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;
use Pimeo\FilamentAssistance\Models\SupportAttachment;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportAttachmentAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_creator_can_stream_and_download_own_attachment(): void
    {
        $creator = User::factory()->create();
        $attachment = $this->makeAttachment($creator, 'clip.webm', 'video/webm', SupportAttachmentKind::RecordingVideo);

        $this->actingAs($creator)
            ->get(route('assistance.attachments.show', $attachment))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/webm')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $response = $this->actingAs($creator)
            ->get(route('assistance.attachments.download', $attachment))
            ->assertOk();

        $this->assertStringStartsWith('attachment;', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_other_user_cannot_access_attachment(): void
    {
        $attachment = $this->makeAttachment(User::factory()->create(), 'clip.webm', 'video/webm', SupportAttachmentKind::RecordingVideo);

        $this->actingAs(User::factory()->create())
            ->get(route('assistance.attachments.show', $attachment))
            ->assertForbidden();
    }

    public function test_agent_can_access_any_attachment(): void
    {
        $attachment = $this->makeAttachment(User::factory()->create(), 'clip.webm', 'video/webm', SupportAttachmentKind::RecordingVideo);

        $this->actingAs(User::factory()->agent()->create())
            ->get(route('assistance.attachments.show', $attachment))
            ->assertOk();
    }

    public function test_creator_cannot_access_attachment_of_internal_note(): void
    {
        $creator = User::factory()->create();
        $attachment = $this->makeAttachment($creator, 'notes.pdf', 'application/pdf', SupportAttachmentKind::Upload, internal: true);

        $this->actingAs($creator)
            ->get(route('assistance.attachments.show', $attachment))
            ->assertForbidden();
    }

    public function test_guest_cannot_access_attachment(): void
    {
        $attachment = $this->makeAttachment(User::factory()->create(), 'clip.webm', 'video/webm', SupportAttachmentKind::RecordingVideo);

        $this->getJson(route('assistance.attachments.show', $attachment))->assertUnauthorized();
    }

    public function test_unsafe_mime_is_never_served_inline(): void
    {
        $creator = User::factory()->create();
        $attachment = $this->makeAttachment($creator, 'x"; evil.html', 'text/html', SupportAttachmentKind::Upload);

        $response = $this->actingAs($creator)
            ->get(route('assistance.attachments.show', $attachment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment;', $disposition);
        $this->assertStringNotContainsString('"; evil', $disposition);
    }

    private function makeAttachment(User $creator, string $name, string $mime, SupportAttachmentKind $kind, bool $internal = false): SupportAttachment
    {
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $message = SupportMessage::factory()->for($ticket, 'ticket')->create([
            'user_id' => $internal ? User::factory()->agent()->create()->id : $creator->id,
            'is_internal' => $internal,
        ]);

        $path = 'support/'.$ticket->id.'/'.md5($name);
        Storage::disk('local')->put($path, 'fake-bytes');

        return SupportAttachment::factory()->for($message, 'message')->create([
            'path' => $path,
            'original_name' => $name,
            'mime' => $mime,
            'kind' => $kind,
            'size_bytes' => 10,
        ]);
    }
}

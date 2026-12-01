<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Models\SupportAttachment;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportTicketCreator;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportTicketCreatorTest extends TestCase
{
    public function test_create_stores_context_and_auto_assigns_sole_agent(): void
    {
        Mail::fake();
        Storage::fake('local');

        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();

        $ticket = app(SupportTicketCreator::class)->create($creator, [
            'title' => 'Bug calendrier',
            'description' => 'Ça plante',
            'page_url' => 'https://example.test/admin/bookings',
            'user_agent' => 'TestAgent/1.0',
            'app_version' => '1.2.3',
            'attachment' => UploadedFile::fake()->create('note.pdf', 100, 'application/pdf'),
            'attachment_kind' => SupportAttachmentKind::Upload,
        ]);

        $this->assertSame('Bug calendrier', $ticket->title);
        $this->assertSame(SupportTicketStatus::Open, $ticket->status);
        $this->assertSame('https://example.test/admin/bookings', $ticket->page_url);
        $this->assertSame('TestAgent/1.0', $ticket->user_agent);
        $this->assertSame('1.2.3', $ticket->app_version);
        $this->assertSame($agent->id, $ticket->assignee_id);
        $this->assertCount(1, $ticket->messages);

        $attachment = $ticket->messages->first()->attachments->first();
        $this->assertNotNull($attachment);
        $this->assertSame('application/pdf', $attachment->mime);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_create_leaves_assignee_null_when_multiple_agents(): void
    {
        Mail::fake();

        User::factory()->agent()->count(2)->create();
        $creator = User::factory()->create();

        $ticket = app(SupportTicketCreator::class)->create($creator, [
            'title' => 'Sans auto-assign',
            'description' => 'Texte',
        ]);

        $this->assertNull($ticket->assignee_id);
    }

    public function test_attachment_disk_and_directory_are_configurable(): void
    {
        Mail::fake();
        Storage::fake('private-support');
        config([
            'filament-assistance.attachments.disk' => 'private-support',
            'filament-assistance.attachments.directory' => 'tickets',
        ]);

        $ticket = app(SupportTicketCreator::class)->create(User::factory()->create(), [
            'title' => 'Disque',
            'attachment' => UploadedFile::fake()->image('shot.png'),
        ]);

        $attachment = $ticket->messages->first()->attachments->first();
        $this->assertSame('private-support', $attachment->disk);
        $this->assertStringStartsWith('tickets/'.$ticket->id.'/', $attachment->path);
        Storage::disk('private-support')->assertExists($attachment->path);
    }

    public function test_rejects_files_over_the_configured_limit(): void
    {
        config(['filament-assistance.attachments.max_size_kb' => 10]);

        $this->expectException(InvalidArgumentException::class);

        app(SupportTicketCreator::class)->create(User::factory()->create(), [
            'title' => 'Trop gros',
            'attachment' => UploadedFile::fake()->create('big.pdf', 50, 'application/pdf'),
        ]);
    }

    public function test_rejects_html_uploads(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(SupportTicketCreator::class)->create(User::factory()->create(), [
            'title' => 'XSS',
            'attachment' => UploadedFile::fake()->createWithContent('evil.html', '<script>alert(1)</script>'),
        ]);
    }

    public function test_only_agents_can_write_internal_notes(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();

        $this->expectException(InvalidArgumentException::class);

        app(SupportTicketCreator::class)->addReply($ticket, $creator, 'secret', isInternal: true);
    }

    public function test_purge_command_deletes_old_attachments_only(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('support/old.bin', 'x');
        Storage::disk('local')->put('support/new.bin', 'x');

        $old = SupportAttachment::factory()->create(['path' => 'support/old.bin', 'created_at' => now()->subDays(400)]);
        $new = SupportAttachment::factory()->create(['path' => 'support/new.bin', 'created_at' => now()->subDays(10)]);

        $this->artisan('assistance:purge-attachments', ['--days' => 365])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($new);
        Storage::disk('local')->assertMissing('support/old.bin');
        Storage::disk('local')->assertExists('support/new.bin');
    }
}

<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;
use Pimeo\FilamentAssistance\Livewire\AssistanceHub;
use Pimeo\FilamentAssistance\Models\FaqCategory;
use Pimeo\FilamentAssistance\Models\FaqItem;
use Pimeo\FilamentAssistance\Models\ReleaseNote;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class AssistanceHubTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Filament::setCurrentPanel('admin');
    }

    public function test_panel_renders_fab_for_assistance_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('data-assistance-fab', false);
    }

    public function test_panel_hides_fab_for_users_outside_configured_roles(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('data-assistance-fab', false);
    }

    public function test_home_uses_plugin_branding_and_help_center(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('openHub')
            ->assertSee('Aide Acme')
            ->assertSee('https://docs.example.test');
    }

    public function test_create_text_ticket_then_reply(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('openHub')
            ->call('go', 'create')
            ->set('title', 'Bouton cassé')
            ->set('description', 'Rien ne se passe')
            ->set('pageUrl', 'https://app.test/admin/x')
            ->call('createTicket')
            ->assertHasNoErrors()
            ->assertSet('screen', 'thread');

        $ticket = SupportTicket::query()->sole();
        $this->assertSame($user->id, $ticket->created_by);
        $this->assertSame('https://app.test/admin/x', $ticket->page_url);

        $component->set('replyBody', 'Toujours là')->call('reply')->assertHasNoErrors();

        $this->assertSame(2, $ticket->messages()->count());
    }

    public function test_text_mode_requires_description_and_file_mode_requires_file(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('go', 'create')
            ->set('title', 'Sans description')
            ->call('createTicket')
            ->assertHasErrors(['description' => 'required'])
            ->set('mode', 'file')
            ->set('description', 'Voir pièce jointe')
            ->call('createTicket')
            ->assertHasErrors(['attachment' => 'required']);
    }

    public function test_file_mode_rejects_disallowed_types(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('go', 'create')
            ->set('mode', 'file')
            ->set('title', 'Fichier')
            ->set('description', 'HTML')
            ->set('attachment', UploadedFile::fake()->createWithContent('evil.html', '<script>alert(1)</script>'))
            ->call('createTicket')
            ->assertHasErrors(['attachment']);

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_message_bodies_are_escaped_in_thread(): void
    {
        $user = User::factory()->create();
        $ticket = SupportTicket::factory()->for($user, 'creator')->create();
        SupportMessage::factory()->for($ticket, 'ticket')->for($user, 'author')->create([
            'body' => '<img src=x onerror="alert(1)">',
        ]);

        Livewire::actingAs($user)
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->set('open', true)
            ->call('openTicket', $ticket->id)
            ->assertDontSeeHtml('<img src=x onerror="alert(1)">')
            ->assertSee('<img src=x onerror="alert(1)">');
    }

    public function test_cannot_open_someone_elses_ticket(): void
    {
        $ticket = SupportTicket::factory()->create();

        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('openTicket', $ticket->id)
            ->assertForbidden();
    }

    public function test_internal_notes_are_hidden_from_creator(): void
    {
        $user = User::factory()->create();
        $ticket = SupportTicket::factory()->for($user, 'creator')->create();
        SupportMessage::factory()->for($ticket, 'ticket')->internal()->create(['body' => 'Secret agent note']);
        SupportMessage::factory()->for($ticket, 'ticket')->create(['body' => 'Public answer']);

        Livewire::actingAs($user)
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->set('open', true)
            ->call('openTicket', $ticket->id)
            ->assertSee('Public answer')
            ->assertDontSee('Secret agent note');

        Livewire::actingAs(User::factory()->agent()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->set('open', true)
            ->call('openTicket', $ticket->id)
            ->assertSee('Secret agent note');
    }

    public function test_opening_a_ticket_marks_replies_read(): void
    {
        $user = User::factory()->create();
        $ticket = SupportTicket::factory()->for($user, 'creator')->create();

        Livewire::actingAs($user)
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('openTicket', $ticket->id);

        $this->assertNotNull($ticket->fresh()->creator_last_read_at);
    }

    public function test_faq_navigation_search_and_sanitized_body(): void
    {
        $root = FaqCategory::factory()->create(['name' => 'Réservations']);
        $child = FaqCategory::factory()->create(['name' => 'Annulations', 'parent_id' => $root->id]);
        $item = FaqItem::factory()->for($child, 'category')->create([
            'question' => 'Comment annuler ?',
            'body' => '<p>Cliquez sur annuler</p><script>alert(1)</script>',
        ]);
        FaqItem::factory()->for($child, 'category')->unpublished()->create(['question' => 'Brouillon caché']);

        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->set('open', true)
            ->call('go', 'faq')
            ->assertSee('Réservations')
            ->call('openFaqCategory', $root->id)
            ->assertSee('Annulations')
            ->set('faqSearch', 'annuler')
            ->assertSee('Comment annuler ?')
            ->assertDontSee('Brouillon caché')
            ->call('openFaqItem', $item->id)
            ->assertSeeHtml('<p>Cliquez sur annuler</p>')
            ->assertDontSeeHtml('<script>alert(1)</script>');
    }

    public function test_news_lists_only_published_notes(): void
    {
        ReleaseNote::factory()->create(['title' => 'Version 2']);
        ReleaseNote::factory()->create(['title' => 'Brouillon', 'is_published' => false]);
        ReleaseNote::factory()->create(['title' => 'Futur', 'published_at' => now()->addWeek()]);

        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->set('open', true)
            ->call('go', 'news')
            ->assertSee('Version 2')
            ->assertDontSee('Brouillon')
            ->assertDontSee('Futur');
    }

    public function test_unknown_screen_falls_back_to_home(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('go', 'admin-secret')
            ->assertSet('screen', 'home');
    }

    public function test_recording_upload_then_create_ticket(): void
    {
        Storage::fake('local');
        Storage::fake(FileUploadConfiguration::disk());

        $user = User::factory()->create();

        $signedPath = $this->actingAs($user)
            ->postJson(route('assistance.recordings.store'), [
                'file' => UploadedFile::fake()->create('recording.webm', 200, 'audio/webm'),
            ])
            ->assertOk()
            ->assertJsonStructure(['path'])
            ->json('path');

        $this->assertNotFalse(TemporaryUploadedFile::extractPathFromSignedPath($signedPath));

        Livewire::actingAs($user)
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->set('open', true)
            ->set('minimized', true)
            ->set('screen', 'create')
            ->set('mode', 'audio')
            ->call('finishRecordingUpload', $signedPath)
            ->assertSet('minimized', false)
            ->assertSet('recordingSignedPath', $signedPath)
            ->assertSet('attachment', fn ($value) => $value instanceof TemporaryUploadedFile)
            ->set('attachment', null)
            ->set('title', 'Bug son')
            ->call('createTicket', $signedPath)
            ->assertHasNoErrors()
            ->assertSet('screen', 'thread');

        $attachment = SupportTicket::query()->sole()->messages()->sole()->attachments()->sole();
        $this->assertSame(SupportAttachmentKind::RecordingAudio, $attachment->kind);
        $this->assertNotNull($attachment->recorded_at);
    }

    public function test_recording_upload_is_refused_to_guests_and_non_users(): void
    {
        $file = UploadedFile::fake()->create('recording.webm', 10, 'audio/webm');

        $this->postJson(route('assistance.recordings.store'), ['file' => $file])->assertUnauthorized();

        $this->actingAs(User::factory()->client()->create())
            ->postJson(route('assistance.recordings.store'), ['file' => $file])
            ->assertForbidden();
    }

    public function test_finish_recording_rejects_forged_path(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(AssistanceHub::class, ['panelId' => 'admin'])
            ->call('finishRecordingUpload', 'forged-path.webm')
            ->assertHasErrors(['attachment']);
    }
}

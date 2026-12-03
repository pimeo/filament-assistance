<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\Models\SupportAttachment;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportTicketCreator;
use Pimeo\FilamentAssistance\Support\SupportTicketTags;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportThreadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Filament::setCurrentPanel('admin');
    }

    // ------------------------------------------------------------------ tags

    public function test_default_tags_have_french_labels(): void
    {
        $this->assertSame([
            'evolution' => 'Évolution',
            'improvement' => 'Amélioration',
            'bug' => 'Anomalie',
            'discussion' => 'Discussion',
            'review' => 'Relecture',
        ], SupportTicketTags::options());
        $this->assertSame(['bug', 'review'], SupportTicketTags::normalize(['review', 'unknown', 'bug', 'bug']));
    }

    public function test_creator_and_agent_can_tag_a_ticket(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('editTags', data: ['tags' => ['bug']])
            ->assertHasNoActionErrors();
        $this->assertSame(['bug'], $ticket->fresh()->tags);

        $this->actingAs(User::factory()->agent()->create());
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('editTags', data: ['tags' => ['evolution', 'bug']])
            ->assertHasNoActionErrors();
        $this->assertSame(['evolution', 'bug'], $ticket->fresh()->tags);
    }

    public function test_list_shows_filters_and_bulk_adds_tags(): void
    {
        $agent = User::factory()->agent()->create();
        $bug = SupportTicket::factory()->create(['tags' => ['bug']]);
        $review = SupportTicket::factory()->create(['tags' => ['review']]);
        $untagged = SupportTicket::factory()->create();

        $this->actingAs($agent);
        Livewire::test(ListSupportTickets::class)
            ->assertSee('Anomalie')
            ->filterTable('tags', ['bug'])
            ->assertCanSeeTableRecords([$bug])
            ->assertCanNotSeeTableRecords([$review, $untagged]);

        Livewire::test(ListSupportTickets::class)
            ->callTableBulkAction('addTags', [$bug, $untagged], data: ['tags' => ['discussion']])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(['bug', 'discussion'], $bug->fresh()->tags);
        $this->assertSame(['discussion'], $untagged->fresh()->tags);
        $this->assertSame(['review'], $review->fresh()->tags);
    }

    // ------------------------------------------------------- rich text & quote

    public function test_rich_reply_is_sanitized_when_rendered(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->set('replyData.body', '<p><strong>Gras</strong></p><script>alert(1)</script>')
            ->call('submitReply');

        $message = SupportMessage::query()->sole();
        $this->assertTrue($message->is_html);

        $this->get(SupportTicketResource::getUrl('view', ['record' => $ticket]))
            ->assertOk()
            ->assertSee('<strong>Gras</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_quote_and_reply_to_a_message(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create(['name' => 'Agent Smith']);
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $question = SupportMessage::factory()->for($ticket, 'ticket')->for($agent, 'author')->create(['body' => 'Quelle version ?']);

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->call('quote', $question->id)
            ->assertSet('replyToId', $question->id)
            ->assertSee('En réponse à Agent Smith')
            ->set('replyData.body', '<p>La 2.1</p>')
            ->call('submitReply')
            ->assertSet('replyToId', null);

        $reply = SupportMessage::query()->where('body', '<p>La 2.1</p>')->sole();
        $this->assertSame($question->id, $reply->reply_to_id);

        $this->get(SupportTicketResource::getUrl('view', ['record' => $ticket]))
            ->assertSee('#support-message-'.$question->id, false);
    }

    public function test_staff_cannot_quote_an_internal_note(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $note = SupportMessage::factory()->for($ticket, 'ticket')->for(User::factory()->agent()->create(), 'author')->internal()->create();

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->call('quote', $note->id)
            ->assertSet('replyToId', null);
    }

    public function test_public_reply_never_quotes_an_internal_note(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->create();
        $note = SupportMessage::factory()->for($ticket, 'ticket')->for($agent, 'author')->internal()->create();

        $this->expectException(InvalidArgumentException::class);
        app(SupportTicketCreator::class)->addReply($ticket, $agent, 'Public', replyTo: $note);
    }

    // ---------------------------------------------------------- edit & delete

    public function test_author_edits_own_message(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $message = SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create(['body' => "Ligne 1\nLigne 2"]);

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->mountAction(TestAction::make('editMessage')->arguments(['message' => $message->id]))
            ->assertSchemaStateSet(['body' => '<p>Ligne 1<br>Ligne 2</p>'])
            ->setActionData(['body' => '<p>Corrigé</p>'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $message->refresh();
        $this->assertSame('<p>Corrigé</p>', $message->body);
        $this->assertTrue($message->is_html);
        $this->assertNotNull($message->edited_at);
    }

    public function test_author_deletes_own_message_and_its_files(): void
    {
        Storage::fake('local');
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $message = SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create();
        $attachment = SupportAttachment::factory()->for($message, 'message')->create();
        Storage::disk('local')->put($attachment->path, 'pdf');

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction(TestAction::make('deleteMessage')->arguments(['message' => $message->id]));

        $this->assertModelMissing($message);
        $this->assertModelMissing($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_messages_of_others_cannot_be_edited_or_deleted(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $agentMessage = SupportMessage::factory()->for($ticket, 'ticket')->for($agent, 'author')->create();
        $creatorMessage = SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create();

        $this->actingAs($creator);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->assertActionHidden(TestAction::make('editMessage')->arguments(['message' => $agentMessage->id]))
            ->assertActionHidden(TestAction::make('deleteMessage')->arguments(['message' => $agentMessage->id]))
            ->assertActionVisible(TestAction::make('editMessage')->arguments(['message' => $creatorMessage->id]));

        // Agents cannot rewrite the client's words either.
        $this->actingAs($agent);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->assertActionHidden(TestAction::make('editMessage')->arguments(['message' => $creatorMessage->id]))
            ->assertActionHidden(TestAction::make('deleteMessage')->arguments(['message' => $creatorMessage->id]));

        $this->assertModelExists($agentMessage);
    }
}

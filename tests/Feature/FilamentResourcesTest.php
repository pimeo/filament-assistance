<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Resources\FaqItems\FaqItemResource;
use Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\ReleaseNoteResource;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\Mail\SupportTicketStatusChangedMail;
use Pimeo\FilamentAssistance\Models\FaqCategory;
use Pimeo\FilamentAssistance\Models\FaqItem;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\UnreadSupportReplies;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class FilamentResourcesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Filament::setCurrentPanel('admin');
    }

    public function test_plugin_registers_resources_in_navigation_group(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertContains(SupportTicketResource::class, $panel->getResources());
        $this->assertContains(FaqItemResource::class, $panel->getResources());
        $this->assertSame('Assistance', SupportTicketResource::getNavigationGroup());
    }

    public function test_staff_lists_only_own_tickets_agent_lists_all(): void
    {
        $staff = User::factory()->create();
        $mine = SupportTicket::factory()->for($staff, 'creator')->create();
        $theirs = SupportTicket::factory()->create();

        $this->actingAs($staff);
        Livewire::test(ListSupportTickets::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);

        $this->actingAs(User::factory()->agent()->create());
        Livewire::test(ListSupportTickets::class)
            ->assertCanSeeTableRecords([$mine, $theirs]);
    }

    public function test_staff_cannot_open_someone_elses_ticket_page(): void
    {
        $ticket = SupportTicket::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(SupportTicketResource::getUrl('view', ['record' => $ticket]))
            ->assertNotFound();
    }

    public function test_view_page_renders_escaped_conversation(): void
    {
        $staff = User::factory()->create();
        $ticket = SupportTicket::factory()->for($staff, 'creator')->create(['title' => 'Mon ticket']);
        SupportMessage::factory()->for($ticket, 'ticket')->for($staff, 'author')->create(['body' => '<script>alert(1)</script>']);

        $this->actingAs($staff)
            ->get(SupportTicketResource::getUrl('view', ['record' => $ticket]))
            ->assertOk()
            ->assertSee('Mon ticket')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_agent_changes_status_and_creator_is_notified(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();

        $this->actingAs($agent);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('changeStatus', data: ['status' => SupportTicketStatus::Closed->value])
            ->assertHasNoActionErrors();

        $this->assertSame(SupportTicketStatus::Closed, $ticket->fresh()->status);
        Mail::assertSent(SupportTicketStatusChangedMail::class, fn ($mail): bool => $mail->hasTo($creator->email));
    }

    public function test_staff_does_not_get_agent_actions(): void
    {
        $staff = User::factory()->create();
        $ticket = SupportTicket::factory()->for($staff, 'creator')->create();

        $this->actingAs($staff);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->assertActionHidden('changeStatus')
            ->assertActionHidden('assign')
            ->assertActionHidden('createFaqFromTicket');
    }

    public function test_agent_assigns_ticket_and_writes_internal_note(): void
    {
        $agent = User::factory()->agent()->create();
        $other = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->create();

        $this->actingAs($agent);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('assign', data: ['assignee_id' => $other->id])
            ->set('replyData.body', '<p>Note interne</p>')
            ->set('replyData.internal', true)
            ->call('submitReply');

        $this->assertSame($other->id, $ticket->fresh()->assignee_id);
        $this->assertTrue(SupportMessage::query()->where('body', '<p>Note interne</p>')->sole()->is_internal);
    }

    public function test_staff_reply_cannot_be_internal(): void
    {
        $staff = User::factory()->create();
        $ticket = SupportTicket::factory()->for($staff, 'creator')->create();

        $this->actingAs($staff);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->set('replyData.body', '<p>Tentative</p>')
            ->set('replyData.internal', true)
            ->call('submitReply');

        $this->assertFalse(SupportMessage::query()->where('body', '<p>Tentative</p>')->sole()->is_internal);
    }

    public function test_create_faq_from_ticket(): void
    {
        $agent = User::factory()->agent()->create();
        $category = FaqCategory::factory()->create();
        $ticket = SupportTicket::factory()->create(['title' => 'Comment exporter ?']);

        $this->actingAs($agent);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('createFaqFromTicket', data: [
                'staff_faq_category_id' => $category->id,
                'question' => 'Comment exporter ?',
                'body' => '<p>Menu Export</p>',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame('Comment exporter ?', FaqItem::query()->sole()->question);
    }

    public function test_content_resources_are_reserved_to_managers(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(FaqItemResource::getUrl('index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())
            ->get(ReleaseNoteResource::getUrl('index'))
            ->assertOk();
    }

    public function test_unread_replies_tracking(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();
        $service = app(UnreadSupportReplies::class);

        SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create();
        $this->assertCount(0, $service->forUser($creator));

        SupportMessage::factory()->for($ticket, 'ticket')->for($agent, 'author')->internal()->create();
        $this->assertCount(0, $service->forUser($creator));

        SupportMessage::factory()->for($ticket, 'ticket')->for($agent, 'author')->create(['created_at' => now()->addSecond()]);
        $this->assertCount(1, $service->forUser($creator));

        $this->travel(5)->seconds();
        $service->markCreatorRead($ticket, $creator);
        $this->assertCount(0, $service->forUser($creator));
    }

    public function test_unread_replies_blade_component(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create(['title' => 'Réponse attendue']);
        SupportMessage::factory()->for($ticket, 'ticket')->for(User::factory()->agent()->create(), 'author')->create();

        $this->actingAs($creator);

        $html = $this->blade('<x-filament-assistance::unread-replies />');
        $html->assertSee('Réponse attendue');
        $html->assertSee(SupportTicketResource::getUrl('view', ['record' => $ticket], panel: 'admin'), false);
    }
}

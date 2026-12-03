<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use Pimeo\FilamentAssistance\Mail\SupportTicketStatusChangedMail;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Models\SupportTicketRead;
use Pimeo\FilamentAssistance\Services\UnreadSupportReplies;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportTicketListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Filament::setCurrentPanel('admin');
    }

    public function test_awaiting_customer_status_has_french_label(): void
    {
        $this->assertSame('awaiting_customer', SupportTicketStatus::AwaitingCustomer->value);
        $this->assertSame('En attente client', SupportTicketStatus::AwaitingCustomer->getLabel());
        $this->assertArrayHasKey('awaiting_customer', SupportTicketStatus::options());
    }

    public function test_agent_changes_status_of_selected_tickets_in_bulk(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        [$first, $second] = SupportTicket::factory()->for($creator, 'creator')->count(2)->create()->all();
        $untouched = SupportTicket::factory()->create();

        $this->actingAs($agent);
        Livewire::test(ListSupportTickets::class)
            ->callTableBulkAction('changeStatus', [$first, $second], data: [
                'status' => SupportTicketStatus::AwaitingCustomer->value,
            ])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(SupportTicketStatus::AwaitingCustomer, $first->fresh()->status);
        $this->assertSame(SupportTicketStatus::AwaitingCustomer, $second->fresh()->status);
        $this->assertSame(SupportTicketStatus::Open, $untouched->fresh()->status);
        Mail::assertSent(SupportTicketStatusChangedMail::class, 2);
    }

    public function test_bulk_status_change_is_reserved_to_agents(): void
    {
        $staff = User::factory()->create();
        SupportTicket::factory()->for($staff, 'creator')->create();

        $this->actingAs($staff);
        Livewire::test(ListSupportTickets::class)
            ->assertTableBulkActionHidden('changeStatus');
    }

    public function test_creator_reply_is_unread_for_the_assigned_agent_only(): void
    {
        $creator = User::factory()->create();
        $assignee = User::factory()->agent()->create();
        $otherAgent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create(['assignee_id' => $assignee->id]);
        $service = app(UnreadSupportReplies::class);

        SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create();

        $this->assertSame([$ticket->id], $service->forUser($assignee)->modelKeys());
        $this->assertCount(0, $service->forUser($otherAgent));
        $this->assertCount(0, $service->forUser($creator), 'Own messages are never unread.');

        $this->travel(5)->seconds();
        $service->markRead($ticket, $assignee);
        $this->assertSame(0, $service->countForUser($assignee));

        $this->travel(5)->seconds();
        SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create();
        $this->assertSame(1, $service->countForUser($assignee));
    }

    public function test_internal_notes_never_make_a_ticket_unread(): void
    {
        $creator = User::factory()->create();
        $assignee = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create(['assignee_id' => $assignee->id]);

        SupportMessage::factory()->for($ticket, 'ticket')->for(User::factory()->agent()->create(), 'author')->internal()->create();

        $service = app(UnreadSupportReplies::class);
        $this->assertSame(0, $service->countForUser($creator));
        $this->assertSame(0, $service->countForUser($assignee));
    }

    public function test_unread_tab_lists_only_tickets_with_unread_replies(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $unread = SupportTicket::factory()->for($creator, 'creator')->create(['assignee_id' => $agent->id]);
        $read = SupportTicket::factory()->for($creator, 'creator')->create(['assignee_id' => $agent->id]);

        SupportMessage::factory()->for($unread, 'ticket')->for($agent, 'author')->create();
        SupportMessage::factory()->for($read, 'ticket')->for($agent, 'author')->create();
        $this->travel(5)->seconds();
        app(UnreadSupportReplies::class)->markRead($read, $creator);

        $this->actingAs($creator);
        Livewire::test(ListSupportTickets::class)
            ->assertCanSeeTableRecords([$unread, $read])
            ->set('activeTab', 'unread')
            ->assertCanSeeTableRecords([$unread])
            ->assertCanNotSeeTableRecords([$read])
            ->assertSee('Non lus')
            ->assertSee('Nouvelle réponse non lue');
    }

    public function test_opening_the_ticket_marks_it_read(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create(['assignee_id' => $agent->id]);
        SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create();
        $this->travel(5)->seconds();

        $service = app(UnreadSupportReplies::class);
        $this->assertSame(1, $service->countForUser($agent));

        $this->actingAs($agent);
        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()]);

        $this->assertSame(0, $service->countForUser($agent));
        $this->assertTrue(SupportTicketRead::query()->where('user_id', $agent->id)->exists());
    }

    public function test_reads_migration_imports_legacy_creator_read_markers(): void
    {
        $creator = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create(['creator_last_read_at' => now()->subHour()]);
        SupportTicket::factory()->create();

        Schema::drop('support_ticket_reads');
        (include __DIR__.'/../../database/migrations/create_support_ticket_reads_table.php.stub')->up();

        $read = DB::table('support_ticket_reads')->sole();
        $this->assertSame($ticket->id, (int) $read->support_ticket_id);
        $this->assertSame($creator->id, (int) $read->user_id);
    }
}

<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Number;
use Livewire\Livewire;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Widgets\SupportTicketStatsWidget;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Widgets\SupportTicketTagsChartWidget;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportTicketStatistics;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportTicketStatisticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Filament::setCurrentPanel('admin');
    }

    /**
     * @return array<string, SupportTicket>
     */
    private function ticketPerStatus(User $creator): array
    {
        $tickets = [];

        foreach (SupportTicketStatus::cases() as $status) {
            $tickets[$status->value] = SupportTicket::factory()->for($creator, 'creator')->create(['status' => $status]);
        }

        return $tickets;
    }

    public function test_all_tab_hides_closed_tickets_and_status_tabs_filter_by_status(): void
    {
        $creator = User::factory()->create();
        $tickets = $this->ticketPerStatus($creator);
        $active = array_values(array_diff_key($tickets, ['closed' => true]));

        $this->actingAs(User::factory()->agent()->create());
        $page = Livewire::test(ListSupportTickets::class)
            ->assertCanSeeTableRecords($active)
            ->assertCanNotSeeTableRecords([$tickets['closed']])
            ->assertSee(['Tous', 'Ouvert', 'En attente', 'En attente client', 'Fermé']);

        foreach (SupportTicketStatus::cases() as $status) {
            $page->set('activeTab', $status->value)
                ->assertCanSeeTableRecords([$tickets[$status->value]])
                ->assertCanNotSeeTableRecords(array_values(array_diff_key($tickets, [$status->value => true])));
        }
    }

    public function test_tab_badges_count_visible_tickets(): void
    {
        $creator = User::factory()->create();
        SupportTicket::factory()->for($creator, 'creator')->count(3)->create(['status' => SupportTicketStatus::Open]);
        SupportTicket::factory()->for($creator, 'creator')->count(2)->create(['status' => SupportTicketStatus::Pending]);
        SupportTicket::factory()->for($creator, 'creator')->create(['status' => SupportTicketStatus::Closed]);
        SupportTicket::factory()->count(4)->create(['status' => SupportTicketStatus::Open]); // someone else's

        $this->actingAs($creator);
        $tabs = Livewire::test(ListSupportTickets::class)->instance()->getTabs();

        $this->assertEquals(5, $tabs['all']->getBadge());
        $this->assertEquals(3, $tabs['open']->getBadge());
        $this->assertEquals(2, $tabs['pending']->getBadge());
        $this->assertEquals(0, $tabs['awaiting_customer']->getBadge());
        $this->assertEquals(1, $tabs['closed']->getBadge());
        $this->assertSame('warning', $tabs['pending']->getBadgeColor());
    }

    public function test_status_counts_and_closed_rate(): void
    {
        $creator = User::factory()->create();
        SupportTicket::factory()->for($creator, 'creator')->count(2)->create(['status' => SupportTicketStatus::Open]);
        SupportTicket::factory()->for($creator, 'creator')->create(['status' => SupportTicketStatus::AwaitingCustomer]);
        SupportTicket::factory()->for($creator, 'creator')->create(['status' => SupportTicketStatus::Closed]);

        $stats = SupportTicketStatistics::for(SupportTicket::query());

        $this->assertSame(['open' => 2, 'pending' => 0, 'awaiting_customer' => 1, 'closed' => 1], $stats->statusCounts());
        $this->assertSame(4, $stats->total());
        $this->assertSame(3, $stats->activeCount());
        $this->assertSame(25.0, $stats->closedRate());
        $this->assertNull(SupportTicketStatistics::for(SupportTicket::query()->whereRaw('1 = 0'))->closedRate());
    }

    public function test_unassigned_unanswered_inactive_and_tagged_counts(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();

        $answered = SupportTicket::factory()->for($creator, 'creator')->create(['assignee_id' => $agent->id, 'tags' => ['bug']]);
        SupportMessage::factory()->for($answered, 'ticket')->for($agent, 'author')->create();

        $onlyInternal = SupportTicket::factory()->for($creator, 'creator')->create(['tags' => ['evolution']]);
        SupportMessage::factory()->for($onlyInternal, 'ticket')->for($agent, 'author')->internal()->create();

        SupportTicket::factory()->for($creator, 'creator')->create(['status' => SupportTicketStatus::Closed, 'tags' => ['bug']]);

        $this->travel(10)->days();
        $recentlyDiscussed = SupportTicket::factory()->for($creator, 'creator')->create(['updated_at' => now()->subDays(9)]);
        SupportMessage::factory()->for($recentlyDiscussed, 'ticket')->for($creator, 'author')->create();

        $stats = SupportTicketStatistics::for(SupportTicket::query());

        $this->assertSame(2, $stats->unassignedActiveCount());
        $this->assertSame(2, $stats->unansweredActiveCount(), 'Internal notes and own messages are not answers.');
        $this->assertSame(2, $stats->inactiveActiveCount(7), 'A recent message keeps a ticket active.');
        $this->assertSame(1, $stats->activeCountWithTag('bug'));
    }

    public function test_created_per_day_and_previous_window(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        SupportTicket::factory()->create(['created_at' => now()]);
        SupportTicket::factory()->create(['created_at' => now()->subDays(2)]);
        SupportTicket::factory()->count(2)->create(['created_at' => now()->subDays(6)]);
        SupportTicket::factory()->create(['created_at' => now()->subDays(8)]);
        SupportTicket::factory()->create(['created_at' => now()->subDays(20)]);

        $stats = SupportTicketStatistics::for(SupportTicket::query());

        $this->assertSame([2, 0, 0, 0, 1, 0, 1], $stats->createdPerDay(7));
        $this->assertSame(4, $stats->createdInLastDays(7));
        $this->assertSame(1, $stats->createdInPreviousDays(7));
    }

    public function test_average_first_response_ignores_creator_and_internal_messages(): void
    {
        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();

        $fast = SupportTicket::factory()->for($creator, 'creator')->create(['created_at' => now()->subHours(5)]);
        SupportMessage::factory()->for($fast, 'ticket')->for($creator, 'author')->create(['created_at' => now()->subHours(5)->addMinutes(10)]);
        SupportMessage::factory()->for($fast, 'ticket')->for($agent, 'author')->internal()->create(['created_at' => now()->subHours(4)->subMinutes(30)]);
        SupportMessage::factory()->for($fast, 'ticket')->for($agent, 'author')->create(['created_at' => now()->subHours(4)]);
        SupportMessage::factory()->for($fast, 'ticket')->for($agent, 'author')->create(['created_at' => now()->subHours(1)]);

        $slow = SupportTicket::factory()->for($creator, 'creator')->create(['created_at' => now()->subHours(10)]);
        SupportMessage::factory()->for($slow, 'ticket')->for($agent, 'author')->create(['created_at' => now()->subHours(7)]);

        SupportTicket::factory()->for($creator, 'creator')->create(); // unanswered: ignored

        $old = SupportTicket::factory()->for($creator, 'creator')->create(['created_at' => now()->subDays(40)]);
        SupportMessage::factory()->for($old, 'ticket')->for($agent, 'author')->create(['created_at' => now()->subDays(35)]);

        $result = SupportTicketStatistics::for(SupportTicket::query())->averageFirstResponse(30);

        $this->assertSame(2, $result['count']);
        $this->assertSame(2 * 3600, $result['seconds']); // (1 h + 3 h) / 2
    }

    public function test_widget_renders_on_the_ticket_list(): void
    {
        $creator = User::factory()->create();
        $this->ticketPerStatus($creator);
        SupportTicket::factory()->for($creator, 'creator')->create(['tags' => ['bug']]);

        $this->actingAs(User::factory()->agent()->create());

        Livewire::test(ListSupportTickets::class)->assertSeeLivewire(SupportTicketStatsWidget::class);

        Livewire::test(SupportTicketStatsWidget::class)
            ->assertSee('Tickets à fermer')
            ->assertSee('Taux de clôture')
            ->assertSee(Number::percentage(20, maxPrecision: 1, locale: 'fr'))
            ->assertSee('dont 4 non assigné(s)')
            ->assertSee('Sans réponse')
            ->assertSee('Anomalies non fermées');
    }

    public function test_widget_hides_agent_only_figures_from_staff(): void
    {
        $staff = User::factory()->create();
        SupportTicket::factory()->for($staff, 'creator')->create();

        $this->actingAs($staff);

        Livewire::test(SupportTicketStatsWidget::class)
            ->assertSee('Ouverts, en attente ou en attente client')
            ->assertDontSee('non assigné');
    }

    public function test_closed_at_follows_the_status(): void
    {
        $ticket = SupportTicket::factory()->create();
        $this->assertNull($ticket->closed_at);

        $this->travelTo(now()->setTime(10, 0));
        $ticket->update(['status' => SupportTicketStatus::Closed]);
        $this->assertTrue($ticket->fresh()->closed_at->equalTo(now()));

        $this->travel(1)->hour();
        $ticket->update(['title' => 'Renamed']);
        $this->assertTrue($ticket->fresh()->closed_at->equalTo(now()->subHour()), 'Other edits keep the closing date.');

        $ticket->update(['status' => SupportTicketStatus::Open]);
        $this->assertNull($ticket->fresh()->closed_at, 'Reopening clears it.');

        $this->assertNotNull(SupportTicket::factory()->create(['status' => SupportTicketStatus::Closed])->closed_at);
    }

    public function test_closed_at_migration_backfills_closed_tickets(): void
    {
        $closed = SupportTicket::factory()->create(['status' => SupportTicketStatus::Closed]);
        $open = SupportTicket::factory()->create();

        $migration = include __DIR__.'/../../database/migrations/add_closed_at_to_support_tickets_table.php.stub';
        $migration->down();
        $migration->up();

        $this->assertTrue($closed->fresh()->closed_at->equalTo($closed->fresh()->updated_at));
        $this->assertNull($open->fresh()->closed_at);
    }

    public function test_average_resolution_and_closed_per_day(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        SupportTicket::factory()->create(['status' => SupportTicketStatus::Closed, 'created_at' => now()->subDays(3), 'closed_at' => now()->subDays(2)]);
        SupportTicket::factory()->create(['status' => SupportTicketStatus::Closed, 'created_at' => now()->subDays(4), 'closed_at' => now()]);
        SupportTicket::factory()->create(['status' => SupportTicketStatus::Closed, 'created_at' => now()->subDays(60), 'closed_at' => now()->subDays(40)]);
        SupportTicket::factory()->create(); // open: ignored

        $stats = SupportTicketStatistics::for(SupportTicket::query());

        $this->assertSame(['seconds' => (int) (2.5 * 86400), 'count' => 2], $stats->averageResolution(30));
        $this->assertSame([0, 0, 0, 0, 1, 0, 1], $stats->closedPerDay(7));
    }

    public function test_tag_shares(): void
    {
        SupportTicket::factory()->create(['tags' => ['bug', 'review']]);
        SupportTicket::factory()->create(['tags' => ['bug']]);
        SupportTicket::factory()->create(['tags' => ['unknown']]);
        SupportTicket::factory()->create(['status' => SupportTicketStatus::Closed, 'tags' => ['evolution']]);

        $stats = SupportTicketStatistics::for(SupportTicket::query());
        $all = $stats->tagShares();

        $this->assertSame(4, $all['total']);
        $this->assertSame(['count' => 2, 'percent' => 50.0], $all['tags']['bug']);
        $this->assertSame(['count' => 1, 'percent' => 25.0], $all['tags']['review']);
        $this->assertSame(['count' => 0, 'percent' => 0.0], $all['tags']['discussion']);
        $this->assertSame(['count' => 1, 'percent' => 25.0], $all['untagged'], 'Unknown tags count as untagged.');

        $active = $stats->tagShares('active');
        $this->assertSame(3, $active['total']);
        $this->assertSame(0, $active['tags']['evolution']['count']);
        $this->assertSame(['count' => 1, 'percent' => 100.0], $stats->tagShares('closed')['tags']['evolution']);
    }

    public function test_tags_chart_widget_renders_and_filters(): void
    {
        $creator = User::factory()->create();
        SupportTicket::factory()->for($creator, 'creator')->create(['tags' => ['bug']]);
        SupportTicket::factory()->for($creator, 'creator')->create(['status' => SupportTicketStatus::Closed]);

        $this->actingAs(User::factory()->agent()->create());

        Livewire::test(ListSupportTickets::class)->assertSeeLivewire(SupportTicketTagsChartWidget::class);

        $widget = Livewire::test(SupportTicketTagsChartWidget::class)
            ->assertSee('Répartition par tag')
            ->assertSee('Part des 2 tickets');

        $widget->set('filter', 'active')->assertSee('Part de 1 ticket');
    }
}

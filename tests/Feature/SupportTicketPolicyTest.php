<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportTicketPolicyTest extends TestCase
{
    public function test_creator_sees_own_ticket_but_not_others(): void
    {
        $creator = User::factory()->create();
        $other = User::factory()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create();

        $this->assertTrue(Gate::forUser($creator)->allows('view', $ticket));
        $this->assertTrue(Gate::forUser($creator)->allows('reply', $ticket));
        $this->assertFalse(Gate::forUser($other)->allows('view', $ticket));
        $this->assertFalse(Gate::forUser($creator)->allows('updateStatus', $ticket));
        $this->assertFalse(Gate::forUser($creator)->allows('writeInternalNote', $ticket));
    }

    public function test_agent_can_do_everything_but_edit_or_delete(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->create();

        foreach (['view', 'reply', 'updateStatus', 'assign', 'writeInternalNote'] as $ability) {
            $this->assertTrue(Gate::forUser($agent)->allows($ability, $ticket), $ability);
        }

        $this->assertFalse(Gate::forUser($agent)->allows('update', $ticket));
        $this->assertFalse(Gate::forUser($agent)->allows('delete', $ticket));
    }

    public function test_users_outside_configured_roles_cannot_use_assistance(): void
    {
        $client = User::factory()->client()->create();

        $this->assertFalse(Gate::forUser($client)->allows('create', SupportTicket::class));
        $this->assertFalse(Gate::forUser($client)->allows('viewAny', SupportTicket::class));
    }

    public function test_roles_are_configurable(): void
    {
        config(['filament-assistance.roles.agents' => ['owner']]);

        $owner = User::factory()->owner()->create();
        $developer = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('updateStatus', $ticket));
        $this->assertFalse(Gate::forUser($developer)->allows('updateStatus', $ticket));
    }

    public function test_visible_to_scope(): void
    {
        $creator = User::factory()->create();
        SupportTicket::factory()->for($creator, 'creator')->count(2)->create();
        SupportTicket::factory()->count(3)->create();

        $this->assertSame(2, SupportTicket::query()->visibleTo($creator)->count());
        $this->assertSame(5, SupportTicket::query()->visibleTo(User::factory()->agent()->create())->count());
        $this->assertSame(0, SupportTicket::query()->visibleTo(null)->count());
    }
}

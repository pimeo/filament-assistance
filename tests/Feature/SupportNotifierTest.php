<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Mail\SupportTicketCreatedMail;
use Pimeo\FilamentAssistance\Mail\SupportTicketMessageMail;
use Pimeo\FilamentAssistance\Mail\SupportTicketStatusChangedMail;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportNotifier;
use Pimeo\FilamentAssistance\Services\SupportTicketCreator;
use Pimeo\FilamentAssistance\Tests\Fixtures\User;
use Pimeo\FilamentAssistance\Tests\TestCase;

class SupportNotifierTest extends TestCase
{
    public function test_new_ticket_mails_all_agents_except_creator(): void
    {
        Mail::fake();

        User::factory()->agent()->create(['email' => 'a@example.test']);
        User::factory()->agent()->create(['email' => 'b@example.test']);
        $creator = User::factory()->agent()->create(['email' => 'creator@example.test']);
        User::factory()->create(['email' => 'staff@example.test']);

        app(SupportTicketCreator::class)->create($creator, ['title' => 'Nouveau', 'description' => 'Corps']);

        Mail::assertSent(SupportTicketCreatedMail::class, 2);
        Mail::assertSent(SupportTicketCreatedMail::class, fn ($mail): bool => $mail->hasTo('a@example.test'));
        Mail::assertSent(SupportTicketCreatedMail::class, fn ($mail): bool => $mail->hasTo('b@example.test'));
        Mail::assertNotSent(SupportTicketCreatedMail::class, fn ($mail): bool => $mail->hasTo('creator@example.test'));
        Mail::assertNotSent(SupportTicketCreatedMail::class, fn ($mail): bool => $mail->hasTo('staff@example.test'));
    }

    public function test_internal_notes_do_not_mail(): void
    {
        Mail::fake();

        $creator = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($creator, 'creator')->assignedTo($agent)->create();

        app(SupportTicketCreator::class)->addReply($ticket, $agent, 'Note secrète', true);

        Mail::assertNothingSent();
    }

    public function test_public_message_and_status_notify_creator_and_assignee_once(): void
    {
        Mail::fake();

        $creator = User::factory()->create(['email' => 'staff@example.test']);
        $agent = User::factory()->agent()->create(['email' => 'dev@example.test']);
        $ticket = SupportTicket::factory()->for($creator, 'creator')->assignedTo($agent)->create();

        app(SupportTicketCreator::class)->addReply($ticket, $agent, 'Réponse visible');

        Mail::assertSent(SupportTicketMessageMail::class, 1);
        Mail::assertSent(SupportTicketMessageMail::class, fn ($mail): bool => $mail->hasTo('staff@example.test'));

        app(SupportNotifier::class)->statusChanged($ticket, SupportTicketStatus::Open, SupportTicketStatus::Pending, $agent);

        Mail::assertSent(SupportTicketStatusChangedMail::class, 1);
        Mail::assertSent(SupportTicketStatusChangedMail::class, fn ($mail): bool => $mail->hasTo('staff@example.test'));
    }

    public function test_same_creator_and_assignee_gets_one_mail(): void
    {
        Mail::fake();

        $agent = User::factory()->agent()->create();
        $ticket = SupportTicket::factory()->for($agent, 'creator')->assignedTo($agent)->create();
        $actor = User::factory()->create();
        $message = SupportMessage::factory()->for($ticket, 'ticket')->for($actor, 'author')->create();

        app(SupportNotifier::class)->messageCreated($message, $actor);

        Mail::assertSent(SupportTicketMessageMail::class, 1);
    }

    public function test_mails_can_be_disabled(): void
    {
        Mail::fake();
        config(['filament-assistance.mail.enabled' => false]);
        User::factory()->agent()->create();

        app(SupportTicketCreator::class)->create(User::factory()->create(), ['title' => 'Silence']);

        Mail::assertNothingSent();
    }

    public function test_mails_render_with_a_link_to_the_ticket(): void
    {
        $creator = User::factory()->create(['name' => 'Alice']);
        $ticket = SupportTicket::factory()->for($creator, 'creator')->create(['title' => 'Écran blanc']);
        $message = SupportMessage::factory()->for($ticket, 'ticket')->for($creator, 'author')->create(['body' => 'Bonjour <b>agent</b>']);
        $url = 'http://localhost/admin/support-tickets/'.$ticket->id;

        $created = (new SupportTicketCreatedMail($ticket))->render();
        $this->assertStringContainsString('Écran blanc', $created);
        $this->assertStringContainsString('Alice', $created);
        $this->assertStringContainsString($url, $created);

        $reply = (new SupportTicketMessageMail($ticket, $message))->render();
        $this->assertStringContainsString('Bonjour agent', $reply);

        $status = (new SupportTicketStatusChangedMail($ticket, SupportTicketStatus::Open, SupportTicketStatus::Closed))->render();
        $this->assertStringContainsString('Fermé', $status);
        (new SupportTicketCreatedMail($ticket))->assertHasSubject('Nouveau ticket Assistance — Écran blanc');
    }
}

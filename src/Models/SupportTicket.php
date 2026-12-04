<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Pimeo\FilamentAssistance\Database\Factories\SupportTicketFactory;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\FilamentAssistance;

/**
 * @property int $id
 * @property int $created_by
 * @property int|null $assignee_id
 * @property string $title
 * @property string|null $description
 * @property SupportTicketStatus $status
 * @property list<string>|null $tags
 * @property Carbon|null $closed_at
 */
class SupportTicket extends Model
{
    /** @use HasFactory<SupportTicketFactory> */
    use HasFactory;

    protected $table = 'support_tickets';

    protected $fillable = [
        'created_by',
        'assignee_id',
        'title',
        'description',
        'status',
        'page_url',
        'user_agent',
        'app_version',
        'creator_last_read_at',
        'tags',
        'closed_at',
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    protected function casts(): array
    {
        return [
            'status' => SupportTicketStatus::class,
            'creator_last_read_at' => 'datetime',
            'tags' => 'array',
            'closed_at' => 'datetime',
        ];
    }

    /** Keeps closed_at in step with the status, whatever path changes it. */
    protected static function booted(): void
    {
        static::saving(function (SupportTicket $ticket): void {
            if (! $ticket->isDirty('status') && $ticket->exists) {
                return;
            }

            if ($ticket->status === SupportTicketStatus::Closed) {
                $ticket->closed_at ??= now();
            } else {
                $ticket->closed_at = null;
            }
        });
    }

    protected static function newFactory(): SupportTicketFactory
    {
        return SupportTicketFactory::new();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(FilamentAssistance::userModel(), 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(FilamentAssistance::userModel(), 'assignee_id');
    }

    /**
     * @return HasMany<SupportMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasMany<SupportTicketRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(SupportTicketRead::class);
    }

    /**
     * Tickets the user takes part in (creator or assignee) holding a public
     * message from someone else, posted after the user last opened the ticket.
     *
     * @param  Builder<SupportTicket>  $query
     * @return Builder<SupportTicket>
     */
    public function scopeUnreadFor(Builder $query, ?Authenticatable $user): Builder
    {
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereExists(fn (QueryBuilder $messages) => static::unreadMessagesQuery($messages, $user, $query->qualifyColumn('id')));
    }

    /**
     * Adds a `has_unread_reply` attribute (1/null) without an extra query per row.
     *
     * @param  Builder<SupportTicket>  $query
     * @return Builder<SupportTicket>
     */
    public function scopeWithUnreadFlagFor(Builder $query, ?Authenticatable $user): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select($query->qualifyColumn('*'));
        }

        if ($user === null) {
            return $query->selectRaw('null as has_unread_reply');
        }

        $messages = static::unreadMessagesQuery($query->getQuery()->newQuery(), $user, $query->qualifyColumn('id'))->limit(1);

        return $query->selectSub($messages, 'has_unread_reply');
    }

    public function hasUnreadReply(): bool
    {
        return (bool) $this->getAttribute('has_unread_reply');
    }

    private static function unreadMessagesQuery(QueryBuilder $messages, Authenticatable $user, string $ticketKey): QueryBuilder
    {
        $userId = $user->getAuthIdentifier();

        return $messages
            ->selectRaw('1')
            ->from('support_messages as unread_messages')
            ->join('support_tickets as unread_tickets', 'unread_tickets.id', '=', 'unread_messages.support_ticket_id')
            ->whereColumn('unread_messages.support_ticket_id', $ticketKey)
            ->where('unread_messages.is_internal', false)
            ->where('unread_messages.user_id', '!=', $userId)
            ->where(fn (QueryBuilder $participant) => $participant
                ->where('unread_tickets.created_by', $userId)
                ->orWhere('unread_tickets.assignee_id', $userId))
            ->whereNotExists(fn (QueryBuilder $reads) => $reads
                ->selectRaw('1')
                ->from('support_ticket_reads as unread_reads')
                ->whereColumn('unread_reads.support_ticket_id', 'unread_messages.support_ticket_id')
                ->where('unread_reads.user_id', $userId)
                ->whereColumn('unread_reads.last_read_at', '>=', 'unread_messages.created_at'));
    }

    /**
     * Tickets the given user may see: everything for agents, own tickets otherwise.
     *
     * @param  Builder<SupportTicket>  $query
     * @return Builder<SupportTicket>
     */
    public function scopeVisibleTo(Builder $query, ?Authenticatable $user): Builder
    {
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if (FilamentAssistance::access()->isAgent($user)) {
            return $query;
        }

        return $query->where($query->qualifyColumn('created_by'), $user->getAuthIdentifier());
    }

    /**
     * Tickets still in progress (every status but closed).
     *
     * @param  Builder<SupportTicket>  $query
     * @return Builder<SupportTicket>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), '!=', SupportTicketStatus::Closed->value);
    }

    /**
     * @param  Builder<SupportTicket>  $query
     * @return Builder<SupportTicket>
     */
    public function scopeWithStatus(Builder $query, SupportTicketStatus $status): Builder
    {
        return $query->where($query->qualifyColumn('status'), $status->value);
    }

    public function isCreatedBy(?Authenticatable $user): bool
    {
        return $user !== null && (string) $this->created_by === (string) $user->getAuthIdentifier();
    }

    public function assignAgent(?Authenticatable $user): void
    {
        if ($user !== null && ! FilamentAssistance::access()->isAgent($user)) {
            throw new InvalidArgumentException('Assignee must be a support agent.');
        }

        $this->assignee_id = $user?->getAuthIdentifier();
    }
}

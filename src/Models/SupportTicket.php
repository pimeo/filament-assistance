<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    protected function casts(): array
    {
        return [
            'status' => SupportTicketStatus::class,
            'creator_last_read_at' => 'datetime',
        ];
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

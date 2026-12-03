<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * When a user last opened a ticket thread.
 *
 * @property int $id
 * @property int $support_ticket_id
 * @property int $user_id
 * @property Carbon $last_read_at
 */
class SupportTicketRead extends Model
{
    protected $table = 'support_ticket_reads';

    protected $fillable = [
        'support_ticket_id',
        'user_id',
        'last_read_at',
    ];

    protected function casts(): array
    {
        return [
            'last_read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SupportTicket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }
}

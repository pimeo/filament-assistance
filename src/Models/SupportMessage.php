<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Pimeo\FilamentAssistance\Database\Factories\SupportMessageFactory;
use Pimeo\FilamentAssistance\FilamentAssistance;

/**
 * Bodies are plain text (is_html = false, legacy / hub replies) or RichEditor
 * HTML (is_html = true). Always render through renderedBody(): it escapes plain
 * text and sanitizes HTML.
 *
 * @property int $id
 * @property int $support_ticket_id
 * @property int $user_id
 * @property string $body
 * @property bool $is_internal
 * @property bool $is_html
 * @property int|null $reply_to_id
 * @property Carbon|null $edited_at
 */
class SupportMessage extends Model
{
    /** @use HasFactory<SupportMessageFactory> */
    use HasFactory;

    protected $table = 'support_messages';

    protected $fillable = [
        'support_ticket_id',
        'user_id',
        'body',
        'is_internal',
        'is_html',
        'reply_to_id',
        'edited_at',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'is_html' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    protected static function newFactory(): SupportMessageFactory
    {
        return SupportMessageFactory::new();
    }

    /**
     * @return BelongsTo<SupportTicket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(FilamentAssistance::userModel(), 'user_id');
    }

    /**
     * @return HasMany<SupportAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(SupportAttachment::class);
    }

    /**
     * The quoted message this one answers.
     *
     * @return BelongsTo<SupportMessage, $this>
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function isAuthoredBy(?Authenticatable $user): bool
    {
        return $user !== null && (string) $this->user_id === (string) $user->getAuthIdentifier();
    }

    /** Safe HTML for display: escaped plain text, or sanitized rich text. */
    public function renderedBody(): HtmlString
    {
        if ($this->is_html) {
            return new HtmlString(Str::sanitizeHtml($this->body));
        }

        return new HtmlString(nl2br(e($this->body), false));
    }

    /** Body as RichEditor HTML (plain-text bodies are converted). */
    public function bodyAsHtml(): string
    {
        return $this->is_html ? $this->body : '<p>'.nl2br(e($this->body), false).'</p>';
    }

    public function excerpt(int $limit = 200): string
    {
        $text = $this->is_html
            ? html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', $this->body)), ENT_QUOTES | ENT_HTML5)
            : strip_tags($this->body);

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', $text)), $limit);
    }
}

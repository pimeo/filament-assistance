<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Pimeo\FilamentAssistance\Database\Factories\SupportAttachmentFactory;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;

/**
 * @property int $id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string|null $mime
 * @property int $size_bytes
 * @property SupportAttachmentKind $kind
 */
class SupportAttachment extends Model
{
    /** @use HasFactory<SupportAttachmentFactory> */
    use HasFactory;

    /**
     * MIME types safe to render inline in the app origin. Anything else
     * (HTML, SVG, XML…) is forced to download to avoid stored XSS.
     */
    public const INLINE_SAFE_MIMES = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf',
        'video/mp4', 'video/webm', 'video/quicktime', 'video/ogg',
        'audio/webm', 'audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/wav', 'audio/x-wav',
    ];

    protected $table = 'support_attachments';

    protected $fillable = [
        'support_message_id',
        'disk',
        'path',
        'original_name',
        'mime',
        'size_bytes',
        'kind',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => SupportAttachmentKind::class,
            'recorded_at' => 'datetime',
            'size_bytes' => 'integer',
        ];
    }

    protected static function newFactory(): SupportAttachmentFactory
    {
        return SupportAttachmentFactory::new();
    }

    /**
     * @return BelongsTo<SupportMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(SupportMessage::class, 'support_message_id');
    }

    public function deleteFile(): void
    {
        Storage::disk($this->disk)->delete($this->path);
    }

    public function baseMime(): string
    {
        return strtolower(trim(explode(';', (string) $this->mime)[0]));
    }

    public function isInlineSafe(): bool
    {
        return in_array($this->baseMime(), self::INLINE_SAFE_MIMES, true);
    }

    public function isVideo(): bool
    {
        return $this->kind === SupportAttachmentKind::RecordingVideo
            || str_starts_with($this->baseMime(), 'video/');
    }

    public function isAudio(): bool
    {
        return $this->kind === SupportAttachmentKind::RecordingAudio
            || str_starts_with($this->baseMime(), 'audio/');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->baseMime(), 'image/') && $this->isInlineSafe();
    }
}

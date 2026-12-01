<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Pimeo\FilamentAssistance\Database\Factories\ReleaseNoteFactory;

/**
 * Body is plain text (rendered escaped with preserved line breaks).
 */
class ReleaseNote extends Model
{
    /** @use HasFactory<ReleaseNoteFactory> */
    use HasFactory;

    protected $table = 'app_release_notes';

    protected $fillable = [
        'title',
        'body',
        'published_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    protected static function newFactory(): ReleaseNoteFactory
    {
        return ReleaseNoteFactory::new();
    }

    /**
     * @param  Builder<ReleaseNote>  $query
     * @return Builder<ReleaseNote>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at');
    }
}

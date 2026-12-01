<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pimeo\FilamentAssistance\Database\Factories\FaqItemFactory;

/**
 * Body is HTML authored by content managers in a RichEditor.
 */
class FaqItem extends Model
{
    /** @use HasFactory<FaqItemFactory> */
    use HasFactory;

    protected $table = 'staff_faq_items';

    protected $fillable = [
        'staff_faq_category_id',
        'question',
        'body',
        'media',
        'sort',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'media' => 'array',
            'sort' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    protected static function newFactory(): FaqItemFactory
    {
        return FaqItemFactory::new();
    }

    /**
     * @return BelongsTo<FaqCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'staff_faq_category_id');
    }

    /**
     * @param  Builder<FaqItem>  $query
     * @return Builder<FaqItem>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @return list<string>
     */
    public function mediaPaths(): array
    {
        $media = $this->media;

        if (! is_array($media)) {
            return [];
        }

        return array_values(array_filter(
            $media,
            static fn (mixed $path): bool => is_string($path) && $path !== '',
        ));
    }
}

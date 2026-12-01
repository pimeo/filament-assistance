<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pimeo\FilamentAssistance\Database\Factories\FaqCategoryFactory;

class FaqCategory extends Model
{
    /** @use HasFactory<FaqCategoryFactory> */
    use HasFactory;

    protected $table = 'staff_faq_categories';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    protected static function newFactory(): FaqCategoryFactory
    {
        return FaqCategoryFactory::new();
    }

    /**
     * @return BelongsTo<FaqCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<FaqCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('name');
    }

    /**
     * @return HasMany<FaqItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FaqItem::class, 'staff_faq_category_id')->orderBy('sort')->orderBy('question');
    }

    /**
     * @return HasMany<FaqItem, $this>
     */
    public function publishedItems(): HasMany
    {
        return $this->items()->where('is_published', true);
    }
}

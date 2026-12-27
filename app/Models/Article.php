<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use League\CommonMark\CommonMarkConverter;

class Article extends Model
{
    /**
     * De enige categorie die niet uit eigen redactie komt: deze artikelen worden door
     * NewsCrawlService automatisch herschreven uit externe motornieuwsbronnen. Eigen
     * kennisartikelen citeren vaak wél een bron (Rijksoverheid, CBR), dus source_url is
     * geen bruikbaar onderscheid.
     */
    public const NEWS_CATEGORY = 'Nieuwe releases';

    /** Auteur van artikelen op basis van een externe bron; zelfde spelling als RevRace-partner (27-12-2026). */
    public const EDITORIAL_AUTHOR = 'RevRace-redactie';

    protected $attributes = [
        'author_name' => 'Jake en Rory Andreas',
        'author_bio' => 'Broers en oprichters van RevRace, jouw pitcrew in de motorwereld. Ze rijden trackdays op een Honda CB1300 en een KTM 1290 Super Duke. Kennisartikelen onderbouwen ze met officiële bronnen, "nieuwe releases" worden automatisch herschreven uit geverifieerde motornieuwsbronnen.',
    ];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'body',
        'cover_image_url',
        'source_name',
        'source_url',
        'author_name',
        'author_bio',
        'meta_description',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('published_at', '<=', now());
    }

    public function renderedBody(): string
    {
        static $converter;
        $converter ??= new CommonMarkConverter(['html_input' => 'strip']);

        return (string) $converter->convert($this->body);
    }

    /** Mag Google dit artikel indexeren? Standaard niet tot het herschreven is (9-12-2026). */
    public function isIndexable(): bool
    {
        return in_array($this->slug, config('revrace.kennis_indexable', []), true);
    }

    /** Auteur zoals getoond: artikelen op basis van een externe bron zijn van de redactie. */
    public function displayAuthor(): ?string
    {
        return $this->source_url ? self::EDITORIAL_AUTHOR : $this->author_name;
    }
}

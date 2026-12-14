<?php

namespace App\Models;

use DOMDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class HtmlPage extends Model
{
    protected $fillable = [
        'html_page_category_id',
        'title',
        'description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_image',
        'slug',
        'file_path',
        'is_active',
        'no_index',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'no_index' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sidebar_other_nav'));
        static::deleted(fn () => Cache::forget('sidebar_other_nav'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HtmlPageCategory::class, 'html_page_category_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function getOgImageUrlAttribute(): ?string
    {
        return $this->og_image ? asset('storage/'.$this->og_image) : null;
    }

    /**
     * Extract SEO-relevant head tags (<title>, description, og:description, keywords)
     * in a single DOM parse so uploads can prefill blank fields.
     *
     * @return array{title: ?string, description: ?string, keywords: ?string}
     */
    public static function extractHeadMeta(string $html): array
    {
        $dom = self::parseHtml($html);
        $titleNode = $dom->getElementsByTagName('title')->item(0);
        $rawTitle = Str::squish($titleNode?->textContent ?? '');

        $description = null;
        $ogDescription = null;
        $keywords = null;

        foreach ($dom->getElementsByTagName('meta') as $meta) {
            $name = strtolower($meta->getAttribute('name'));
            $property = strtolower($meta->getAttribute('property'));
            $content = Str::squish($meta->getAttribute('content'));

            if ($content === '') {
                continue;
            }

            if ($name === 'description' && $description === null) {
                $description = mb_substr($content, 0, 500);
            } elseif ($property === 'og:description' && $ogDescription === null) {
                $ogDescription = mb_substr($content, 0, 500);
            } elseif ($name === 'keywords' && $keywords === null) {
                $keywords = mb_substr($content, 0, 500);
            }
        }

        return [
            'title' => $rawTitle !== '' ? mb_substr($rawTitle, 0, 255) : null,
            'description' => $description ?? $ogDescription,
            'keywords' => $keywords,
        ];
    }

    public static function parseHtml(string $html): DOMDocument
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true); // HTML5 tags raise warnings

        // ponytail: assumes UTF-8 and uses libxml's HTML4 parser; switch to Dom\HTMLDocument on PHP 8.4+.
        // LIBXML_SCHEMA_CREATE stops libxml from mangling closing tags inside <script> strings.
        $dom->loadHTML('<?xml encoding="UTF-8">'.preg_replace('/^\xEF\xBB\xBF/', '', $html), LIBXML_SCHEMA_CREATE);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }
}

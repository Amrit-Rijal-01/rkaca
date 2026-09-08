<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Insight extends Model
{
    use HasFactory;

    /**
     * Max number of insights shown on the homepage.
     * Admin picks these via the "Featured / Show on Homepage" flag.
     */
    public const HOMEPAGE_LIMIT = 3;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'category',
        'category_slug',
        'type',
        'author',
        'published_at',
        'status',
        'is_featured',
        'sort_order',
        'read_time',
        'meta_description',
        'tags',
        'is_active',
    ];

    protected $casts = [
        'published_at' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'tags' => 'array',
    ];

    /**
     * Boot the model and register model events
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            Cache::forget('home_insights_list');
        });

        static::deleted(function () {
            Cache::forget('home_insights_list');
        });
    }

    /**
     * Get published insights
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('is_active', true)
            ->whereNotNull('published_at');
    }

    /**
     * Get active insights
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get featured insights
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Count how many homepage slots are currently taken.
     * Only published + active featured insights occupy a visible slot.
     */
    public static function homepageFeaturedCount(): int
    {
        return static::published()->featured()->count();
    }

    /**
     * Check whether another insight can be featured on the homepage.
     */
    public static function canFeatureOnHomepage(?int $ignoreId = null): bool
    {
        $query = static::published()->featured();

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->count() < static::HOMEPAGE_LIMIT;
    }

    /**
     * Get the insights for the homepage.
     *
     * Priority:
     *  1. Admin-selected featured insights (published + active), ordered
     *     by sort_order then newest published_at, up to $limit.
     *  2. Fallback: newest published + active insights (excluding the
     *     ones already picked) to fill any remaining slots.
     *
     * Guarantees: never more than $limit; returns latest insights when
     * nothing is selected; returns fewer than $limit only when fewer
     * published insights exist in total.
     */
    public static function getHomepageInsights(int $limit = self::HOMEPAGE_LIMIT)
    {
        $columns = ['id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'published_at'];

        $featured = static::published()
            ->featured()
            ->select($columns)
            ->orderBy('sort_order', 'asc')
            ->orderBy('published_at', 'desc')
            ->take($limit)
            ->get();

        if ($featured->count() >= $limit) {
            return $featured;
        }

        $fallback = static::where('status', 'published')
            ->where('is_active', true)
            ->whereNotIn('id', $featured->pluck('id')->all())
            ->select($columns)
            ->orderBy('published_at', 'desc')
            ->take($limit - $featured->count())
            ->get();

        return $featured->concat($fallback);
    }

    /**
     * Get insights by category
     */
    public function scopeByCategory($query, $categorySlug)
    {
        return $query->where('category_slug', $categorySlug);
    }

    /**
     * Relationship with category
     */
    public function insightCategory()
    {
        return $this->belongsTo(InsightCategory::class, 'category_slug', 'slug');
    }

    /**
     * Auto-generate slug from title
     */
    public function setTitleAttribute($value)
    {
        $this->attributes['title'] = $value;

        if (! $this->slug) {
            $this->attributes['slug'] = Str::slug($value);
        }
    }

    /**
     * Get formatted published date
     */
    public function getFormattedPublishedDateAttribute()
    {
        return $this->published_at ? $this->published_at->format('M d, Y') : null;
    }

    /**
     * Get read time text
     */
    public function getReadTimeTextAttribute()
    {
        if (! $this->read_time) {
            return null;
        }

        return $this->read_time.' min read';
    }

    /**
     * Get excerpt or auto-generate from content
     */
    public function getExcerptAttribute($value)
    {
        if ($value) {
            return $value;
        }

        if ($this->content && str_ends_with(strtolower($this->content), '.pdf')) {
            return 'Read the PDF document: '.$this->title;
        }

        // Auto-generate excerpt from content
        return Str::limit(strip_tags($this->content), 160);
    }
}

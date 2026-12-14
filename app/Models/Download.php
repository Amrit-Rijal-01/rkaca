<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Download extends Model
{
    protected $fillable = [
        'download_category_id',
        'title',
        'slug',
        'description',
        'body',
        'files',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'files' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sidebar_other_nav'));
        static::deleted(fn () => Cache::forget('sidebar_other_nav'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DownloadCategory::class, 'download_category_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * File type and size for display, e.g. "Excel, 36 KB".
     */
    public static function fileMeta(array $file): string
    {
        $extension = strtolower(pathinfo($file['path'], PATHINFO_EXTENSION));
        $type = match ($extension) {
            'xls', 'xlsx' => 'Excel',
            'doc', 'docx' => 'Word',
            'ppt', 'pptx' => 'PowerPoint',
            default => strtoupper($extension),
        };
        $size = $file['size'] >= 1048576
            ? round($file['size'] / 1048576, 1).' MB'
            : max(1, round($file['size'] / 1024)).' KB';

        return "{$type}, {$size}";
    }
}

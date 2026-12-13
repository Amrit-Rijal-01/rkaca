<?php

namespace App\Models;

use DOMDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class HtmlPage extends Model
{
    protected $fillable = [
        'title',
        'description',
        'slug',
        'file_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sidebar_other_nav'));
        static::deleted(fn () => Cache::forget('sidebar_other_nav'));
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

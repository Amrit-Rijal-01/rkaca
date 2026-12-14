<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HtmlPageCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function htmlPages(): HasMany
    {
        return $this->hasMany(HtmlPage::class);
    }
}

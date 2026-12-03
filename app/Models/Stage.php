<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    protected $fillable = ['name', 'position', 'header_class', 'header_text_class', 'header_badge_class', 'card_class'];

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}

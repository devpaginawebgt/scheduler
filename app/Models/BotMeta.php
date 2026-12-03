<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BotMeta extends Model
{
    protected $fillable = ['code', 'value'];

    public static function get(string $code, mixed $default = null): string
    {
        return Cache::remember("bot_meta:{$code}", 3600, fn () => static::where('code', $code)->value('value') ?? (string) $default
        );
    }

    /** Returns Collection keyed by code, valued by value — e.g. ['source_meta_ad' => 'Hola...'] */
    public static function allWithPrefix(string $prefix): Collection
    {
        return Cache::remember("bot_meta:prefix:{$prefix}", 3600, fn () => static::where('code', 'like', $prefix.'%')->pluck('value', 'code')
        );
    }

    protected static function booted(): void
    {
        $clearCaches = function (self $m) {
            Cache::forget("bot_meta:{$m->code}");
            if (str_contains($m->code, '_')) {
                $group = substr($m->code, 0, strpos($m->code, '_') + 1);
                Cache::forget("bot_meta:prefix:{$group}");
            }
        };

        static::saved($clearCaches);
        static::deleted($clearCaches);
    }
}

<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/** Super-Admin-editable system settings (stored in the database, cached). Falls back to the default you pass. */
class Settings
{
    public static function all(): array
    {
        return Cache::rememberForever('settings.all', fn () => Setting::pluck('value', 'key')->map(fn ($v) => json_decode($v, true))->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        Cache::forget('settings.all');
    }
}

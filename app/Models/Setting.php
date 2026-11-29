<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

#[Fillable(['key_name', 'value', 'group_name', 'input_type'])]
class Setting extends Model
{
    private const CACHE_KEY = 'school_settings_all';

    /**
     * Retrieve all settings as a key-value associative array (cached).
     *
     * @return array<string, mixed>
     */
    public static function getAllCached(): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return self::query()->pluck('value', 'key_name')->toArray();
        });
    }

    /**
     * Update or create a setting value and clear cache.
     */
    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'text'): void
    {
        self::query()->updateOrCreate(
            ['key_name' => $key],
            ['value' => $value, 'group_name' => $group, 'input_type' => $type]
        );

        Cache::forget(self::CACHE_KEY);
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

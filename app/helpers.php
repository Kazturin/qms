<?php

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;

if (! function_exists('setting')) {
    /**
     * Get a site setting value with an optional default.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return SiteSetting::get($key, $default);
    }
}

if (! function_exists('setting_url')) {
    /**
     * Get the public URL of a setting stored on the "public" disk,
     * falling back to the given default (e.g. a bundled asset).
     */
    function setting_url(string $key, ?string $default = null): ?string
    {
        $path = setting($key);

        return filled($path)
            ? Storage::disk('public')->url($path)
            : $default;
    }
}
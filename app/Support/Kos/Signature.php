<?php

namespace App\Support\Kos;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Drawn signatures arrive as "data:image/png;base64,..." and are stored privately as PNG files. */
class Signature
{
    /** Returns the PNG bytes, or null when the data is not a small, real PNG. */
    public static function decode(?string $dataUrl): ?string
    {
        if (! $dataUrl || strlen($dataUrl) > 400000 || ! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) return null;

        $bin = base64_decode($m[1], true);

        return $bin && str_starts_with($bin, "\x89PNG") && @getimagesizefromstring($bin) ? $bin : null;
    }

    public static function store(string $png): string
    {
        $path = 'tanda-tangan/' . Str::random(40) . '.png';
        Storage::put($path, $png);

        return $path;
    }

    /** For embedding in a printable page (the page itself is behind login). */
    public static function dataUri(?string $path): ?string
    {
        return $path && Storage::exists($path) ? 'data:image/png;base64,' . base64_encode(Storage::get($path)) : null;
    }
}

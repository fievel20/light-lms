<?php

namespace App\Http\Controllers;

use App\Support\EmojiImages;
use Illuminate\Http\Response;

/**
 * The image of an emoji, for the quiz pages. Public and never changing:
 * browsers keep it.
 */
class EmojiController extends Controller
{
    public function __invoke(string $key, EmojiImages $images): Response
    {
        return response($images->png($key) ?? abort(404), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

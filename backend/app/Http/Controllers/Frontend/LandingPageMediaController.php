<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LandingPageMediaController extends Controller
{
    public function __invoke(string $path): StreamedResponse
    {
        abort_if(
            str_contains($path, '..') ||
            str_contains($path, "\\") ||
            str_contains($path, "\0"),
            404
        );

        $storagePath = 'landing-pages/' . ltrim($path, '/');
        $disk = Storage::disk('public');

        abort_unless($disk->exists($storagePath), 404);

        $absolutePath = realpath($disk->path($storagePath));
        $landingRoot = realpath($disk->path('landing-pages'));

        abort_unless(
            $absolutePath &&
            $landingRoot &&
            str_starts_with($absolutePath, $landingRoot . DIRECTORY_SEPARATOR),
            404
        );

        if (ob_get_level() > 0) {
            ob_clean();
        }

        $mimeType = mime_content_type($absolutePath)
            ?: 'application/octet-stream';

        return response()->stream(function () use ($absolutePath) {
            $handle = fopen($absolutePath, 'rb');

            if ($handle === false) {
                return;
            }

            fpassthru($handle);
            fclose($handle);
        }, 200, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

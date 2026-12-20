<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves uploaded media (PDFs, images, videos) via clean `/media/{slug}` URLs
 * without changing their stored disk paths, and permanently redirects legacy
 * `/storage/media/...` links to their clean URLs.
 */
class MediaFileController extends Controller
{
    public function show(Request $request, string $slug): BinaryFileResponse|StreamedResponse|Response
    {
        $media = Media::query()->where('slug', $slug)->firstOrFail();
        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        // When a human opens a PDF in a browser tab, Chrome hides/ignores favicons
        // on raw application/pdf responses. Serving an HTML wrapper at the same
        // clean URL keeps the site favicon and tab title while embedding the PDF.
        if (
            $media->mime_type === 'application/pdf'
            && ! $request->boolean('raw')
            && ! $request->boolean('download')
            && $request->header('Sec-Fetch-Dest') === 'document'
            && str_contains((string) $request->header('Accept'), 'text/html')
        ) {
            return response()->view('media.pdf', [
                'media' => $media,
                'rawUrl' => route('media.show', ['slug' => $media->slug, 'raw' => 1]),
                'downloadUrl' => route('media.show', ['slug' => $media->slug, 'download' => 1]),
            ]);
        }

        $safeName = str_replace(['"', "\r", "\n", '\\', '/'], '', $media->original_name) ?: $slug;
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $headers = [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition.'; filename="'.$safeName.'"',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (config("filesystems.disks.{$media->disk}.driver") === 'local') {
            return response()->file($disk->path($media->path), $headers);
        }

        return $disk->response($media->path, $safeName, $headers);
    }

    public function legacy(string $path): RedirectResponse
    {
        $normalized = ltrim($path, '/');

        abort_if($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0"), 404);

        $media = Media::query()->where('path', 'media/'.$normalized)->firstOrFail();

        return redirect()->route('media.show', ['slug' => $media->slug], 301);
    }
}

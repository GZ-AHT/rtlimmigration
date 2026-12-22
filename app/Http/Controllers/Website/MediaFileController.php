<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\Settings\SettingsRepository;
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
    public function favicon(): BinaryFileResponse|StreamedResponse|Response
    {
        $id = rescue(fn () => app(SettingsRepository::class)->get('branding.favicon'), null, report: false);
        $media = is_numeric($id) ? Media::query()->find((int) $id) : null;

        if ($media) {
            $disk = Storage::disk($media->disk);

            if ($disk->exists($media->path)) {
                $headers = [
                    'Content-Type' => $media->mime_type ?: 'image/x-icon',
                    'Cache-Control' => 'public, max-age=86400',
                    'X-Content-Type-Options' => 'nosniff',
                ];

                return config("filesystems.disks.{$media->disk}.driver") === 'local'
                    ? response()->file($disk->path($media->path), $headers)
                    : $disk->response($media->path, 'favicon', $headers);
            }
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#d71920"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Inter,Arial,sans-serif" font-size="24" font-weight="800">RTL</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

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
        $etag = '"'.sha1($media->slug.'|'.($media->updated_at?->timestamp ?? 0).'|'.$disposition).'"';
        $headers = [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition.'; filename="'.$safeName.'"',
            'Cache-Control' => 'public, max-age=2592000, stale-while-revalidate=86400',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($media->updated_at) {
            $headers['Last-Modified'] = $media->updated_at->toRfc7231String();
        }

        if ($request->getETags() && in_array($etag, $request->getETags(), true)) {
            return response('', 304, $headers);
        }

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

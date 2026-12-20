@php
    $icons = \App\Http\Middleware\ShareWebsiteData::icons();
    $title = pathinfo($media->original_name, PATHINFO_FILENAME) ?: $media->slug;
    $siteName = (string) app(\App\Support\Settings\SettingsRepository::class)->get('general.site_name', config('app.name', 'RTL'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ $siteName }}</title>
        @if ($icons['favicon'])
            <link rel="icon" href="{{ $icons['favicon'] }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @endif
        <link rel="apple-touch-icon" href="{{ $icons['apple'] ?? '/apple-touch-icon.png' }}">
        <style>
            *, *::before, *::after { box-sizing: border-box; }
            html, body {
                margin: 0;
                padding: 0;
                width: 100%;
                height: 100%;
                overflow: hidden;
                background: #2b2d30;
                font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            }
            .pdf-frame {
                display: block;
                width: 100%;
                height: 100%;
                border: 0;
            }
            .pdf-mobile-bar {
                display: none;
            }
            @media (max-width: 767px) and (pointer: coarse) {
                .pdf-mobile-bar {
                    position: fixed;
                    inset-inline: 12px;
                    bottom: max(12px, env(safe-area-inset-bottom));
                    z-index: 20;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 10px;
                    padding: 10px 14px;
                    border-radius: 14px;
                    background: rgba(25, 27, 32, 0.94);
                    color: #ffffff;
                    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35);
                    backdrop-filter: blur(8px);
                }
                .pdf-mobile-title {
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                    font-size: 13px;
                    font-weight: 600;
                }
                .pdf-mobile-actions {
                    display: flex;
                    gap: 8px;
                    flex-shrink: 0;
                }
                .pdf-btn {
                    display: inline-flex;
                    align-items: center;
                    padding: 7px 12px;
                    border-radius: 8px;
                    background: #db1e25;
                    color: #ffffff;
                    font-size: 12px;
                    font-weight: 600;
                    text-decoration: none;
                }
            }
        </style>
    </head>
    <body>
        <iframe
            class="pdf-frame"
            src="{{ $rawUrl }}"
            title="{{ $title }}"
        ></iframe>
        <div class="pdf-mobile-bar">
            <span class="pdf-mobile-title">{{ $title }}</span>
            <div class="pdf-mobile-actions">
                <a class="pdf-btn" href="{{ $rawUrl }}">Open</a>
                <a class="pdf-btn" href="{{ $downloadUrl }}">Download</a>
            </div>
        </div>
    </body>
</html>

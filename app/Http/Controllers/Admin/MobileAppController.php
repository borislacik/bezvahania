<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Files that make the mobile admin installable (docs/features/mobile-app.md). They contain no data, so they are public.
 */
class MobileAppController extends Controller
{
    public function manifest(): JsonResponse
    {
        $icon = fn (string $file, int $size, string $purpose): array => [
            'src' => asset("app-icons/{$file}.png"),
            'sizes' => "{$size}x{$size}",
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/app',
            'name' => __('mobile.name'),
            'short_name' => __('mobile.short_name'),
            'lang' => app()->getLocale(),
            'start_url' => '/app',
            'scope' => '/app',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => '#ffffff',
            'icons' => [$icon('icon-192', 192, 'any'), $icon('icon-512', 512, 'any'), $icon('maskable-512', 512, 'maskable')],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function serviceWorker(): Response
    {
        return response((string) file_get_contents(resource_path('js/mobile-service-worker.js')), 200, [
            'Content-Type' => 'text/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/app',
        ]);
    }

    public function offline(): View
    {
        return view('filament.mobile.offline');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browsers delete cookies after 400 days at the latest. Renewing the "remember me" cookie whenever it is used keeps
 * the phone signed in for good, until the admin signs it out.
 */
class KeepPhoneSignedIn
{
    private const MINUTES = 400 * 24 * 60;

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Filament::auth();

        if ($guard instanceof SessionGuard && $guard->viaRemember()) {
            $name = $guard->getRecallerName();
            Cookie::queue(Cookie::make($name, (string) $request->cookies->get($name), self::MINUTES));
        }

        return $next($request);
    }
}

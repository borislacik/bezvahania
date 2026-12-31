<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the deployment which release answered (scripts/deploy/run.sh waits for the new one).
 */
class AddReleaseHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($release = config('app.release')) {
            $response->headers->set('X-Release', (string) $release);
        }

        return $response;
    }
}

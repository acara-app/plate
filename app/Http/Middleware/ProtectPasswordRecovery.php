<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final readonly class ProtectPasswordRecovery
{
    public static function matches(Request $request): bool
    {
        return $request->routeIs('password.request', 'password.email', 'password.reset', 'password.store');
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $isPasswordRecovery = self::matches($request);
        View::share('isPasswordRecovery', $isPasswordRecovery);

        $response = $next($request);

        if ($isPasswordRecovery) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}

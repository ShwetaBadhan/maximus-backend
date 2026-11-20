<?php

namespace App\Http\Middleware;

use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful as SanctumStatefulMiddleware;

class EnsureApiRequestsAreStateful extends SanctumStatefulMiddleware
{
    public static function fromFrontend($request): bool
    {
        if (parent::fromFrontend($request)) {
            return true;
        }

        return $request->is('api/*')
            && $request->cookies->has(config('session.cookie'));
    }
}

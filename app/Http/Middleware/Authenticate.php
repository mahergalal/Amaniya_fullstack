<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // For API routes, return null to prevent redirect and let the middleware handle JSON response
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }

        // For web routes, redirect to login (if you have a login route)
        return route('login');
    }
}

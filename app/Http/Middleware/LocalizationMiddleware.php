<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to handle application localization based on Accept-Language header
 */
class LocalizationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get supported locales from config
        $supportedLocales = ['en', 'ar'];
        $defaultLocale = config('app.locale', 'en');

        // Get language from Accept-Language header
        $locale = $request->header('Accept-Language', $defaultLocale);

        // Validate and normalize locale (take only the first 2 characters for language code)
        $locale = strtolower(substr($locale, 0, 2));

        // If locale is not supported, use default
        if (!in_array($locale, $supportedLocales)) {
            $locale = $defaultLocale;
        }

        // Set the application locale
        App::setLocale($locale);

        // Store locale in request for potential use in controllers/resources
        $request->attributes->set('locale', $locale);

        return $next($request);
    }
}












<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('lajurin_locale');
        app()->setLocale(in_array($locale, ['en', 'id'], true) ? $locale : 'en');

        return $next($request);
    }
}

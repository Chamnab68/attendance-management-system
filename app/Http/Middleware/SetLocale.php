<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', 'km');
        app()->setLocale(in_array($locale, ['km', 'en'], true) ? $locale : 'km');

        return $next($request);
    }
}

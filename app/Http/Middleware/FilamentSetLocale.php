<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

class FilamentSetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = Cookie::get('locale', config('app.locale'));
        
        App::setLocale($locale);
        
        return $next($request);
    }
}
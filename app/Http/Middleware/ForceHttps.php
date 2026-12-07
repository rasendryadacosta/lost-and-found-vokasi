<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    // Alihkan permintaan http ke https di production agar form login tidak dikirim lewat koneksi tidak aman.
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->isSecure() && $request->path() !== 'up') {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}

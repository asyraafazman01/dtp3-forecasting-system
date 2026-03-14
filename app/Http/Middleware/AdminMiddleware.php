<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;   // <-- add this

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only allow logged-in users with role = 'admin'
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')
                ->with('error', 'You are not allowed to access that page.');
        }

        return $next($request);
    }
}
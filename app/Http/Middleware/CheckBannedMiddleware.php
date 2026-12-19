<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBannedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->is_banned && !$user->isAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Your account has been suspended. Please contact support for assistance.']);
            }

            // Lightweight last_login_at tracking (at most once per 15 mins)
            if (!$user->last_login_at || $user->last_login_at->diffInMinutes(now()) >= 15) {
                $user->last_login_at = now();
                $user->saveQuietly();
            }
        }

        return $next($request);
    }
}

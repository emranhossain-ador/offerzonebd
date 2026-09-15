<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // অ্যাডমিন হলে সামনে যেতে দিন
        if (Auth::check() && Auth::user()->role === 'admin') {
            return $next($request);
        }

        // AJAX বা Livewire রিকোয়েস্ট হলে JSON/401 দিন যেন 302 Redirect না হয়
        if ($request->expectsJson() || $request->is('livewire*') || $request->header('X-Livewire')) {
            abort(401, 'Unauthorized action.');
        }

        // সাধারণ ওয়েব রিকোয়েস্টের জন্য রিডাইরেক্ট
        return redirect()->route('login');
    }
}
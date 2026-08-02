<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifierPeriode
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('periode_id')) {
            return redirect('/');
        }

        return $next($request);
    }
}
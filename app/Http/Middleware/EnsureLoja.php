<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLoja
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->loja_id === null && ! $request->routeIs('onboarding', 'onboarding.store', 'logout', 'convite.*')) {
            return redirect()->route('onboarding');
        }

        return $next($request);
    }
}

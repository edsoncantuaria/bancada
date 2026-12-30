<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $registro = ApiToken::resolver($request->bearerToken());
        if ($registro === null) {
            return new JsonResponse(['message' => __('Not authenticated.')], 401);
        }
        $registro->forceFill(['ultimo_uso_em' => now()])->saveQuietly();
        $request->attributes->set('api_token', $registro);
        $request->setUserResolver(fn () => $registro->user);
        auth()->setUser($registro->user);

        return $next($request);
    }
}

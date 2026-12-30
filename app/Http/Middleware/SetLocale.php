<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'bancada_lang';

    public const LOCALES = ['en' => 'EN', 'pt_BR' => 'PT', 'es' => 'ES'];

    /** Sem escolha salva o idioma é EN; `$fixo` mantém o contrato da API móvel. */
    public function handle(Request $request, Closure $next, ?string $fixo = null): Response
    {
        app()->setLocale($fixo ?? $this->resolver($request));

        return $next($request);
    }

    private function resolver(Request $request): string
    {
        $cookie = $request->cookie(self::COOKIE);
        if (is_string($cookie) && isset(self::LOCALES[$cookie])) {
            return $cookie;
        }

        // Link enviado ao cliente leva o idioma de quem o gerou.
        $doLink = $request->query('lang');
        if (is_string($doLink) && isset(self::LOCALES[$doLink])) {
            $request->session()->put('lang_link', $doLink);
        }

        return (string) $request->session()->get('lang_link', 'en');
    }
}

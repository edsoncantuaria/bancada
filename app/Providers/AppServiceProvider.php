<?php

namespace App\Providers;

use App\Models\OrdemServico;
use App\Models\Peca;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10));

        $perMinute = (int) config('bancada.rate_limit_per_minute');

        RateLimiter::for('login', function (Request $request) use ($perMinute) {
            $email = (string) $request->input('email', '');

            return Limit::perMinute($perMinute)->by(strtolower($email).'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        RateLimiter::for('cnpj', function (Request $request) {
            $user = $request->user();

            return Limit::perMinute(20)->by($user !== null ? (string) $user->id : (string) $request->ip());
        });

        RateLimiter::for('aprovacao-publica', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        ViewFacade::composer('layouts.app', function (View $view): void {
            $user = auth()->user();
            if ($user !== null && $user->loja_id !== null) {
                $view->with([
                    'sidebarOsCount' => OrdemServico::query()->where('loja_id', $user->loja_id)->count(),
                    'sidebarPecasAlertaCount' => Peca::query()->where('loja_id', $user->loja_id)->whereColumn('saldo', '<', 'minimo')->count(),
                ]);
            }
        });
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::query()->where('email', strtolower(trim($validated['email'])))->with('loja')->first();
        if ($user === null || ! $user->ativo || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('Invalid e-mail or password.')]);
        }

        $emitido = ApiToken::emitir($user, $validated['device_name'] ?? 'app');

        return response()->json([
            'token' => $emitido['token'],
            'token_type' => 'Bearer',
            'expires_at' => $emitido['registro']->expira_em?->toIso8601String(),
            'user' => self::usuario($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing('loja');

        return response()->json(['user' => self::usuario($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $registro = $request->attributes->get('api_token');
        if ($registro instanceof ApiToken) {
            $registro->delete();
        }

        return response()->json(['message' => __('Signed out.')]);
    }

    /** @return array<string, mixed> */
    public static function usuario(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'papel' => $user->papel,
            'loja' => $user->loja === null ? null : [
                'id' => $user->loja->id,
                'nome' => $user->loja->nome_fantasia ?: $user->loja->nome,
                'whatsapp' => $user->loja->telefone_whatsapp,
            ],
        ];
    }
}

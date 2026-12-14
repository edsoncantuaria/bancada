<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Token de acesso do app móvel. O valor puro nunca é persistido.
 *
 * @property int $id
 * @property int $user_id
 * @property string $nome
 * @property string $token_hash
 * @property Carbon|null $ultimo_uso_em
 * @property Carbon|null $expira_em
 */
class ApiToken extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'nome', 'token_hash', 'ultimo_uso_em', 'expira_em'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['ultimo_uso_em' => 'datetime', 'expira_em' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array{token: string, registro: self} */
    public static function emitir(User $user, string $nome = 'app'): array
    {
        $puro = Str::random(64);
        $registro = self::query()->create([
            'user_id' => $user->id,
            'nome' => $nome,
            'token_hash' => hash('sha256', $puro),
            'expira_em' => now()->addDays(30),
        ]);

        return ['token' => $puro, 'registro' => $registro];
    }

    public static function resolver(?string $puro): ?self
    {
        if ($puro === null || $puro === '') {
            return null;
        }
        $registro = self::query()->where('token_hash', hash('sha256', $puro))->with('user')->first();
        if ($registro === null || ! hash_equals($registro->token_hash, hash('sha256', $puro))) {
            return null;
        }
        if ($registro->expira_em !== null && $registro->expira_em->isPast()) {
            return null;
        }
        if (! $registro->user->ativo) {
            return null;
        }

        return $registro;
    }
}

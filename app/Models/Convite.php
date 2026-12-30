<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $loja_id
 * @property string $nome
 * @property string $email
 * @property string $papel
 * @property string $token
 * @property Carbon $expira_em
 * @property Carbon|null $aceito_em
 * @property int $convidado_por
 */
class Convite extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'nome',
        'email',
        'papel',
        'token',
        'token_cifrado',
        'expira_em',
        'aceito_em',
        'convidado_por',
    ];

    /** @var list<string> */
    protected $hidden = ['token', 'token_cifrado'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'token_cifrado' => 'encrypted',
            'expira_em' => 'datetime',
            'aceito_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<Loja, $this> */
    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** @return BelongsTo<User, $this> */
    public function convidadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'convidado_por');
    }

    public function link(): ?string
    {
        $token = $this->token_cifrado;

        return $token === null ? null : route('convite.show', ['token' => $token, 'lang' => app()->getLocale()]);
    }

    public function pendente(): bool
    {
        return $this->aceito_em === null && $this->expira_em->isFuture();
    }
}

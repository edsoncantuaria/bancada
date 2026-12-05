<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /**
     * @property int $id
     * @property int|null $loja_id
     * @property string $name
     * @property string $email
     * @property string $papel
     * @property bool $ativo
     * @property string $password
     */

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PAPEL_DONO = 'dono';

    public const PAPEL_ATENDENTE = 'atendente';

    public const PAPEL_TECNICO = 'tecnico';

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'name',
        'email',
        'papel',
        'ativo',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Loja, $this> */
    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** @return HasMany<OrdemServico, $this> */
    public function ordensResponsavel(): HasMany
    {
        return $this->hasMany(OrdemServico::class, 'tecnico_id');
    }

    public function ehDono(): bool
    {
        return $this->papel === self::PAPEL_DONO;
    }

    public function ehAtendente(): bool
    {
        return $this->papel === self::PAPEL_ATENDENTE;
    }

    public function ehTecnico(): bool
    {
        return $this->papel === self::PAPEL_TECNICO;
    }

    public function podeVerFinanceiro(): bool
    {
        return $this->ehDono();
    }

    public function podeGerenciarConfiguracoes(): bool
    {
        return $this->ehDono();
    }
}

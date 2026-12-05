<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loja extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'nome',
        'cnpj_cpf',
        'razao_social',
        'nome_fantasia',
        'telefone_whatsapp',
        'endereco',
        'municipio',
        'uf',
        'termo_entrada_padrao',
        'garantia_padrao_dias',
        'validade_orcamento_dias',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'garantia_padrao_dias' => 'integer',
            'validade_orcamento_dias' => 'integer',
        ];
    }

    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Cliente, $this> */
    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class);
    }

    /** @return HasMany<OrdemServico, $this> */
    public function ordensServico(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }

    /** @return HasMany<Convite, $this> */
    public function convites(): HasMany
    {
        return $this->hasMany(Convite::class);
    }
}

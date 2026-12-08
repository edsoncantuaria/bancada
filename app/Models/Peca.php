<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peca extends Model
{
    protected $table = 'pecas';

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'sku',
        'nome',
        'categoria',
        'saldo',
        'minimo',
        'custo_centavos',
        'venda_centavos',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'saldo' => 'integer',
            'minimo' => 'integer',
            'custo_centavos' => 'integer',
            'venda_centavos' => 'integer',
        ];
    }

    /** @return BelongsTo<Loja, $this> */
    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** @return HasMany<MovimentacaoPeca, $this> */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoPeca::class);
    }

    public function emAlerta(): bool
    {
        return $this->saldo < $this->minimo;
    }

    public function semEstoque(): bool
    {
        return $this->saldo <= 0;
    }
}

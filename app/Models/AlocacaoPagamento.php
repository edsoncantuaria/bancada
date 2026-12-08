<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quanto de um pagamento abateu cada parcela.
 *
 * @property int $id
 * @property int $pagamento_id
 * @property int $parcela_id
 * @property int $valor_centavos
 */
class AlocacaoPagamento extends Model
{
    protected $table = 'alocacoes_pagamento';

    /** @var list<string> */
    protected $fillable = ['pagamento_id', 'parcela_id', 'valor_centavos'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['valor_centavos' => 'integer'];
    }

    /** @return BelongsTo<Pagamento, $this> */
    public function pagamento(): BelongsTo
    {
        return $this->belongsTo(Pagamento::class);
    }

    /** @return BelongsTo<Parcela, $this> */
    public function parcela(): BelongsTo
    {
        return $this->belongsTo(Parcela::class);
    }
}

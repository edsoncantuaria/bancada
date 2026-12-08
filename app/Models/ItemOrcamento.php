<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemOrcamento extends Model
{
    use HasFactory;

    protected $table = 'itens_orcamento';

    /** @var list<string> */
    protected $fillable = [
        'versao_orcamento_id',
        'peca_id',
        'tipo',
        'descricao',
        'quantidade',
        'valor_unitario_centavos',
        'custo_centavos',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
            'valor_unitario_centavos' => 'integer',
            'custo_centavos' => 'integer',
        ];
    }

    /** @return BelongsTo<VersaoOrcamento, $this> */
    public function versaoOrcamento(): BelongsTo
    {
        return $this->belongsTo(VersaoOrcamento::class);
    }

    /** @return BelongsTo<Peca, $this> */
    public function peca(): BelongsTo
    {
        return $this->belongsTo(Peca::class);
    }

    public function totalCentavos(): int
    {
        return $this->quantidade * $this->valor_unitario_centavos;
    }
}

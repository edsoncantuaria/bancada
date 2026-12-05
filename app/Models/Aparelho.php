<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aparelho extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'ordem_servico_id',
        'tipo',
        'marca',
        'modelo',
        'serie_imei',
        'cor',
        'acessorios',
    ];

    /** @return BelongsTo<OrdemServico, $this> */
    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    public function descricaoCurta(): string
    {
        return collect([$this->tipo, $this->marca, $this->modelo])
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->implode(' ');
    }
}

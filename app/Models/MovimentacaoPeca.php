<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimentacaoPeca extends Model
{
    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_RESERVA = 'reserva';

    public const TIPO_BAIXA_AUTOMATICA = 'baixa_automatica';

    public const TIPO_AJUSTE = 'ajuste';

    protected $table = 'movimentacoes_peca';

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'peca_id',
        'ordem_servico_id',
        'usuario_id',
        'tipo',
        'quantidade',
        'referencia',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
        ];
    }

    /** @return BelongsTo<Peca, $this> */
    public function peca(): BelongsTo
    {
        return $this->belongsTo(Peca::class);
    }

    /** @return BelongsTo<OrdemServico, $this> */
    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tipoLabel(): string
    {
        return match ($this->tipo) {
            self::TIPO_ENTRADA => __('Supplier entry'),
            self::TIPO_RESERVA => __('Reserved for order'),
            self::TIPO_BAIXA_AUTOMATICA => __('Automatic deduction'),
            self::TIPO_AJUSTE => __('Manual adjustment'),
            default => $this->tipo,
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $loja_id
 * @property int $ordem_servico_id
 * @property int|null $parcela_id
 * @property string $tipo
 * @property string|null $numero_recibo
 * @property string $forma
 * @property int $valor_centavos
 * @property Carbon $recebido_em
 * @property string|null $observacao
 * @property int|null $created_by
 * @property Carbon|null $cancelado_em
 * @property int|null $cancelado_por
 * @property string|null $motivo_cancelamento
 * @property int|null $recibo_total_centavos
 * @property int|null $recibo_pago_centavos
 * @property int|null $recibo_saldo_centavos
 * @property string|null $rotulo_parcela
 */
class Pagamento extends Model
{
    use HasFactory;

    public const TIPO_A_VISTA = 'a_vista';

    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_PARCELA = 'parcela';

    public const TIPO_RESTO = 'resto';

    public const TIPO_PARCIAL = 'parcial';

    /** @var array<string, string> */
    public const FORMAS = [
        'pix' => 'Pix',
        'dinheiro' => 'Cash',
        'cartao_debito' => 'Debit card',
        'cartao_credito' => 'Credit card',
        'transferencia' => 'Bank transfer',
        'outro' => 'Other',
    ];

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'ordem_servico_id',
        'parcela_id',
        'tipo',
        'numero_recibo',
        'forma',
        'valor_centavos',
        'recebido_em',
        'observacao',
        'created_by',
        'cancelado_em',
        'cancelado_por',
        'motivo_cancelamento',
        'recibo_total_centavos',
        'recibo_pago_centavos',
        'recibo_saldo_centavos',
        'rotulo_parcela',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valor_centavos' => 'integer',
            'recebido_em' => 'date',
            'cancelado_em' => 'datetime',
            'recibo_total_centavos' => 'integer',
            'recibo_pago_centavos' => 'integer',
            'recibo_saldo_centavos' => 'integer',
        ];
    }

    /** @return BelongsTo<Loja, $this> */
    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** @return BelongsTo<OrdemServico, $this> */
    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** @return BelongsTo<Parcela, $this> */
    public function parcela(): BelongsTo
    {
        return $this->belongsTo(Parcela::class);
    }

    /** @return BelongsTo<User, $this> */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function canceladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelado_por');
    }

    /** @return HasMany<AlocacaoPagamento, $this> */
    public function alocacoes(): HasMany
    {
        return $this->hasMany(AlocacaoPagamento::class);
    }

    public function estaCancelado(): bool
    {
        return $this->cancelado_em !== null;
    }

    public function formaLabel(): string
    {
        return isset(self::FORMAS[$this->forma]) ? __(self::FORMAS[$this->forma]) : ucfirst(str_replace('_', ' ', $this->forma));
    }

    public function tipoLabel(): string
    {
        return match ($this->tipo) {
            self::TIPO_A_VISTA => __('Paid in full'),
            self::TIPO_ENTRADA => __('Deposit'),
            self::TIPO_PARCELA => __('Instalment'),
            self::TIPO_RESTO => __('Remaining balance'),
            self::TIPO_PARCIAL => __('Partial'),
            default => ucfirst(str_replace('_', ' ', $this->tipo)),
        };
    }

    public function numeroReciboFormatado(): string
    {
        return $this->numero_recibo ?: 'REC-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}

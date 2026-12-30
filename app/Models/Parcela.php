<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $loja_id
 * @property int $ordem_servico_id
 * @property int $numero
 * @property int $total_parcelas
 * @property string $tipo
 * @property int $valor_centavos
 * @property Carbon $vencimento
 * @property string $status
 * @property Carbon|null $pago_em
 * @property Carbon|null $substituida_em
 */
class Parcela extends Model
{
    public const STATUS_PENDENTE = 'pendente';

    public const STATUS_PAGA = 'paga';

    public const TIPO_A_VISTA = 'a_vista';

    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_RESTANTE = 'restante';

    public const TIPO_PARCELA = 'parcela';

    /** Saldo que voltou por estorno de um pagamento feito em parcela de um plano anterior. */
    public const TIPO_REPOSICAO = 'reposicao';

    protected $table = 'parcelas';

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'ordem_servico_id',
        'numero',
        'total_parcelas',
        'tipo',
        'valor_centavos',
        'vencimento',
        'status',
        'pago_em',
        'substituida_em',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'total_parcelas' => 'integer',
            'valor_centavos' => 'integer',
            'vencimento' => 'date',
            'pago_em' => 'date',
            'substituida_em' => 'datetime',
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

    /** @return HasMany<AlocacaoPagamento, $this> */
    public function alocacoes(): HasMany
    {
        return $this->hasMany(AlocacaoPagamento::class);
    }

    /** Soma das alocações de pagamentos não estornados. */
    public function valorPagoCentavos(): int
    {
        $this->loadMissing('alocacoes.pagamento');

        return (int) $this->alocacoes
            ->filter(fn (AlocacaoPagamento $a): bool => ! $a->pagamento->estaCancelado())
            ->sum('valor_centavos');
    }

    public function valorAbertoCentavos(): int
    {
        return max(0, $this->valor_centavos - $this->valorPagoCentavos());
    }

    public function estaPaga(): bool
    {
        return $this->status === self::STATUS_PAGA;
    }

    public function estaVencida(): bool
    {
        if ($this->status !== self::STATUS_PENDENTE) {
            return false;
        }

        return $this->vencimento->isPast() && ! $this->vencimento->isToday();
    }

    public function diasAtraso(): int
    {
        if (! $this->estaVencida()) {
            return 0;
        }

        return max(1, (int) $this->vencimento->diffInDays(now()->startOfDay()));
    }

    public function situacaoEfetiva(): string
    {
        if ($this->estaPaga()) {
            return 'paga';
        }

        return $this->estaVencida() ? 'vencida' : 'pendente';
    }

    public function situacaoLabel(): string
    {
        return match ($this->situacaoEfetiva()) {
            'paga' => __('Settled'),
            'vencida' => __('Overdue'),
            default => __('Pending'),
        };
    }

    public function tipoLabel(): string
    {
        return match ($this->tipo) {
            self::TIPO_A_VISTA => __('Paid in full'),
            self::TIPO_ENTRADA => __('Deposit (50%)'),
            self::TIPO_RESTANTE => __('Remaining balance'),
            self::TIPO_PARCELA => __('Instalment :number', ['number' => $this->rotuloCurto()]),
            self::TIPO_REPOSICAO => __('Refund replacement :number', ['number' => $this->rotuloCurto()]),
            default => ucfirst($this->tipo),
        };
    }

    public function rotuloCurto(): string
    {
        return "{$this->numero}/{$this->total_parcelas}";
    }
}

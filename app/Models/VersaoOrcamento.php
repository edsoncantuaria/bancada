<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ordem_servico_id
 * @property int $numero_versao
 * @property string $status
 * @property int $subtotal_centavos
 * @property string|null $desconto_tipo
 * @property int $desconto_valor
 * @property int $total_centavos
 * @property int|null $garantia_dias
 * @property int|null $prazo_entrega_dias
 * @property string|null $observacoes
 * @property string|null $token_publico
 * @property Carbon|null $token_expira_em
 * @property Carbon|null $enviado_em
 * @property Carbon|null $decidido_em
 * @property int|null $decidido_por
 * @property string|null $decidido_ip
 * @property string|null $decidido_user_agent
 */
class VersaoOrcamento extends Model
{
    use HasFactory;

    public const STATUS_RASCUNHO = 'rascunho';

    public const STATUS_ENVIADO = 'enviado';

    public const STATUS_APROVADO = 'aprovado';

    public const STATUS_RECUSADO = 'recusado';

    public const STATUS_INVALIDADO = 'invalidado';

    protected $table = 'versoes_orcamento';

    /** @var list<string> */
    protected $fillable = [
        'ordem_servico_id',
        'numero_versao',
        'status',
        'subtotal_centavos',
        'desconto_tipo',
        'desconto_valor',
        'total_centavos',
        'garantia_dias',
        'prazo_entrega_dias',
        'observacoes',
        'token_publico',
        'token_publico_cifrado',
        'token_expira_em',
        'enviado_em',
        'decidido_em',
        'decidido_por',
        'decidido_ip',
        'decidido_user_agent',
    ];

    /** @var list<string> */
    protected $hidden = ['token_publico', 'token_publico_cifrado'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'numero_versao' => 'integer',
            'subtotal_centavos' => 'integer',
            'desconto_valor' => 'integer',
            'total_centavos' => 'integer',
            'garantia_dias' => 'integer',
            'prazo_entrega_dias' => 'integer',
            'token_publico_cifrado' => 'encrypted',
            'token_expira_em' => 'datetime',
            'enviado_em' => 'datetime',
            'decidido_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<OrdemServico, $this> */
    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** @return HasMany<ItemOrcamento, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(ItemOrcamento::class);
    }

    public function linkPublico(): ?string
    {
        $token = $this->token_publico_cifrado;

        return $token === null ? null : route('orcamento.publico', ['token' => $token, 'lang' => app()->getLocale()]);
    }

    public function vigente(): bool
    {
        return $this->status === self::STATUS_ENVIADO && $this->token_publico !== null;
    }

    public function decidida(): bool
    {
        return in_array($this->status, [self::STATUS_APROVADO, self::STATUS_RECUSADO], true);
    }

    public function tokenExpirado(): bool
    {
        return $this->token_expira_em !== null && $this->token_expira_em->isPast();
    }
}

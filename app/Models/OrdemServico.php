<?php

namespace App\Models;

use App\Domain\OS\StatusOS;
use App\Support\LinkAssinado;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property array<string, bool>|null $checklist_estado
 * @property array<string, bool>|null $checklist_saida
 * @property Carbon|null $prazo_estimado
 * @property Carbon|null $entregue_em
 * @property Carbon|null $token_acompanhamento_expira_em
 */
class OrdemServico extends Model
{
    use HasFactory;

    /** @var array<string, string> */
    public const CHECKLIST_SAIDA_OPCOES = [
        'liga_normal' => 'Powers on and boots without faults',
        'tela_touch' => 'Display, brightness and touch checked',
        'carga_ok' => 'Charging and power draw stable',
        'audio_mic' => 'Audio, speaker and microphone OK',
        'sensores_camera' => 'Cameras, Wi-Fi and sensors OK',
        'limpeza_lacre' => 'Final cleaning and warranty seal',
    ];

    /** @var array<string, string> */
    public const CHECKLIST_ENTRADA_OPCOES = [
        'tela_trincada' => 'Cracked screen',
        'riscos' => 'Scratches on the case',
        'oxidacao' => 'Signs of corrosion or liquid',
        'nao_liga' => 'Does not power on',
        'lacre_violado' => 'Broken seal',
        'sem_bateria' => 'No battery',
        'sem_carregador' => 'No charger',
    ];

    protected $table = 'ordens_servico';

    protected static function booted(): void
    {
        static::creating(function (OrdemServico $os): void {
            if (empty($os->token_acompanhamento)) {
                $os->emitirLinkAcompanhamento();
            }
        });
    }

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'cliente_id',
        'tecnico_id',
        'numero',
        'token_acompanhamento',
        'token_acompanhamento_cifrado',
        'token_acompanhamento_expira_em',
        'status',
        'prioridade',
        'defeito_relatado',
        'diagnostico_tecnico',
        'checklist_estado',
        'checklist_saida',
        'informou_senha',
        'prazo_estimado',
        'observacoes_internas',
        'laudo_tecnico',
        'mensagem_ao_cliente',
        'garantia_dias',
        'motivo_cancelamento',
        'entregue_em',
        'forma_pagamento',
        'valor_recebido_centavos',
        'plano_pagamento',
        'plano_parcelas',
        'os_original_id',
    ];

    /** @var list<string> */
    protected $hidden = ['token_acompanhamento', 'token_acompanhamento_cifrado', 'pin_confirmacao'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'token_acompanhamento_cifrado' => 'encrypted',
            'token_acompanhamento_expira_em' => 'datetime',
            'pin_confirmacao' => 'encrypted',
            'numero' => 'integer',
            'checklist_estado' => 'array',
            'checklist_saida' => 'array',
            'informou_senha' => 'boolean',
            'prazo_estimado' => 'date',
            'garantia_dias' => 'integer',
            'entregue_em' => 'datetime',
            'valor_recebido_centavos' => 'integer',
            'plano_parcelas' => 'integer',
        ];
    }

    /** @return BelongsTo<Loja, $this> */
    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<User, $this> */
    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    /** @return HasOne<Aparelho, $this> */
    public function aparelho(): HasOne
    {
        return $this->hasOne(Aparelho::class);
    }

    /** @return HasMany<FotoOS, $this> */
    public function fotos(): HasMany
    {
        return $this->hasMany(FotoOS::class);
    }

    /** @return HasMany<VersaoOrcamento, $this> */
    public function versoesOrcamento(): HasMany
    {
        return $this->hasMany(VersaoOrcamento::class);
    }

    /** @return HasMany<EventoOS, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(EventoOS::class);
    }

    /** @return HasMany<Pagamento, $this> */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class);
    }

    /**
     * Parcelas do plano atual.
     *
     * @return HasMany<Parcela, $this>
     */
    public function parcelas(): HasMany
    {
        return $this->todasParcelas()->whereNull('substituida_em');
    }

    /**
     * Inclui as de planos refeitos ou cancelados (preservadas para os recibos).
     *
     * @return HasMany<Parcela, $this>
     */
    public function todasParcelas(): HasMany
    {
        return $this->hasMany(Parcela::class)->orderBy('numero')->orderBy('id');
    }

    /** @return BelongsTo<OrdemServico, $this> */
    public function osOriginal(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class, 'os_original_id');
    }

    /** @return HasMany<OrdemServico, $this> */
    public function reaberturasGarantia(): HasMany
    {
        return $this->hasMany(OrdemServico::class, 'os_original_id');
    }

    /** Gera um novo link de acompanhamento (30 dias); o anterior deixa de abrir. */
    public function emitirLinkAcompanhamento(): void
    {
        $token = LinkAssinado::gerar(LinkAssinado::ACOMPANHAMENTO);
        $this->token_acompanhamento = LinkAssinado::hash($token);
        $this->token_acompanhamento_cifrado = $token;
        $this->token_acompanhamento_expira_em = now()->addDays(30);
    }

    public function linkAcompanhamento(): ?string
    {
        $token = $this->token_acompanhamento_cifrado;
        if ($token === null || $this->token_acompanhamento_expira_em?->isPast()) {
            return null;
        }

        return route('acompanhamento.publico', ['token' => $token, 'lang' => app()->getLocale()]);
    }

    /** PIN de 6 dígitos para clientes sem telefone nem documento. */
    public function pinConfirmacao(): string
    {
        if ($this->pin_confirmacao === null) {
            $this->pin_confirmacao = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $this->saveQuietly();
        }

        return (string) $this->pin_confirmacao;
    }

    public function numeroFormatado(): string
    {
        return 'OS-'.str_pad((string) $this->numero, 4, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return StatusOS::label($this->status);
    }

    public function statusCor(): string
    {
        return StatusOS::cor($this->status);
    }

    public function diasNaBancada(?CarbonInterface $ate = null): int
    {
        $fim = $this->entregue_em ?? $ate ?? now();

        return (int) $this->created_at->diffInDays($fim);
    }

    public function versaoVigente(): ?VersaoOrcamento
    {
        /** @var VersaoOrcamento|null $versao */
        $versao = $this->versoesOrcamento()
            ->where('status', VersaoOrcamento::STATUS_ENVIADO)
            ->orderByDesc('numero_versao')
            ->first();

        return $versao;
    }

    public function ultimaVersaoOrcamento(): ?VersaoOrcamento
    {
        if ($this->relationLoaded('versoesOrcamento')) {
            /** @var VersaoOrcamento|null $versao */
            $versao = $this->versoesOrcamento->sortByDesc('numero_versao')->first();

            return $versao;
        }

        /** @var VersaoOrcamento|null $versao */
        $versao = $this->versoesOrcamento()->orderByDesc('numero_versao')->first();

        return $versao;
    }

    public function orcamentoAprovado(): ?VersaoOrcamento
    {
        if ($this->relationLoaded('versoesOrcamento')) {
            /** @var VersaoOrcamento|null $versao */
            $versao = $this->versoesOrcamento
                ->where('status', VersaoOrcamento::STATUS_APROVADO)
                ->sortByDesc('numero_versao')
                ->first();

            return $versao;
        }

        /** @var VersaoOrcamento|null $versao */
        $versao = $this->versoesOrcamento()
            ->where('status', VersaoOrcamento::STATUS_APROVADO)
            ->orderByDesc('numero_versao')
            ->first();

        return $versao;
    }

    public function totalAPagarCentavos(): int
    {
        if (in_array($this->status, [StatusOS::RECUSADO, StatusOS::CANCELADO], true)) {
            return 0;
        }

        $aprovado = $this->orcamentoAprovado();

        return $aprovado !== null ? (int) $aprovado->total_centavos : 0;
    }

    public function totalPagoCentavos(): int
    {
        if ($this->relationLoaded('pagamentos')) {
            return (int) $this->pagamentos
                ->filter(fn (Pagamento $p): bool => ! $p->estaCancelado())
                ->sum('valor_centavos');
        }

        return (int) $this->pagamentos()->whereNull('cancelado_em')->sum('valor_centavos');
    }

    public function saldoRestanteCentavos(): int
    {
        // OS entregue é sempre quitada (a entrega só é aceita com saldo zero; legados idem).
        if ($this->status === StatusOS::ENTREGUE) {
            return 0;
        }

        return max(0, $this->totalAPagarCentavos() - $this->totalPagoCentavos());
    }

    public function podeEditarDados(): bool
    {
        return in_array($this->status, [
            StatusOS::RECEBIDO,
            StatusOS::EM_DIAGNOSTICO,
            StatusOS::AGUARDANDO_APROVACAO,
        ], true);
    }

    public function laudoTravado(): bool
    {
        return in_array($this->status, [StatusOS::PRONTO, StatusOS::ENTREGUE, StatusOS::CANCELADO], true);
    }

    public function podeOrcar(): bool
    {
        return in_array($this->status, [
            StatusOS::RECEBIDO,
            StatusOS::EM_DIAGNOSTICO,
            StatusOS::AGUARDANDO_APROVACAO,
        ], true);
    }

    public function checklistSaidaCompleto(): bool
    {
        $estado = $this->checklist_saida ?? [];
        foreach (array_keys(self::CHECKLIST_SAIDA_OPCOES) as $chave) {
            if (empty($estado[$chave])) {
                return false;
            }
        }

        return true;
    }

    public function checklistSaidaContagem(): int
    {
        $estado = $this->checklist_saida ?? [];
        $count = 0;
        foreach (array_keys(self::CHECKLIST_SAIDA_OPCOES) as $chave) {
            if (! empty($estado[$chave])) {
                $count++;
            }
        }

        return $count;
    }

    public function estaAtrasada(): bool
    {
        if ($this->prazo_estimado === null) {
            return false;
        }
        if (in_array($this->status, [StatusOS::ENTREGUE, StatusOS::CANCELADO, StatusOS::RECUSADO], true)) {
            return false;
        }

        return $this->prazo_estimado->isPast() && ! $this->prazo_estimado->isToday();
    }
}

<?php

namespace App\Models;

use App\Domain\OS\StatusOS;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property array<string, bool>|null $checklist_estado
 * @property array<string, bool>|null $checklist_saida
 * @property Carbon|null $prazo_estimado
 * @property Carbon|null $entregue_em
 */
class OrdemServico extends Model
{
    use HasFactory;

    /** @var array<string, string> */
    public const CHECKLIST_SAIDA_OPCOES = [
        'liga_normal' => 'Liga e inicializa sem falhas',
        'tela_touch' => 'Display, brilho e toque conferidos',
        'carga_ok' => 'Carga e consumo na fonte estáveis',
        'audio_mic' => 'Áudio, alto-falante e microfone ok',
        'sensores_camera' => 'Câmeras, Wi-Fi e sensores ok',
        'limpeza_lacre' => 'Limpeza final e lacre de garantia',
    ];

    protected $table = 'ordens_servico';

    protected static function booted(): void
    {
        static::creating(function (OrdemServico $os): void {
            if (empty($os->token_acompanhamento)) {
                $os->token_acompanhamento = Str::random(32);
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
        'status',
        'prioridade',
        'defeito_relatado',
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
        'os_original_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'checklist_estado' => 'array',
            'checklist_saida' => 'array',
            'informou_senha' => 'boolean',
            'prazo_estimado' => 'date',
            'garantia_dias' => 'integer',
            'entregue_em' => 'datetime',
            'valor_recebido_centavos' => 'integer',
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
        /** @var VersaoOrcamento|null $versao */
        $versao = $this->versoesOrcamento()->orderByDesc('numero_versao')->first();

        return $versao;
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

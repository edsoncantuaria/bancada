<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EventoOS extends Model
{
    use HasFactory;

    protected $table = 'eventos_os';

    /** @var list<string> */
    protected $fillable = [
        'ordem_servico_id',
        'usuario_id',
        'de_status',
        'para_status',
        'nota',
        'metadata',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<OrdemServico, $this> */
    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** Registro de pagamento ou plano: o técnico não vê. Cobre as notas gravadas em cada idioma. */
    public function ehFinanceiro(): bool
    {
        return Str::startsWith((string) $this->nota, ['Payment ', 'Pagamento ', 'Plano de pagamento', 'Pago ', 'Plan de pago']);
    }
}

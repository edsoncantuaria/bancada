<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoOS extends Model
{
    use HasFactory;

    protected $table = 'fotos_os';

    /** @var list<string> */
    protected $fillable = [
        'ordem_servico_id',
        'caminho',
        'nome_original',
        'mime_type',
        'tamanho_bytes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tamanho_bytes' => 'integer',
        ];
    }

    /** @return BelongsTo<OrdemServico, $this> */
    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }
}

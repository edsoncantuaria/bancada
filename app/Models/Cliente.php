<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'loja_id',
        'nome',
        'cpf_cnpj',
        'whatsapp',
        'email',
    ];

    /** @return BelongsTo<Loja, $this> */
    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** @return HasMany<OrdemServico, $this> */
    public function ordensServico(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }

    public function whatsappSomenteDigitos(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->whatsapp);

        return $digits !== '' ? $digits : null;
    }
}

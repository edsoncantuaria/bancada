<?php

return [
    // Tentativas por minuto em login, registro, recuperação de senha e aprovação pública.
    // Apenas a suíte Playwright sobe o servidor com BANCADA_RATE_LIMIT alto.
    'rate_limit_per_minute' => (int) env('BANCADA_RATE_LIMIT', 5),

    // Consulta pública de CNPJ (dados da Receita Federal). Sobrescreva para apontar a um espelho.
    'cnpj_api_url' => env('BANCADA_CNPJ_API_URL', 'https://brasilapi.com.br/api/cnpj/v1'),

    // Limites de upload de fotos da OS.
    'foto_max_kb' => 2048,
    'foto_max_por_os' => 4,
];

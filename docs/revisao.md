# Revisão técnica

Data da revisão: 2026-05-07

## Números reais (verificados nesta revisão)

- PHPUnit: **78 testes**, **198 asserções**, passando (`php artisan test`).
- Pint: passando (`vendor/bin/pint --test`).
- Larastan: **nível 5**, **0 erros** (`vendor/bin/phpstan analyse --memory-limit=1G`).
- Playwright: **2 testes** passando (fluxo completo + varredura de telas em 1440/768/360 com axe e checagem de overflow horizontal). Porta 18050, banco isolado `database/e2e.sqlite`, `BANCADA_RATE_LIMIT=1000` apenas no ambiente de e2e.
- Build de assets: passando (`npm run build`).

## Cobertura do que a especificação pede

- Máquina de estados: classe de domínio pura (`App\Domain\OS\StatusOS`) com testes de todas as transições válidas e inválidas.
- Numeração: sequencial por loja (`NumeroOSService`) com transação e `lockForUpdate`; teste de sequência por loja.
- Orçamento: cálculo no servidor (`CalculadoraOrcamento`) com desconto por valor/percentual e arredondamento; testes unitários.
- Versionamento: nova versão invalida link/versão vigente anterior; token público aleatório; testes de token errado, expirado, versão antiga e já decidido.
- Upload: rota autenticada, limite de tamanho, validação por assinatura (JPEG/PNG/WEBP), armazenamento em disco local fora de `public/`.
- Autorização: policies por loja; teste IDOR cobrindo OS, fotos, orçamento, documentos, cliente e exportação em lote.
- Papéis: dono/atendente/técnico com testes de permissão.
- CNPJ: consulta com `Http::fake` cobrindo sucesso, 404, 503 e cache.
- PDFs: entrada, orçamento, entrega e etiqueta com QR; teste de geração com conteúdo PDF.
- Relatórios/CSV: números conferidos em teste (receita, ticket médio, taxa de aprovação, tempo médio por técnico) e CSV com BOM UTF-8 e `;`.

## Nota honesta

- A UI segue a direção do `design/design-system.md` (cores, tipografia, ficha, stamps, quadro), mas ainda é uma primeira passagem. As telas principais estão funcionais e consistentes; telas secundárias (alguns formulários e detalhes) podem receber refinamento visual.
- O modal de confirmação é acessível (role `alertdialog`, foco inicial, Esc fecha, confirmação explícita), porém não implementa focus trap completo.
- O tema escuro existe por `prefers-color-scheme`; não há chave manual de alternância.
- A suíte e2e cobre o fluxo principal pedido e uma varredura de acessibilidade/overflow nas telas principais. Ela não cobre todos os casos de borda da interface.
- A exportação de etiquetas em lote exige seleção de IDs por query string; a interface de seleção em lote ainda é simples.
- O Dockerfile foi criado, mas não foi construído/validado em container nesta revisão.
- Não há emissão fiscal, cobrança online nem integração com ERP (por especificação).

<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="Landing: chamada e botão de cadastro sobre a foto de uma bancada de conserto" width="760">
</p>

<h1 align="center">Bancada</h1>

<p align="center">
  Ordens de serviço para assistência técnica: da entrada do aparelho à entrega com termo e garantia.<br>
  <a href="#início-rápido">Início rápido</a> · <a href="docs/decisions.md">Decisões</a> · <a href="docs/revisao.md">Revisão honesta</a> · <a href="SECURITY.md">Segurança</a>
</p>

<p align="center"><a href="README.md">English</a> · <b>Português</b> · <a href="README.es.md">Español</a></p>

> [!IMPORTANT]
> Demonstração com dados fictícios. A Bancada não emite nota fiscal, não cobra online e não integra com ERP. As credenciais de teste vivem só no seeder.

<p align="center"><img src="docs/assets/preview.gif" alt="Etiqueta de custódia alternando entre entrada, orçamento e entrega" width="760"></p>

## O que é

Uma aplicação web em inglês (padrão), português e espanhol para assistência técnica de celular, informática, eletrodomésticos e oficinas leves. Identidade visual: marinho e âmbar, etiqueta de custódia como assinatura da landing, Zilla Slab, Hanken Grotesk e Fragment Mono embutidas e ícones Fluent. A foto da landing vem da [Pexels](https://www.pexels.com/photo/close-up-of-technician-repairing-electronics-with-soldering-iron-38264269/). Cada aparelho vira uma ordem de serviço que passa pelas etapas do conserto; o cliente confirma a identidade num link assinado e aprova o orçamento pelo celular; a entrega gera termo de garantia com laudo, recibos e etiqueta com QR. Os pagamentos são registrados à mão no balcão: planos (à vista, entrada de 50% + restante na entrega ou 2–12x sem juros), baixa por parcela com vencimento, pagamento parcial com saldo visível, recibo PDF por pagamento, estorno com motivo obrigatório e painel "a receber" — sem gateway online.

## O que não é

- Não emite nota fiscal nem conversa com prefeitura ou SEFAZ.
- Não cobra online: entrada, parcelas e recibos são registrados à mão, sem gateway.
- Não guarda a senha ou o padrão do aparelho do cliente: só registra se foi informado.
- Não integra com ERP. Veja [LEGAL.md](LEGAL.md).

## Funcionalidades

- Loja, equipe (dono, atendente, técnico) e clientes com histórico agrupado por IMEI/série; abertura de OS em 4 passos com checklist de entrada e até 4 fotos.
- Painel "Hoje na assistência" com as etapas do conserto, exceções acionáveis (urgentes, atrasadas, prontas, peças em alerta) e valores a receber.
- Quadro por etapa com filtros e ação acessível "Mover para...".
- Máquina de estados com linha do tempo (quem, quando, de/para, nota) e trava de checklist de saída (6 testes finais) + laudo técnico antes de marcar "Pronto".
- Diagnóstico técnico registrado na ficha (com selo PENDENTE/REGISTRADO e nota na linha do tempo); o orçamento só segue ao cliente com o diagnóstico preenchido.
- Estoque de peças (`/pecas`): saldo, mínimo, alerta de falta, reserva vinculada à OS e baixa automática ao concluir o conserto.
- Orçamento por itens, desconto e versões; link público de aprovação com registro da decisão.
- Pagamento completo na ordem de serviço: plano à vista, entrada de 50% + restante na entrega ou parcelado em 2–12x sem juros (a soma fecha exatamente com o total, com ajuste de centavos na última parcela); pagamento parcial a qualquer momento com saldo sempre visível (Total · Pago · Falta); baixa por parcela com vencimento (vencida sinalizada com palavra e selo, mais "Cobrar no WhatsApp"); entrega liberada somente com saldo zero (o restante é recebido no mesmo passo da confirmação); recibo PDF por pagamento com número, parcela x/y e saldo após o pagamento; estorno com motivo obrigatório que restaura as parcelas e marca o recibo como CANCELADO (nunca apaga); e "A receber" (pendente, vencido e a vencer em 7 dias) no painel e nos relatórios.
- Acompanhamento público ao vivo (`/acompanhar/{token}`) sem expor notas internas.
- PDFs: comprovante de entrada, orçamento, termo de entrega com laudo, garantia e lista de pagamentos, recibo por pagamento, etiqueta 60x40 com QR e lote A4.
- Relatórios do dono: OS por etapa, tempo médio por técnico, receita por forma, ticket médio, taxa de aprovação, peças/serviços mais usados, a receber, CSV (`UTF-8 BOM ;`).
- PWA instalável (o service worker só guarda ativos estáticos) e tema claro/escuro persistente.

<p align="center"><img src="docs/screenshots/os-pagamentos.png" alt="Ficha da OS-0013 com a seção Pagamentos: plano entrada 50% com a entrada paga, restante pendente com baixa por parcela, recibo REC-0004 e linha do tempo auditável" width="760"></p>

## Capturas de tela

| Quadro de etapas | Detalhe da OS |
| --- | --- |
| <img src="docs/screenshots/quadro.png" alt="Quadro de etapas com colunas por etapa do conserto, filtros e ação acessível de mover" width="560"> | <img src="docs/screenshots/detalhe.png" alt="Detalhe da ordem de serviço com diagnóstico, orçamento, fotos e linha do tempo" width="560"> |

| Relatórios | Aprovação pública (360px) |
| --- | --- |
| <img src="docs/screenshots/relatorios.png" alt="Relatórios do dono com OS por etapa, tempo médio, receita e taxa de aprovação" width="560"> | <img src="docs/screenshots/aprovacao-mobile.png" alt="Página pública de aprovação de orçamento em tela de celular" width="220"> |

## Início rápido

Requisitos: PHP 8.3+ (o CI roda PHP 8.5), Composer, Node.js 24 e SQLite. O app móvel também precisa de Flutter estável e Android SDK.

```bash
composer setup                 # dependências, .env, chave, migrações e assets
php artisan db:seed --class=DemoSeeder
composer dev                   # abre http://localhost:8000
```

Usuários de demonstração (senha `senha-demo-1234`, definidos em `database/seeders/DemoSeeder.php`): `dono@bancada.local`, `atendente@bancada.local` e `tecnico@bancada.local`.

Saída esperada de `composer check` (formatação, análise estática e testes):

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":177,"passed":177,"assertions":2327,...}
```

## Aplicativo móvel (Flutter)

`mobile/` é o cliente Android: login, lista de ordens de serviço, detalhe com o trilho das 7 estações, avanço de etapa, fotos (câmera ou galeria), abertura de OS e mensagem de WhatsApp pronta para copiar, em inglês (padrão), português e espanhol. Conversa com a API `/api/v1` (token Bearer, com hash no banco, expiração de 30 dias, revogado no logout) e tem modo de demonstração offline com 5 OS fictícias da "Assistência Horizonte". A entrega continua na ficha web, porque exige o recebimento do saldo. O estado usa Riverpod e os textos usam `gen-l10n` (`lib/l10n/app_en.arb` é o template). As rotas da API ficam em `routes/api.php`. Veja [mobile/README.md](mobile/README.md).

## O que valida

- **Máquina de estados**: toda transição válida e inválida é testada.
- **Ciclo completo no navegador**: OS criada → diagnóstico registrado → orçamento → aprovação pelo link público → entrada de 50% → conserto com trava de checklist/laudo → pronto → restante recebido na entrega com recibo PDF conferido → reabertura por garantia em nova OS; e o ramo recusado (orçamento recusado → pronto → entrega com R$ 0,00), em claro/escuro, 390/768/1024/1280/1440, com axe, sem erro de console e sem overflow.
- **Orçamento**: total sempre calculado no servidor (itens, desconto em valor e em %); alterar um orçamento enviado invalida o link e a aprovação anteriores.
- **Pagamento**: plano fecha com o total (centavos ajustados na última parcela), pagamento acima do saldo é bloqueado, entrega com saldo pendente é bloqueada, estorno restaura as parcelas abatidas e o recibo PDF traz parcela e saldo após o pagamento.
- **Acesso por loja**: teste de IDOR em toda rota autenticada; fotos só por rota autenticada.
- **Link público**: token errado, expirado, versão antiga e decisão já tomada.
- **Interface**: axe com `color-contrast` ligado nas telas e na landing, teste de contraste calculado em todo botão e link, sem rolagem horizontal em 360, 768 e 1440, tema claro e escuro.
- **Landing**: movimento reduzido, conteúdo visível sem JavaScript, etiqueta de custódia por clique e teclado, links internos, metadados Open Graph.

## Como testar

```bash
composer check        # Pint, Larastan nível 5 e PHPUnit (o mesmo comando do CI)
npm run test:e2e      # Playwright + axe contra o app buildado (porta 18050, banco isolado)
npm run screenshots   # regenera docs/screenshots, o hero e o preview.gif
cd mobile && flutter analyze && flutter test   # app móvel
```

## Stack

PHP 8.3+ (o CI roda 8.5) e Laravel 13, SQLite, Blade + Alpine.js + Tailwind CSS 4 (Vite), DomPDF e QR em SVG, PHPUnit, Larastan, Pint, Playwright e axe-core. O cliente móvel usa Flutter, Riverpod e `gen-l10n`.

## Configuração

| Variável | Para quê |
| --- | --- |
| `APP_KEY` | Chave de criptografia da aplicação (gerada pelo `composer setup`) |
| `APP_URL` | URL pública da aplicação (`.env.example` usa `http://localhost:8000`) |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | Idioma e idioma de reserva (padrão `en`; quem visita alterna entre EN, PT e ES) |
| `DB_CONNECTION` | Driver do banco (`sqlite` por padrão) |
| `MAIL_MAILER` e `MAIL_*` | E-mails enviados (convites de equipe e recuperação de senha); `.env.example` usa `log` em desenvolvimento |
| `BANCADA_RATE_LIMIT` | Tentativas por minuto em login, cadastro, recuperação de senha e aprovação pública (padrão 5; a suíte e2e usa 1000) |
| `BANCADA_CNPJ_API_URL` | Endpoint de consulta de CNPJ (padrão `https://brasilapi.com.br/api/cnpj/v1`) |

Nenhum serviço externo é obrigatório: o `.env.example` já vem configurado para SQLite e e-mail em log.

## Docker

**Atualização:** rode `php artisan migrate --force` no banco de produção. A migração aditiva `database/migrations/2026_12_30_000001_links_publicos_assinados.php` converte os links de orçamento, acompanhamento de ordens de serviço e convites para links assinados e guarda os hashes dos tokens. **Os links enviados antes desta migração deixam de funcionar**; envie novos links aos clientes. Mantenha a mesma `APP_KEY`. Para usar inglês como idioma padrão, defina `APP_LOCALE=en` e `APP_FALLBACK_LOCALE=en`.

O `Dockerfile` monta uma imagem `php:8.3-cli` com as extensões SQLite, GD e ZIP, roda `composer install` e as migrações no build e serve com `php artisan serve` na porta 8000. O build e a execução em contêiner não tinham sido validados na revisão honesta; veja [docs/revisao.md](docs/revisao.md).

## Documentação

[Decisões](docs/decisions.md) · [Revisão honesta](docs/revisao.md) · [Especificação](docs/ESPECIFICACAO.md) · [Contribuindo](CONTRIBUTING.md) · [Segurança](SECURITY.md) · [Aviso legal](LEGAL.md) · [App móvel](mobile/README.md)

Os documentos em `docs/` e `mobile/README.md` estão em português.

## Licença

MIT. Veja [LICENSE](LICENSE).

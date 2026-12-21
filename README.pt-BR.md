<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="Landing: chamada, foto real de placa de celular e as etapas do conserto" width="760">
</p>

<h1 align="center">Bancada</h1>

<p align="center">
  Ordens de serviço para assistência técnica: da entrada do aparelho à entrega com termo e garantia.<br>
  <a href="#início-rápido">Início rápido</a> · <a href="docs/decisions.md">Decisões</a> · <a href="docs/revisao.md">Revisão honesta</a> · <a href="SECURITY.md">Segurança</a>
</p>

<p align="center"><a href="README.md">English</a> · <b>Português</b></p>

> [!IMPORTANT]
> Demonstração com dados fictícios. A Bancada não emite nota fiscal, não cobra online e não integra com ERP. As credenciais de teste vivem só no seeder.

<p align="center"><img src="docs/assets/preview.gif" alt="Etapas do conserto acendendo em sequência, de Recebido até Entregue" width="760"></p>

## O que é

Uma aplicação web em português para assistência técnica de celular, informática, eletrodomésticos e oficinas leves. Identidade visual: quadro de etapas do balcão — fundo cinza frio (`#EAECEF`), faixa superior clara (o quadro ganha a largura), cobalto contido (`#1D4ED8`) na ação primária e na etapa atual e tipografia auto-hospedada Titillium Web. O hero da landing é foto real de placa de celular (Raimond Spekking, CC BY-SA 4.0, via Wikimedia Commons, embutida em `public/images/placa-celular.jpg`). Cada aparelho vira uma ordem de serviço que anda por etapas; o cliente aprova o orçamento por um link no celular; a entrega sai com termo, garantia e etiqueta com QR.

## O que não é

- Não emite nota fiscal nem conversa com prefeitura ou SEFAZ.
- Não cobra online: entrada, parcelas e recibos são registrados à mão, sem gateway.
- Não guarda a senha ou o padrão do aparelho do cliente: só registra se foi informado.
- Não integra com ERP.

## Início rápido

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
{"tool":"phpunit","result":"passed","tests":159,"passed":159,"assertions":659,...}
```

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

## O que valida

- **Máquina de estados**: toda transição válida e inválida é testada; a landing mostra a contagem de transições lida do próprio código.
- **Ciclo completo no navegador**: OS criada → diagnóstico registrado → orçamento → aprovação pelo link público → entrada de 50% → conserto com trava de checklist/laudo → pronto → restante recebido na entrega com recibo PDF conferido → reabertura por garantia em nova OS; e o ramo recusado (orçamento recusado → pronto → entrega com R$ 0,00), em claro/escuro, 360/768/1440, com axe, sem erro de console e sem overflow.
- **Orçamento**: total sempre calculado no servidor (itens, desconto em valor e em %); alterar um orçamento enviado invalida o link e a aprovação anteriores.
- **Pagamento**: plano fecha com o total (centavos ajustados na última parcela), pagamento acima do saldo é bloqueado, entrega com saldo pendente é bloqueada, estorno restaura as parcelas abatidas e o recibo PDF traz parcela e saldo após o pagamento.
- **Acesso por loja**: teste de IDOR em toda rota autenticada; fotos só por rota autenticada.
- **Link público**: token errado, expirado, versão antiga e decisão já tomada.
- **Interface**: axe com `color-contrast` ligado nas telas e na landing, teste de contraste calculado em todo botão e link, sem rolagem horizontal em 360, 768 e 1440, tema claro e escuro.
- **Landing**: movimento reduzido, pausa da animação, contadores que chegam ao valor do código e nunca ficam negativos, links internos, metadados Open Graph.

## Como testar

```bash
composer check        # Pint, Larastan nível 5 e PHPUnit (o mesmo comando do CI)
npm run test:e2e      # Playwright + axe contra o app buildado (porta 18050, banco isolado)
npm run screenshots   # regenera docs/screenshots, o hero e o preview.gif
```

## Stack

PHP 8.5 e Laravel 13, SQLite, Blade + Alpine.js + Tailwind CSS 4 (Vite), DomPDF e QR em SVG, PHPUnit, Larastan, Pint, Playwright e axe-core.

## Documentação

[Decisões](docs/decisions.md) · [Revisão honesta](docs/revisao.md) · [Especificação](docs/ESPECIFICACAO.md) · [Contribuindo](CONTRIBUTING.md) · [Segurança](SECURITY.md) · [Aviso legal](LEGAL.md)

## Licença

MIT. Veja [LICENSE](LICENSE).

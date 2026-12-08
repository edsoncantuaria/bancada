# Progresso

## Estado atual

Rodada de acabamento do pagamento sobre a base v1 "Ficha de oficina": ciclo básico fechado no navegador (incluindo o ramo recusado), pagamento completo (plano, parcelas, recibos, estorno, a receber), seed de demonstração coerente, capturas regeneradas e docs atualizados.

### Contagens reais

- 18 migrations (as últimas: `000003` — diagnóstico, plano, tabela `parcelas` e estorno; `000004` — alocações pagamento↔parcela, recibo congelado, contador de recibo e aprovação de balcão).
- 14 models de domínio (inclui `Parcela`).
- 17 controllers (inclui `PagamentoController`).
- 7 services de domínio/aplicação (`NumeroOSService`, `OrcamentoService`, `TransicaoOSService`, `EstoquePecaService`, `PagamentoService`, `CnpjLookup`).
- 4 classes de domínio puras (`StatusOS`, `CalculadoraOrcamento`, `CalculadoraParcelas`, `Moeda`).
- 4 policies (`OrdemServicoPolicy`, `ClientePolicy`, `LojaPolicy`, `PecaPolicy`).
- 152 testes PHPUnit (596 asserções).
- Suíte Playwright com 23 testes: 17 funcionais (ciclo completo, recusado, balcão, telas/axe/overflow, landing) e 6 de capturas/vitrine.
- 10 capturas em `docs/screenshots/` (nova: `os-pagamentos.png`) + `preview.gif`.

### Entregue nesta rodada

- Diagnóstico técnico na ficha (selo PENDENTE/REGISTRADO, nota na linha do tempo) e trava: o orçamento só segue ao cliente com diagnóstico preenchido.
- Pagamento completo: plano (à vista / entrada 50% + restante / parcelado 2–12x sem juros com soma exata), pagamento parcial com saldo visível (Total · Pago · Falta), baixa por parcela com vencimento, entrega só com saldo zero (restante no mesmo passo), recibo PDF por pagamento, estorno com motivo restaurando as parcelas, "Cobrar no WhatsApp" na vencida e "A receber" (pendente/vencido/a vencer em 7 dias) no painel e nos relatórios.
- E2E do ciclo completo e do ciclo recusado no navegador (claro/escuro, 360/768/1440, axe, 0 erros de console, 0 overflow, `prefers-reduced-motion`).
- Seed demo coerente: OS-0013 (entrada paga + restante pendente) e OS-0014 (parcela vencida) alimentando o "A receber"; OSs entregues com pagamento à vista e recibo.
- Vitrine regenerada (preview.gif, hero, og, telas do app) e capturas antes/depois do pagamento em `/tmp/bancada-pagto-antes|depois/`.

## Pendências

- Validar Dockerfile com build real (continua não construído).
- Sem Lighthouse/SMTP real (por escopo das rodadas anteriores).
- Convite de equipe, remoção de membro, exclusão de foto e link antigo após reenvio seguem com cobertura PHPUnit (não clicados no e2e).

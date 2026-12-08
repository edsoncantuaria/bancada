# Revisão técnica

Data da revisão: 2026-05-07 (rodada de endurecimento)

## Números reais (verificados nesta rodada)

- PHPUnit: **101 testes**, **322 asserções**, passando (`php artisan test`).
- Pint: passando (`vendor/bin/pint --test`).
- Larastan: **nível 5**, **0 erros** (`vendor/bin/phpstan analyse --memory-limit=1G`).
- Build de assets: passando (`npm run build`).
- Playwright: suíte e2e ampliada (fluxo completo + acessibilidade/overflow em viewports 1440/768/360). A execução completa desta rodada foi disparada, mas o encerramento/validação final depende do log da execução atual. Cobertura da suíte inclui: landing, cadastro, login, esqueci/redefinir senha (lendo link do log), onboarding, quadro, lista de OS, nova OS em passos (4 passos), detalhe da OS, aprovação pública (token válido/decidido), 404 e 403. Fluxos ainda não cobertos no e2e: convite aceito por link com papel respeitado, remoção de membro pelo modal, recusa de orçamento + devolução sem conserto, reabertura por garantia, exclusão de foto, link antigo mostrando "orçamento atualizado" após nova versão, OS urgente destacada. Esses fluxos têm cobertura PHPUnit.
- Porta 18050, banco isolado `database/e2e.sqlite`, `BANCADA_RATE_LIMIT=1000` apenas no ambiente de e2e.

## O que foi endurecido nesta rodada

- Valores em R$ nas telas: `white-space: nowrap` + `font-variant-numeric: tabular-nums` (classe `.valor`) e uso de `R$&nbsp;` para evitar quebra entre símbolo e número. Tabela de orçamento reorganizada para mobile (colunas Qtd./Unitário escondidas em telas pequenas e resumo "qtd x unitário" exibido abaixo da descrição).
- Modal de confirmação: focus trap completo (Tab/Shift+Tab circulam dentro, foco inicial no cancelar, Esc fecha, foco devolvido ao elemento que abriu), `role="alertdialog"` com `aria-labelledby`/`aria-describedby`. Teste e2e cobre o trap.
- Detalhe da OS refeito em fichas/seções (resumo, checklist, status, entrega, garantia, fotos, orçamento, documentos, avisar cliente, linha do tempo) com modal de confirmação para remover foto e reabrir garantia.
- Nova OS em passos (4 passos) com indicador de progresso, navegação por passo e validação inline (HTML5 `reportValidity` ao avançar).
- Relatórios com gráfico simples em barras CSS/SVG-like (divs proporcionais) e tabela equivalente para leitores de tela.
- Telas secundárias (clientes, cliente, equipe, configurações, onboarding, lista de OS, auth, convite) alinhadas ao design system.
- Erros 403/404/419/429/500/503 com layout próprio e mensagem clara.
- Link antigo de orçamento não é mais apagado ao invalidar versão: o token permanece e a página pública mostra "Este orçamento foi atualizado" (em vez de 404 genérico). Decisão no link antigo continua bloqueada.
- Testes PHPUnit adicionados: convite (aceite, expirado, já usado, papel respeitado), recusa de orçamento, devolução sem conserto após recusa, reabertura por garantia, remoção de foto, foto servida só por rota autenticada, rate limit só em rota sensível e tráfego comum não limitado, etiqueta PDF, invalidação de link antigo com mensagem "orçamento atualizado", views de erro 403/419/429/500/503, desativação de membro por dono e bloqueio para técnico, orçamento expirado.

## Nota honesta

- O e2e foi ampliado, mas ainda não cobre todos os fluxos extras pedidos na rodada (convite por link no browser, remoção de membro pelo modal no browser, recusa+devolução no browser, reabertura por garantia no browser, exclusão de foto no browser, link antigo após reenvio no browser, destaque visual de OS urgente no browser). A maior parte desses comportamentos está coberta por PHPUnit.
- A cobertura de e2e para 419/429/500/503 é por renderização/asserção PHPUnit das views; 404 e 403 têm cobertura e2e real.
- O modal tem focus trap manual (não usa biblioteca). Cobre botões/links/inputs dentro do diálogo.
- O tema escuro segue `prefers-color-scheme` (sem chave manual).
- O Dockerfile não foi construído/validado em container nesta rodada.
- Sem emissão fiscal, cobrança online ou integração com ERP (por especificação).


## Validação final (revisão externa ao autor da implementação)
- PHPUnit: 102 testes, 323 asserções. Pint e Larastan nível 5 limpos. Playwright: 2 arquivos, todos passando, com axe incluindo `color-contrast`.
- Bug achado nas capturas: o relatório mostrava tempo médio na bancada NEGATIVO (-1,3 dia) porque o seed criava as OS "hoje" mas as entregava no passado. Corrigido no seed e na consulta (nunca abaixo de zero), com teste de regressão.
- Acessibilidade: o checklist de entrada usava "[x]" com aria-hidden, então leitor de tela não sabia o que estava marcado; agora cada item informa "(marcado)" ou "(não marcado)".
- O teste de recuperação de senha dependia do usuário demo e de um log compartilhado, e quebrava com o link sem a query; agora usa usuário próprio, decodifica o e-mail MIME e prova que o link é de uso único.
- Limites que continuam: a suíte e2e do fluxo principal é um teste grande; convite de equipe, remoção de membro, recusa, reabertura por garantia e exclusão de foto estão cobertos no PHPUnit, não no navegador; Dockerfile não foi construído; sem SMTP real; sem Lighthouse. Nota: 8,3.


## Padronização de vitrine (revisão externa)
- Landing nova e própria ("o trilho da bancada"): a ficha anda pelas 7 etapas com pausa acessível, contadores cujos valores são lidos do código (`StatusOS`), revelações ao rolar e movimento reduzido respeitado. Testada em `e2e/landing.spec.ts` (axe com contraste, contraste calculado de todo botão e link nos temas claro e escuro, pausa, movimento reduzido, contadores, links) e em `LandingTest` (PHPUnit).
- Bug real achado pelo teste de contraste no tema escuro: `.btn-primary` usava texto branco sobre fundo `var(--ink)`, que no escuro é claro (todo botão primário do app ficava ilegível em modo escuro); agora usa `var(--surface)`.
- Intermitência corrigida: o axe rodava com transições de cor em andamento e acusava contraste intermediário (falso positivo, 1 em ~4 execuções); o helper agora neutraliza transições antes de medir. Estável em 4 execuções seguidas (11/11).
- Padrão: README.md (EN curto) + README.pt-BR.md (completo) com switcher, quickstart com saída real, "O que valida", "Como testar"; CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, templates, CI (`composer check` + e2e), `docs/decisions.md`, scripts `composer check|format|lint` e `npm run test:e2e|screenshots`, kit de capturas (landing claro/escuro, hero, og 1280x640 e GIF de 7 quadros).
- Gates rodados: `composer check` (Pint, Larastan nível 5, PHPUnit 105 testes, 336 asserções) e Playwright 12/12.
- Limites que continuam: e2e principal ainda é um teste longo; convite de equipe e reabertura por garantia só no PHPUnit; sem SMTP real, sem Lighthouse, sem deploy.


## Rodada de acabamento do pagamento (2026-12-08, opencode-z)

### Números reais verificados

- `composer check`: Pint passando, Larastan nível 5 com **0 erros**, PHPUnit **134 testes / 510 asserções** (3,0 s).
- Playwright: **22/22 testes passando em 2 min 43 s** (1 worker, chromium), incluindo o ciclo completo e o ciclo recusado no navegador com axe (`color-contrast` ligado), claro/escuro, 360/768/1440, 0 erros de console, 0 overflow e `prefers-reduced-motion`.
- Build de assets: passando (`vite build`, 162 ms).
- `medir_codigo.py`: 127 arquivos de produção, 6 acima de 300 linhas, 2 acima de 500 (maior: `resources/views/os/show.blade.php`, 562), **0 escapes de tipo, 0 chamadas de depuração, 0 TODO**.
- Capturas DEPOIS em `/tmp/bancada-pagto-depois/` (12 arquivos: painel claro/escuro, relatórios, fichas OS-0007/0008/0013/0014, mobile 390, recibo e termo PDFs) — todas inspecionadas visualmente; PDFs conferidos por magic bytes `%PDF-` no e2e.

### Bugs reais achados e corrigidos nesta rodada

- "A receber" listava OSs **ENTREGUEs** legadas (ex.: OS-0008 aparecia com "Falta R$ 200,00" no painel): entregue é quitada por definição (a entrega só aceita saldo zero); o serviço agora exclui ENTREGUE e teste de regressão adicionado.
- Botões "Dar baixa" das parcelas ficavam **cortados** na borda direita da tabela em 1440 px: a ação da parcela agora empilha (forma acima, botão abaixo) e a tabela cabe sem rolagem no desktop.
- Link dentro do alerta de garantia não era distinguível sem cor (axe `link-in-text-block`): links em `.alert` ganharam sublinhado e peso.
- Tabelas roláveis (.table-wrap) sem acesso por teclado em telas estreitas (axe `scrollable-region-focusable`): agora ganham `tabindex="0"` via JS apenas quando realmente rolam.
- Seed demo incoerente: OS entregue com banner "Recebido: R$ 325,00" contra total de R$ 200,00 e lista de pagamentos vazia; agora cada OS entregue do demo tem pagamento à vista com recibo e data da entrega, e o termo de entrega lista os pagamentos.

### Limites honestos que continuam

- Estorno e cobrança no WhatsApp têm cobertura PHPUnit e aparecem nas capturas; o clique externo (wa.me) não é navegado no e2e.
- Convite de equipe, remoção de membro, exclusão de foto e link antigo após reenvio continuam cobertos só por PHPUnit.
- Sem Lighthouse, sem SMTP real, Dockerfile não construído (por escopo/decisão das rodadas anteriores).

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

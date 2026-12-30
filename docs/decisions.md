# Decisões e referências

| Referência | O que espelhei | Onde | Divergência |
|---|---|---|---|
| laravel/laravel | Estrutura padrão do framework (app/, routes/, database/, tests/), `composer setup`/`dev`/`test` do esqueleto, Pint e Larastan | `composer.json`, raiz | Acrescentei `composer check` (format:check + lint + test) como porta única do CI |
| laravel/framework (Policies, Form Requests) | Autorização por Policy e validação em Form Request em vez de lógica no controller | `app/Policies`, `app/Http/Requests` | Domínio puro em `app/Domain/OS` (máquina de estados e cálculo do orçamento) fora do Eloquent, para testar sem banco |
| Stitch (protótipo, "papelaria técnica") | Ficha com picote, selos de estado, tipografia técnica | `design/design-system.md`, `resources/css/app.css` | Paleta própria (tapete antiestático verde-acinzentado, cobre, fita) para não repetir outros produtos |

## Escolhas que merecem explicação

- **Identidade atual (30/12/2026)**: marinho e âmbar, Zilla Slab/Hanken Grotesk/Fragment Mono, ícones Fluent e etiqueta de custódia. Substitui o registro de diferenciação visual de 13/12/2026 no fim desta lista.
- **Link público assinado**: o banco guarda só o SHA-256 do token e uma cópia cifrada para a equipe recopiar; nada do cliente aparece antes da confirmação (4 dígitos do WhatsApp ou documento, ou PIN). Trocar `APP_KEY` invalida os links.
- **Idioma**: chaves em inglês em `lang/*.json`; a API móvel fixa pt-BR para não quebrar o contrato do app.

- **PWA em vez de app nativo**: reaproveita o kit de autenticação, modal e PDF já validado e evita builds de Android pesados; o service worker só guarda ativos estáticos.
- **Orçamento versionado com link público**: alterar o orçamento depois de enviado invalida o link e a aprovação anteriores, para o cliente nunca aprovar o que não viu.
- **Pagamento sem gateway, com plano e recibo por pagamento**: a oficina combina à vista, entrada de 50% ou parcelas 2–12x sem juros; a calculadora é domínio puro (`app/Domain/Pagamento/CalculadoraParcelas`) e a soma das parcelas fecha exatamente com o total (centavos na última). Cada pagamento ganha número de recibo por loja e PDF próprio; estorno é registro (nunca apaga) e reabre a parcela, mantendo a linha do tempo auditável. A entrega só aceita saldo zero, então "entregue" significa quitado por definição — é por isso que OSs entregues nunca aparecem no "A receber".
- **Diagnóstico técnico obrigatório antes do orçamento**: o passo 02 não é só um clique; o texto fica na ficha, vira nota na linha do tempo e trava o envio do orçamento (`TransicaoOSService`).
- **Aprovação pelo balcão registra a decisão (B1)**: o cliente também aprova por telefone ou WhatsApp, então "Mover para: Aprovado" continua existindo. A transição exige uma versão enviada, marca-a como aprovada (`decidido_por`), anota na linha do tempo e reserva as peças, tudo em `TransicaoOSService` (mesmo caminho do link público). Conserto sem custo usa orçamento de R$ 0,00. A migração `000004` corrige OSs abertas aprovadas por fora quando há o evento de aprovação e uma versão enviada; OS já entregue não é reescrita.
- **Alocação pagamento↔parcela (A1/A2)**: `alocacoes_pagamento` guarda quanto cada pagamento abateu de cada parcela. O valor previsto nunca muda e o status é derivado dos pagamentos ativos, então o estorno restaura sozinho. Refazer plano ou cancelar a OS não apaga parcelas (`substituida_em`), para o recibo manter "parcela x/y". Se o estorno atinge uma parcela de plano já refeito, nasce uma parcela "Reposição de estorno" para o plano continuar fechando com o saldo.
- **Recibo imutável**: total, pago, saldo e rótulo da parcela são gravados na emissão.
- **Cancelar exige estorno antes (A3)**: OS com pagamento ativo não é cancelada; havendo qualquer pagamento, a seção aparece mesmo em OS cancelada.
- **Técnico não vê o financeiro (M5)**: mesma regra do painel (`receber`: dono e atendente) para a seção Pagamentos, recibo PDF, pagamentos no termo de entrega, valores no banner/entrega e registros de pagamento na linha do tempo. O total do orçamento segue visível, pois o técnico o monta.
- **Número de recibo por contador na loja (M3)**: `lojas.ultimo_recibo`, com a escrita na linha da loja como primeira instrução da transação para serializar também no SQLite.

- **Diferenciação visual — tapete antiestático + ficha de papel quente (13/12/2026)**: resolve a divergência entre `design-system.md` (papel quente `#F6F3EE` + vermelho-ferramenta `#B42318` + Bricolage Grotesque / Inter / JetBrains Mono) e a nota inicial de `decisions.md` ("tapete antiestático verde-acinzentado, cobre, fita"), substituindo o passe enterprise genérico anterior. A landing assume o tapete antiestático verde-acinzentado profundo (`#1E3631`) como campo dominante, com a ficha de papel quente picotada correndo pelo trilho das 7 estações, vermelho-ferramenta (`#B42318`) como ação primária/carimbo e cobre (`#C88442`) em presilha e fita ativa. No app logado, a sidebar e a barra mobile carregam o verde-tapete com texto papel e fita cobre no item ativo, preservando o conteúdo limpo em papel quente e o tema escuro existente. Regras de negócio, fluxos e valores intactos.

# Decisões e referências

| Referência | O que espelhei | Onde | Divergência |
|---|---|---|---|
| laravel/laravel | Estrutura padrão do framework (app/, routes/, database/, tests/), `composer setup`/`dev`/`test` do esqueleto, Pint e Larastan | `composer.json`, raiz | Acrescentei `composer check` (format:check + lint + test) como porta única do CI |
| laravel/framework (Policies, Form Requests) | Autorização por Policy e validação em Form Request em vez de lógica no controller | `app/Policies`, `app/Http/Requests` | Domínio puro em `app/Domain/OS` (máquina de estados e cálculo do orçamento) fora do Eloquent, para testar sem banco |
| Stitch (protótipo, "papelaria técnica") | Ficha com picote, selos de estado, tipografia técnica | `design/design-system.md`, `resources/css/app.css` | Paleta própria (tapete antiestático verde-acinzentado, cobre, fita) para não repetir outros produtos |

## Escolhas que merecem explicação

- **PWA em vez de app nativo**: reaproveita o kit de autenticação, modal e PDF já validado e evita builds de Android pesados; o service worker só guarda ativos estáticos.
- **Orçamento versionado com link público**: alterar o orçamento depois de enviado invalida o link e a aprovação anteriores, para o cliente nunca aprovar o que não viu.
- **Números da landing vêm do código** (`StatusOS::transicoes()`), e um teste confere, para não envelhecerem.
- **Pagamento sem gateway, com plano e recibo por pagamento**: a oficina combina à vista, entrada de 50% ou parcelas 2–12x sem juros; a calculadora é domínio puro (`app/Domain/Pagamento/CalculadoraParcelas`) e a soma das parcelas fecha exatamente com o total (centavos na última). Cada pagamento ganha número de recibo por loja e PDF próprio; estorno é registro (nunca apaga) e reabre a parcela, mantendo a linha do tempo auditável. A entrega só aceita saldo zero, então "entregue" significa quitado por definição — é por isso que OSs entregues nunca aparecem no "A receber".
- **Diagnóstico técnico obrigatório antes do orçamento**: o passo 02 não é só um clique; o texto fica na ficha, vira nota na linha do tempo e trava o envio do orçamento (`TransicaoOSService`).
- **Aprovação pelo balcão registra a decisão (B1)**: o cliente também aprova por telefone ou WhatsApp, então "Mover para: Aprovado" continua existindo. A transição exige uma versão enviada, marca-a como aprovada (`decidido_por`), anota na linha do tempo e reserva as peças, tudo em `TransicaoOSService` (mesmo caminho do link público). Conserto sem custo usa orçamento de R$ 0,00. A migração `000004` corrige OSs abertas aprovadas por fora quando há o evento de aprovação e uma versão enviada; OS já entregue não é reescrita.
- **Alocação pagamento↔parcela (A1/A2)**: `alocacoes_pagamento` guarda quanto cada pagamento abateu de cada parcela. O valor previsto nunca muda e o status é derivado dos pagamentos ativos, então o estorno restaura sozinho. Refazer plano ou cancelar a OS não apaga parcelas (`substituida_em`), para o recibo manter "parcela x/y". Se o estorno atinge uma parcela de plano já refeito, nasce uma parcela "Reposição de estorno" para o plano continuar fechando com o saldo.
- **Recibo imutável**: total, pago, saldo e rótulo da parcela são gravados na emissão.
- **Cancelar exige estorno antes (A3)**: OS com pagamento ativo não é cancelada; havendo qualquer pagamento, a seção aparece mesmo em OS cancelada.
- **Técnico não vê o financeiro (M5)**: mesma regra do painel (`receber`: dono e atendente) para a seção Pagamentos, recibo PDF, pagamentos no termo de entrega, valores no banner/entrega e registros de pagamento na linha do tempo. O total do orçamento segue visível, pois o técnico o monta.
- **Número de recibo por contador na loja (M3)**: `lojas.ultimo_recibo`, com a escrita na linha da loja como primeira instrução da transação para serializar também no SQLite.

- **Interface enterprise (13/12/2026)**: fundo neutro #F7F8FA, superfície e sidebar brancas, borda #E3E6EA, Inter 13px, títulos 16–18px/600 e acento azul-aço fino em seleção, foco e estado; sem bloco saturado, selo, tile ou metáfora. Regras de negócio, textos e valores intactos.

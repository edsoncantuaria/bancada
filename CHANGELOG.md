# Changelog

## [Não publicado]

### Interface, idiomas e links (30/12/2026)
- Nova identidade visual, navegação (barra superior, lateral, gaveta e menu da conta), landing e telas em abas e modais.
- Interface, validação, e-mails, páginas públicas e PDFs em inglês (padrão), português e espanhol.
- Links de orçamento, acompanhamento e convite assinados, com confirmação de identidade, validade, limite de tentativas e renovação do link de acompanhamento. **Links emitidos antes da migração deixam de abrir.**
- No celular, as ordens prioritárias do painel aparecem em cards empilhados, sem rolagem lateral.
- Orçamento com vários itens e cadastro rápido de peça; ajuste de estoque pela tela; visão em lista das OS.

### Adicionado
- App Android em Flutter (`mobile/`): login, lista de OS, detalhe com trilho das 7 estações, avanço de etapa, fotos pela câmera/galeria, abertura de OS e mensagem de WhatsApp pronta, em inglês (padrão), português e espanhol, com modo demonstração offline de OS fictícias. API móvel `/api/v1` com token Bearer (hash no banco, expiração de 30 dias, revogação no logout), mesmas policies, isolamento por loja e travas da ficha web; a entrega continua na web, com o recebimento do saldo.
- Pagamento completo na ficha da OS: plano de pagamento (à vista, entrada de 50% + restante na entrega ou parcelado em 2–12x sem juros, soma fechando exatamente com o total com ajuste de centavos na última parcela), pagamento parcial a qualquer momento com saldo sempre visível (Total · Pago · Falta), baixa por parcela com vencimento mensal, entrega somente com saldo zero (restante recebido no mesmo passo da confirmação), recibo PDF por pagamento (número REC-0000, parcela x/y, saldo após o pagamento), estorno com motivo obrigatório (restaura as parcelas abatidas, recibo marcado como CANCELADO, nunca apaga o registro) e "Cobrar no WhatsApp" na parcela vencida.
- "A receber" no painel e nos relatórios: pendente, vencido e a vencer em 7 dias, com link para as OS; CSV de relatórios inclui os pagamentos do mês (inclusive estornados).
- Diagnóstico técnico registrado na ficha da OS (selo PENDENTE/REGISTRADO, nota na linha do tempo); envio do orçamento exige diagnóstico preenchido.
- Edição da OS (defeito, aparelho, prazo) em Recebido/Em diagnóstico/Aguardando aprovação.
- Ajuste manual de estoque de peça com motivo (perda/quebra) e exclusão de peça.
- Seed de demonstração ampliado: OS-0013 (entrada de 50% paga + restante pendente) e OS-0014 (parcelado 3x com primeira parcela vencida) alimentando o "A receber"; OSs entregues com pagamento à vista coerente (recibo + data da entrega).
- E2E do ciclo completo no navegador: criar OS → diagnóstico → orçamento → aprovação pelo link público → entrada 50% → conserto com trava de checklist/laudo → pronto → restante + entrega com recibo PDF conferido → garantia; e o ciclo recusado (recusa → pronto → entrega R$ 0,00), em claro/escuro, 360/768/1440, axe, 0 erros de console, 0 overflow, `prefers-reduced-motion`.

### Alterado
- Termo de entrega (PDF) agora lista todos os pagamentos da OS (recibo, data, tipo, forma, valor e total) em vez de só o último.
- Tabelas roláveis (.table-wrap) ganham foco por teclado apenas quando realmente rolam (acessibilidade em telas estreitas).
- Links dentro de alertas ficam sublinhados (distinguíveis sem cor, axe `link-in-text-block`).

### Corrigido
- Reabertura por garantia permitia copiar a OS de outra loja (falta de verificação de loja).
- Aprovação manual no balcão não marcava o orçamento e a OS era entregue com R$ 0,00.
- Estorno não restaurava parcelas abatidas por pagamento avulso; refazer o plano duplicava a numeração.
- Cancelar OS com dinheiro recebido escondia o pagamento; agora exige estorno antes.
- A rota de status entregava a OS sem a permissão de entrega; técnico via o financeiro na ficha e no recibo.
- Recibo emitido não muda mais com estornos posteriores; checklist/laudo travam após Pronto; envio duplo de formulário é descartado.
- "A receber" não lista mais OSs ENTREGUEs legadas (entregue é quitada por definição; a entrega só aceita saldo zero).

## [0.1.0] - 2026-05-07

### Adicionado
- Domínio de loja, usuários com papéis (dono, atendente, técnico), clientes e ordens de serviço.
- Máquina de estados da OS com transições válidas, motivo de cancelamento e linha do tempo.
- Numeração sequencial por loja (OS-0001) com proteção contra repetição.
- Orçamento com cálculo no servidor, desconto por valor ou percentual, versionamento e link público de aprovação.
- Aprovação pública com registro de data, IP, user agent e versão decidida.
- Upload de fotos por rota autenticada (jpg/png/webp, limite de tamanho e validação por assinatura).
- PDFs: comprovante de entrada, orçamento, termo de entrega/garantia e etiqueta com QR.
- Relatórios do dono com exportação CSV (UTF-8 com BOM, ponto e vírgula).
- Autenticação completa: cadastro, login, recuperação de senha real e convite de equipe.
- PWA com service worker restrito a ativos estáticos.
- Testes PHPUnit, análise estática (Larastan) e e2e (Playwright + axe).

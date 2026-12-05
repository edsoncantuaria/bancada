# Progresso

## Estado atual

Rodada de endurecimento aplicada sobre a base funcional: correções visuais, modal com focus trap, acabamento das telas secundárias, mais testes PHPUnit e e2e ampliado.

### Contagens reais

- 14 migrations.
- 11 models de domínio.
- 14 controllers.
- 2 services de domínio/aplicação (`NumeroOSService`, `OrcamentoService`, `TransicaoOSService`).
- 2 classes de domínio puras (`StatusOS`, `CalculadoraOrcamento`).
- 3 policies (`OrdemServicoPolicy`, `ClientePolicy`, `LojaPolicy`).
- 101 testes PHPUnit (322 asserções).
- Suíte Playwright ampliada (fluxo completo + telas/axe/overflow).
- 6 capturas em `docs/screenshots/`.

### Entregue nesta rodada

- Correção de quebra de `R$`/valores em mobile e tabelas de orçamento.
- Focus trap completo no modal de confirmação.
- Nova OS em passos com indicador de progresso e validação inline.
- Detalhe da OS refeito em seções/fichas.
- Relatórios com barras visuais simples + tabela acessível.
- Acabamento de clientes/equipe/configurações/onboarding/lista/auth/erros.
- Link antigo de orçamento mostra "orçamento atualizado".
- Testes PHPUnit adicionais (convite, recusa, devolução, reabertura, remoção de foto, auth de foto, rate limit, etiqueta PDF, erros).

## Pendências

- Completar e2e para os fluxos extras listados na especificação desta rodada (convite por link no browser, remoção de membro por modal, recusa+devolução, reabertura por garantia, exclusão de foto, link antigo após reenvio, destaque de OS urgente).
- Cobrir 419/429/500/503 no e2e (além da renderização PHPUnit).
- Validar Dockerfile com build real.
- Alternância manual de tema (hoje segue `prefers-color-scheme`).
- Revisar seleção em lote de etiquetas na UI.

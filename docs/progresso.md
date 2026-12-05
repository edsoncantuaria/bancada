# Progresso

## Estado atual

Base funcional da Bancada implementada (backend, UI inicial, testes e docs).

### Contagens reais

- 14 migrations.
- 11 models de domínio.
- 14 controllers.
- 2 services de domínio/aplicação (`NumeroOSService`, `OrcamentoService`, `TransicaoOSService`).
- 2 classes de domínio puras (`StatusOS`, `CalculadoraOrcamento`).
- 3 policies (`OrdemServicoPolicy`, `ClientePolicy`, `LojaPolicy`).
- 78 testes PHPUnit (198 asserções).
- 2 testes Playwright.
- 6 capturas reais em `docs/screenshots/`.

### Entregue

- Cadastro/login/recuperação de senha/convite de equipe.
- Onboarding de loja com consulta de CNPJ.
- Quadro e lista de OS com filtros.
- Abertura de OS com cliente, aparelho, checklist, fotos e evento inicial.
- Transições de status com validação e histórico.
- Orçamento com rascunho, envio, link público, aprovação/recusa e versionamento.
- Entrega com pagamento manual e garantia.
- PDFs (entrada, orçamento, entrega, etiqueta).
- Relatórios e CSV.
- PWA (manifest, ícones, service worker de ativos estáticos).

## Pendências

- Refinar visual das telas secundárias para ficar totalmente alinhado ao design system.
- Adicionar focus trap completo no modal de confirmação.
- Adicionar alternância manual de tema (hoje segue `prefers-color-scheme`).
- Melhorar UX da seleção de OS para etiquetas em lote.
- Ampliar e2e para mais casos de borda (convite, remoção de membro, recusa, reabertura por garantia, exclusão de foto).
- Validar Dockerfile com build real.
- Revisar responsividade fina em conteúdo extremo (nomes longos, muitos itens no orçamento).

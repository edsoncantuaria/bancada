# Changelog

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

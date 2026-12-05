# Segurança

## Como relatar

Envie os detalhes em privado ao mantenedor (e-mail no perfil do GitHub do repositório). Descreva o impacto e os passos para reproduzir; não inclua dados reais de clientes. Respondo em até 7 dias.

## O que a Bancada já faz

- Autorização por loja em todas as rotas autenticadas (Policies) com teste de IDOR.
- Link público de orçamento por token longo e aleatório, com validade, versão e registro da decisão.
- Fotos servidas só por rota autenticada, validadas por assinatura do arquivo e limitadas em tamanho; nunca em `public/`.
- Cabeçalhos de segurança, CSRF, limite de tentativas somente nas rotas de credencial e de aprovação pública.
- A senha ou o padrão do aparelho do cliente NUNCA é armazenado: só se registra se foi informado.

## Fora do escopo desta versão

Sem 2FA, sem auditoria de acesso por IP, sem criptografia de campos em repouso além da do banco. Veja os limites em [docs/revisao.md](docs/revisao.md).

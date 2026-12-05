# Contribuindo com a Bancada

Obrigado por olhar o projeto. A base é pequena e opinativa; mudanças que a mantêm pequena são as mais fáceis de revisar.

## Ambiente

```bash
composer setup     # instala dependências, cria .env, gera a chave, migra e compila os assets
composer dev       # servidor + Vite
php artisan db:seed --class=DemoSeeder   # loja fictícia com ~12 OS (credenciais só no seeder)
```

PHP 8.5, Node 24 e SQLite. Não há dependência de serviços externos.

## Antes de abrir um pull request

```bash
composer check     # pint --test, larastan nível 5 e PHPUnit (o mesmo do CI)
npm run test:e2e   # Playwright + axe contra o app buildado
```

- Mudança de regra de negócio (estados da OS, orçamento, papéis) precisa de teste que falhe sem ela.
- Nunca desligue a regra `color-contrast` do axe: corrija a cor.
- Texto visível ao usuário em português; nomes de código em inglês ou português já usados no domínio (`OrdemServico`, `StatusOS`).
- Políticas de acesso em tudo que é por loja: um teste de IDOR para cada rota nova.

## Commits

Assunto curto no imperativo; o porquê no corpo quando não for óbvio.

## Segurança

Não relate vulnerabilidades em issues públicas: veja [SECURITY.md](SECURITY.md).

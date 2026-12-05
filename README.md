# Bancada

Aplicação web em português (Brasil) para ordens de serviço de assistência técnica. Cobre o ciclo da ficha de bancada: entrada do aparelho, checklist, diagnóstico, orçamento aprovado por link, conserto, entrega, garantia e relatórios.

Feita para assistência técnica de celular, informática, eletrodomésticos e oficinas leves.

## O que faz

- Cadastro de loja, equipe (dono, atendente, técnico) e clientes.
- Abertura de OS com aparelho, defeito, checklist de estado de entrada e até 4 fotos.
- Quadro por etapa com filtros e ação acessível "Mover para...".
- Máquina de estados da OS com linha do tempo (quem, quando, de/para, nota).
- Orçamento com itens, desconto, versionamento e link público para aprovação/recusa.
- Aprovação pública registra data, IP, user agent e versão aprovada.
- Documentos PDF: comprovante de entrada, orçamento, termo de entrega/garantia e etiqueta com QR.
- Relatórios (dono): OS por etapa, tempo médio por técnico, receita, ticket médio, taxa de aprovação e itens mais usados. Exportação CSV (UTF-8 com BOM, ponto e vírgula).
- PWA instalável (service worker só para ativos estáticos).

## O que não faz

- Não emite nota fiscal.
- Não cobra online.
- Não integra com ERP.

## Stack

- PHP 8.3+ / Laravel 13
- SQLite
- Blade + Alpine.js + Tailwind CSS 4 (Vite)
- DomPDF + QR Code (SVG)
- PHPUnit, Larastan, Pint
- Playwright + axe-core

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
php artisan serve
```

Acesse `http://localhost:8000`.

## Dados de demonstração

```bash
php artisan migrate:fresh --seed
```

Usuários de demonstração (senha: `senha-demo-1234`):

| Papel | E-mail |
|---|---|
| Dono | `dono@bancada.local` |
| Atendente | `atendente@bancada.local` |
| Técnico | `tecnico@bancada.local` |

O seed cria uma loja fictícia com ordens em várias etapas, sem fotos protegidas.

## Testes e qualidade

```bash
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
php artisan test
```

E2E (Playwright, porta 18050, banco isolado `database/e2e.sqlite`):

```bash
npx playwright test
```

## Estrutura útil

- `docs/ESPECIFICACAO.md` — especificação do produto.
- `design/design-system.md` — sistema visual.
- `docs/revisao.md` — revisão técnica honesta.
- `docs/progresso.md` — estado do projeto.
- `docs/screenshots/` — capturas reais.

## Licença

MIT. Veja `LICENSE`.

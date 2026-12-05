<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="Trilho da bancada: a ficha OS-0001 na etapa Conserto, com o resumo da etapa e o valor do orçamento" width="760">
</p>

<h1 align="center">Bancada</h1>

<p align="center">
  Ordens de serviço para assistência técnica: da entrada do aparelho à entrega com termo e garantia.<br>
  <a href="#início-rápido">Início rápido</a> · <a href="docs/decisions.md">Decisões</a> · <a href="docs/revisao.md">Revisão honesta</a> · <a href="SECURITY.md">Segurança</a>
</p>

<p align="center"><a href="README.md">English</a> · <b>Português</b></p>

> [!IMPORTANT]
> Demonstração com dados fictícios. A Bancada não emite nota fiscal, não cobra online e não integra com ERP. As credenciais de teste vivem só no seeder.

<p align="center"><img src="docs/assets/preview.gif" alt="A ficha OS-0001 andando pelas sete etapas, de Recebido até Entregue" width="760"></p>

## O que é

Uma aplicação web em português para assistência técnica de celular, informática, eletrodomésticos e oficinas leves. Cada aparelho vira uma ficha que anda por etapas; o cliente aprova o orçamento por um link no celular; a entrega sai com termo, garantia e etiqueta com QR.

## O que não é

- Não emite nota fiscal nem conversa com prefeitura ou SEFAZ.
- Não cobra online: o pagamento é registrado à mão na entrega.
- Não guarda a senha ou o padrão do aparelho do cliente: só registra se foi informado.
- Não integra com ERP.

## Início rápido

```bash
composer setup                 # dependências, .env, chave, migrações e assets
php artisan db:seed --class=DemoSeeder
composer dev                   # abre http://localhost:8000
```

Usuários de demonstração (senha `senha-demo-1234`, definidos em `database/seeders/DemoSeeder.php`): `dono@bancada.local`, `atendente@bancada.local` e `tecnico@bancada.local`.

Saída esperada de `composer check` (formatação, análise estática e testes):

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":105,"passed":105,"assertions":336,...}
```

## Funcionalidades

- Loja, equipe (dono, atendente, técnico) e clientes; abertura de OS em passos com checklist de estado e até 4 fotos.
- Quadro por etapa com filtros e ação acessível "Mover para...".
- Máquina de estados com linha do tempo (quem, quando, de/para, nota).
- Orçamento por itens, desconto e versões; link público de aprovação com registro da decisão.
- PDFs: comprovante de entrada, orçamento, termo de entrega e etiqueta 60x40 com QR.
- Relatórios do dono: OS por etapa, tempo médio por técnico, receita, ticket médio, taxa de aprovação, itens mais usados, CSV.
- PWA instalável (o service worker só guarda ativos estáticos).

## O que valida

- **Máquina de estados**: toda transição válida e inválida é testada; a landing mostra a contagem de transições lida do próprio código.
- **Orçamento**: total sempre calculado no servidor (itens, desconto em valor e em %); alterar um orçamento enviado invalida o link e a aprovação anteriores.
- **Acesso por loja**: teste de IDOR em toda rota autenticada; fotos só por rota autenticada.
- **Link público**: token errado, expirado, versão antiga e decisão já tomada.
- **Interface**: axe com `color-contrast` ligado nas telas e na landing, teste de contraste calculado em todo botão e link, sem rolagem horizontal em 360, 768 e 1440, tema claro e escuro.
- **Landing**: movimento reduzido, pausa da animação, contadores que chegam ao valor do código e nunca ficam negativos, links internos, metadados Open Graph.

## Como testar

```bash
composer check        # Pint, Larastan nível 5 e PHPUnit (o mesmo comando do CI)
npm run test:e2e      # Playwright + axe contra o app buildado (porta 18050, banco isolado)
npm run screenshots   # regenera docs/screenshots, o hero e o preview.gif
```

## Stack

PHP 8.5 e Laravel 13, SQLite, Blade + Alpine.js + Tailwind CSS 4 (Vite), DomPDF e QR em SVG, PHPUnit, Larastan, Pint, Playwright e axe-core.

## Documentação

[Decisões](docs/decisions.md) · [Revisão honesta](docs/revisao.md) · [Especificação](docs/ESPECIFICACAO.md) · [Contribuindo](CONTRIBUTING.md) · [Segurança](SECURITY.md) · [Aviso legal](LEGAL.md)

## Licença

MIT. Veja [LICENSE](LICENSE).

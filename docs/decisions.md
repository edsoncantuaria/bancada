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

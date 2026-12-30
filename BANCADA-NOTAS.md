# Bancada — notas

## Identidade atual (30/12/2026)
Substitui as seções de identidade, controles e idiomas de 21/12/2026 mantidas abaixo como histórico.
- Tokens em `resources/css/app.css`: marinho `#18203F`, âmbar `#F5C842`, fundo `#F0F1F5`, tema escuro `#101426`.
- Fontes locais: Zilla Slab (títulos), Hanken Grotesk (interface), Fragment Mono (códigos e valores).
- Ícones Fluent (MIT, `public/licenses/fluent-MIT.txt`) via `resources/views/components/icon.blade.php`.
- Landing com foto da Pexels (https://www.pexels.com/photo/close-up-of-technician-repairing-electronics-with-soldering-iron-38264269/) e etiqueta de custódia.
- Interface em EN (padrão), pt-BR e es; escolha no cookie `bancada_lang`. A API móvel `/api/v1` continua em pt-BR.
- Links públicos assinados (HMAC-SHA256), banco só com o hash, confirmação de identidade e validade. A migração `2026_12_30_000001` troca os tokens antigos: links já enviados deixam de abrir e precisam ser reenviados.

# Histórico: renovação 40/42 (21/12/2026)

## Ferramentas
Ferramentas geradoras da ordem vigente estavam sem cota nesta frente (limites com reset em 21-22/12/2026, sem gasto); a renovação foi executada diretamente no clone do NVMe e verificada pessoalmente (precedente Moldra 37/42).

## Diagnóstico (antes)
Campo verde-tapete antiestático saturado #1E3631 quadriculado na landing e sidebar escura não colapsável; ficha de papel quente/creme picotada com presilha de cobre; estações numeradas 01–07 em hero, trilho, selos de status e papéis; contadores no menu (Quadro, Peças); Bricolage Grotesque display pesada; vermelho-ferramenta; morphicons; `title=` nativo; métricas soltas na landing; `details/summary` como disclosure; data/checkbox/file com cara nativa. Produto por baixo completo e testado — máquina de estados, pagamento, IDOR e link público preservados.

## Nome — pendente de validação (ressalva principal)
Bancada reprova nos critérios objetivos: substantivo português metafórico e `bancada.com.br` RDAP 200 registrado (`bancada.com` 404). Candidato: **Sorvel** — `sorvel.com.br` RDAP 404 aparentemente livre (não registrado; registrar é gasto), busca rápida sem homônimo de software relevante, pronúncia sor-VEL em pt-BR/EN/ES, sem vizinho confuso no portfólio. Reservas RDAP 404: Vostrel, Mentrel. Ostrel descartado (homônimo ostrel.se e vizinho Ostiva). INPI não verificado. **Sem aprovação do validador não se renomeia** — nome mantido; aprovando Sorvel depois do reset da cota (~20:15 de 21/12/2026), renomear produto + repo (`gh repo rename sorvel`) limpando resíduo visível (landing, sistema, PDFs, e-mails, READMEs, meta/og/manifest, capturas, mobile, logo/favicon), mantendo identificadores internos de compatibilidade (env, cookie, banco, pacote mobile) listados na ocasião.

## Pesquisa de categoria
Produtos reais de OS para assistência técnica (busca rápida do coordenador): AssistênciaPro e SmartOS Pro (OS + PDV + estoque + financeiro, WhatsApp), AgoraOS (OS multissetor, app de campo), Eloca (chamados/OS/faturamento, assinatura no celular), Linkysoft (conserto com serviços/peças/pagamentos/garantia por OS). Padrões aproveitados: quadro por etapa como tela principal, aprovação e acompanhamento no celular do cliente, saldo/recibo na própria OS, exceção acionável (atraso, pronto, vencido) antes de KPI. Limites honestos mantidos: sem NF, sem cobrança online, sem ERP — não inventar gateway.
Fontes de referência: parcial honesto — geradores sem cota e sem Web Search interativa nesta frente; nenhuma referência de galeria foi inventada. Referência nova registrada: **quadro de etapas do balcão com foto real de placa como protagonista e etapas acendendo em sequência** — não repete fechados nem paralelos.

## Identidade e navegação
- **Quadro de etapas do balcão:** fundo cinza frio `#EAECEF`, superfície `#FBFCFD`, faixa superior clara `#F4F5F7` com borda fina, tinta `#1D2733`, cobalto `#1D4ED8` contido (ação primária, foco, etapa atual), verde só pronto/pago, vermelho só atrasado/erro, sempre ícone+rótulo. Raio máx. 6px, sem sombra decorativa, sem quadriculado, sem creme.
- **Fonte embutida sem CDN:** Titillium Web 400/600 (`@fontsource/titillium-web`), número tabular onde o domínio pede. Fora Bricolage/Inter/JetBrains e a fonte externa do Vite (Bunny).
- **Navegação validada:** faixa superior em vez de sidebar — o quadro de OS ganha largura; destinos em texto+ícone, CTA Nova OS, tema e sair na faixa; **sem numeração/contador em menu, abas ou etapas** (selo de status só com o nome); barra inferior no celular com folha "Mais".
- **Ícone do produto:** `CircuitBoard` do Lucide (pacote `lucide-static`, ISC) branco em selo cobalto — favicon, landing, login, sistema, manifest, og, README e ícones PNG regenerados. Ícones de navegação e landing também Lucide via componente Blade gerado do pacote; morphicons e SVGs desenhados removidos.
- **Landing nova animada, um protagonista:** foto real de placa principal de celular (Raimond Spekking, **CC BY-SA 4.0**, Wikimedia Commons, embutida em `public/images/placa-celular.jpg`, crédito no hero e nos READMEs), etapas acendendo em sequência (transform/opacity via classe, estático em `prefers-reduced-motion`), exemplos rotulados de aprovação e pagamento, papéis e limites honestos. Sem passos numerados, sem métrica solta, sem ilustração inventada.
- Comparação com vizinhos: difere de Vekaro (oficina grafite/Archivo/navbar+placa), Orvik (OS de campo carvão/laranja/Heebo), Pagro paralelo (extrato frio/vermelho-liquidação/serifa) e dos recentes lavanda/índigo, bordô, petróleo/cobre — estrutura, tipografia, cor, navegação e landing próprios.

## Controles
Todos próprios na identidade: combobox com chevron Lucide, modal de confirmação, toast, menu, abas, disclosure próprio no lugar de `details/summary` (painel, editar OS, pagamentos/estorno), checkbox próprio, file com botão na identidade e **data própria dd/mm/aaaa com máscara** (servidor aceita dd/mm/aaaa e Y-m-d). Greps: zero `alert/confirm/prompt`, zero `<select>` visível, zero `<details>`, zero `title=` nativo, zero morphicons, zero primeira pessoa nas views.

## Fechamento sistêmico (evidência)
Produto já fechado por baixo; conferido item a item, sem dor nova encontrada além da identidade/controles:
- Jornada: landing → cadastro → onboarding → nova OS (cliente+aparelho+fotos) → diagnóstico/laudo → orçamento → link público (aprovar/recusar, versão invalida link antigo) → conserto com peças → pronto (checklist de saída) → parcial + recibo → restante na entrega → termo/garantia → reabertura por garantia → relatório/CSV → sair/relogar. E2E de ciclo completo com dado criado prova o caminho.
- Telas se conversam: cliente → OS/histórico por IMEI; OS → quadro, painel, acompanhamento público, relatório; peça reservada/baixada → estoque; parcial → saldo no detalhe, "a receber" e relatório.
- Ciclo de vida: cancelar OS com motivo em toda etapa não final (com dinheiro recebido, exige estorno antes — preserva o pago), remarcar prazo em Editar OS, recusar orçamento → devolver com saldo zero, concluir parcial com recibo, cancelar pagamento reabrindo parcela, excluir foto com confirmação própria, busca/filtro do quadro.
- Isolamento por loja (IDOR em rotas autenticadas, foto só por rota autenticada) e papéis dono/atendente/técnico testados; técnico sem financeiro.
- Exportação CSV de relatórios com dado criado; env documentada em `.env.example`/README; seed demo separado; cookie de sessão conforme padrão do framework.
- Idiomas: web só pt-BR (sem seletor inventado); READMEs EN + pt-BR; mobile Flutter trilíngue mantido sem quebra de API (Flutter não instalado no PC Casa nesta frente — `flutter analyze/test` não executados, escopo registrado).

## Ecossistema
Integrações com fluxo real, sem forçar: Iltro (cobrança Pix do saldo da OS), Ostiva (conversa com o cliente), Nuncia (webhook de mudança de etapa), Quinvo (marketplace de serviços). Dependência real futura registrada como issue nos repos envolvidos quando a frente de integração abrir; nada trava o fechamento standalone.

## QA (verificação local, escopo exato)
Rodado pessoalmente no PC Casa, na árvore do merge:
- `composer check`: pint + phpstan + PHPUnit **159/159** (659 assertions).
- `npm run build`: verde (Titillium embutida, sem fonte externa).
- `npm run test:e2e`: **16/16** (ciclo completo, pagamento, landing claro/escuro com axe e contraste, mobile, recuperação de senha). Asserções de numeração antiga atualizadas para o nome da etapa.
- `npm run screenshots`: capturas regeneradas (landing claro/escuro/390, app, hero, og, preview.gif) e olhadas pelo coordenador.
- CI não é gate; workflow `.yml` existente mantido.

## Pendências honestas
Nome Sorvel aguardando validação do validador de nomes (reset ~20:15 de 21/12/2026) — única pendência de fechamento completo; INPI não verificado; domínio não registrado (gasto); deploy, preço e credenciais reais (SMTP) são decisão do Edson; Flutter sem verificação local nesta frente (ferramenta ausente no PC).

# Bancada — sistema visual (partido do Stitch projeto 13329509235997717752; reimplementar, não copiar)

Conceito: a bancada de eletrônica virou tela. Cada aparelho é uma ficha de patrimônio com etiqueta adesiva, número de série e fita de marcação; as etapas são a fileira de caixas da bancada.
Identidade própria (NÃO repetir Dia 20 nem Zelo): base fria de "tapete antiestático" verde-acinzentado, tinta quase preta esverdeada, cobre de solda como acento, fita crepe amarela só para urgência.
Cores (claro): canvas #E8EDEA, superfície/ficha #FFFFFF, hairline #CFD8D3, pontilhado de picote #B9C5BF, tinta #121B17, texto secundário #4A5A53,
cobre #B4390A (ação destrutiva/urgente e destaque; sobre branco 5,6:1), fita #E5B80B (marcação de urgência, SEMPRE com texto escuro), ok #1F7A4C, atenção #9A6700, info/ativo #1D4F5C.
Escuro (opcional por preferência do sistema): canvas #0E1512, ficha #16211C, hairline #27362F, tinta clara #E6EEE9, cobre #FF8A5B.
Tipografia: Space Grotesk 600 (títulos, nome do aparelho) + Inter (corpo) + JetBrains Mono (nº da OS, série/IMEI, R$, dias na bancada, cabeçalhos de tabela em maiúsculas). Self-hosted via @fontsource.
Ficha de OS: topo com OS-0000 em mono e "dias na bancada"; picote pontilhado entre blocos; faixa de 4px na borda esquerda com a cor da etapa; etiqueta de status em forma de carimbo retangular de 2px de raio (mono, maiúsculas, borda na cor da etapa, fundo 8%).
Cores das etapas: recebido #4A5A53, diagnóstico #1D4F5C, aguardando aprovação #9A6700, aprovado #5B3F8C, em conserto #B4390A, pronto #1F7A4C, entregue #121B17 (cinza-tinta), recusado/cancelado cinza tracejado.
Quadro: colunas lado a lado com rolagem horizontal DENTRO do quadro (a página nunca rola horizontal); em telas estreitas vira lista agrupada por etapa. Mover ficha por botão "Mover para..." acessível (arrastar é opcional).
Formas: ficha 4px, inputs 4px, chips 2px; sombra só em overlays (0 2px 6px rgba(18,27,23,.1)) com borda tinta. Botão primário tinta #121B17 com texto branco; foco 2px tinta + 2px offset (nunca azul).
Cliente (aprovação de orçamento, mobile): recibo de papelaria técnica, fundo branco-esverdeado, valores tabulares alinhados, dois botões grandes: Aprovar conserto (primário) e Recusar (secundário), nota calma sobre tirar dúvidas.
Etiqueta imprimível 60x40 mm: OS, aparelho, cliente, data, QR; versão A4 com 12 por folha.
Logo: SVG simples e marcante (ficha com furo de patrimônio e um parafuso/hex), claro/escuro, favicon, ícones PWA, OG.
Sem emojis, sem azul corporativo, sem glow, sem foto de banco de imagem, sem dado inventado. AA em todo texto (cobre só em texto >= #B4390A sobre branco), alvos >= 44px no toque, prefers-reduced-motion, sem rolagem horizontal da página em 360px.

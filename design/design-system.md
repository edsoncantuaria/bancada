# Bancada — sistema visual v1 ("Ficha de oficina")

Conceito: ficha física de oficina — papel quente, tinta quase preta, uma única cor de ação contida (vermelho-ferramenta), números diretos e uma coisa principal por tela.

- **Cores (claro):** `--bg: #F6F3EE` · `--surface: #FFFFFF` · `--surface-soft: #EFEAE2` · `--ink: #1B1A18` · `--muted: #6B6560` · `--steel: #5B6470` · `--line: #E3DED6` · `--accent: #B42318` · `--accent-deep: #8A1A12` · `--accent-soft: #FBECEA`.
- **Cores (escuro):** `--bg: #161513` · `--surface: #201E1B` · `--surface-soft: #2A2723` · `--ink: #F2EFEA` · `--muted: #A49D95` · `--accent: #FF6B5B` · `--accent-btn: #C42B1F`.
- **Status (palavra + forma, nunca verde):**
  - `06 Pronto` / `Em dia`: selo preto sólido (`--ink` com texto `--surface`).
  - `Atrasado` / `Alerta de estoque` / `Urgente`: selo vermelho-ferramenta sólido (`--accent-btn`, texto branco).
  - Demais etapas: contorno + número da estação (`01` a `07`).
- **Tipografia (auto-hospedada):** Bricolage Grotesque (display/números grandes) · Inter (interface) · JetBrains Mono (nº da OS, IMEI/série, valores em R$, dias na bancada e rótulos em maiúsculas).
- **Trilho da bancada:** 7 estações numeradas (`01 Recebido` → `07 Entregue`) com linha de progresso animada e respeito integral a `prefers-reduced-motion: reduce`.
- **Formas e acessibilidade:** ficha `4px`, inputs `4px`, chips `2px`; sombra apenas em overlays; foco visível `2px` tinta com `2px` de offset; alvos de toque `>= 44px`; explicações em popovers `ⓘ` (regra de limpeza).

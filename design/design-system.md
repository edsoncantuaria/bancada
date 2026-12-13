# Bancada — sistema visual v2 ("Tapete antiestático + Ficha de oficina")

Conceito: **a ficha de papel picotada anda pelo trilho numerado sobre o tapete antiestático da bancada.**

## Resolução de divergência (13/12/2026)

A v1 declarava papel quente (`#F6F3EE`) + vermelho-ferramenta (`#B42318`) em `design-system.md`, enquanto `docs/decisions.md` citava tapete antiestático verde-acinzentado, cobre e fita, e uma passagem posterior havia nivelado a interface para neutro enterprise genérico. A identidade consolidada resolve essa divergência definindo papéis claros:

- **Campo dominante (landing e moldura do app):** tapete antiestático verde-acinzentado profundo (`--mat: #1E3631`, `--mat-deep: #152824`, `--mat-surface: #27443E`, `--mat-line: #355951`, texto papel `--mat-ink: #F6F3EE`, secundário `--mat-muted: #C2D4CE`) com grade técnica sutil em CSS.
- **Ficha de papel quente (superfície de trabalho):** `--bg: #F6F3EE` · `--surface: #FFFFFF` · `--surface-soft: #EFEAE2` · `--ink: #1B1A18` · `--ink-soft: #373430` · `--muted: #59544E` · `--steel: #4E5863` · `--line: #E0D9CE` · `--line-strong: #C9C0B3`.
- **Ação primária e carimbo (vermelho-ferramenta):** `--accent: #B42318` · `--accent-deep: #8A1A12` · `--accent-btn: #B42318` · `--accent-btn-hover: #8A1A12` · `--accent-soft: #FBECEA` · `--accent-line: #E7B3AD`.
- **Detalhe de bancada (cobre / fita):** `--copper: #C88442` · `--copper-soft: rgba(200, 132, 66, 0.18)` — usado apenas em presilha/ilhós da ficha, fita do item ativo na sidebar e marcador de estação.
- **Cores (escuro):** `--bg: #161513` · `--surface: #201E1B` · `--surface-soft: #2A2723` · `--ink: #F2EFEA` · `--muted: #ACA69E` · `--mat: #132420` · `--mat-deep: #0D1A17` · `--accent: #FF8A7D` · `--accent-btn: #B42318`.
- **Status (palavra + forma, nunca só cor):**
  - `06 Pronto` / `Em dia`: selo tinta sólido (`--ink` com texto `--surface`).
  - `Atrasado` / `Alerta de estoque` / `Urgente`: selo vermelho-ferramenta sólido (`--accent-btn`, texto branco).
  - Demais etapas: contorno + número da estação (`01` a `07`) em `JetBrains Mono`.
- **Tipografia (auto-hospedada via `@fontsource`):** Bricolage Grotesque (display e títulos grandes) · Inter (interface e corpo) · JetBrains Mono (nº da OS, IMEI/série, valores em R$, dias na bancada e rótulos técnicos).
- **Trilho da bancada e animação-assinatura:** 7 estações numeradas (`01 Recebido` → `07 Entregue`) como espinha da página; a ficha de papel picotada desliza pelo trilho e o selo de estado assenta (`transform`/`opacity`, reversível, desligado sob `prefers-reduced-motion: reduce`).
- **App logado:** sidebar (desktop) e barra superior (mobile) no tapete verde-acinzentado escuro com texto papel e fita cobre no item ativo; área de trabalho mantém o papel quente limpo e o tema escuro intacto.
- **Formas e acessibilidade:** ficha `4px` com picote e furo de presilha, inputs `4px`, chips `2px`; contraste AA (`>= 4,5:1`); foco visível `2px`; alvos de toque `>= 44px` no mobile; explicações longas só em popovers `ⓘ`.

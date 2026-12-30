/** Modais, gaveta e menu de conta: foco preso, rolagem travada, Esc e clique fora. */
const FOCAVEIS = 'a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), textarea, summary, [tabindex]:not([tabindex="-1"])';
const pilha = [];

const visivel = (el) => el.offsetParent !== null || el.getClientRects().length > 0;

export function abrir(id) {
    const camada = document.getElementById(id);
    if (!camada || pilha.some((item) => item.camada === camada)) return;
    pilha.push({ camada, origem: document.activeElement });
    camada.hidden = false;
    document.documentElement.classList.add("locked");
    // Força o estilo inicial antes da transição de entrada.
    void camada.offsetWidth;
    camada.classList.add("is-open");
    const alvo =
        camada.querySelector('.modal-body input:not([type="hidden"]), .modal-body textarea, .modal-body .combo-btn') ||
        camada.querySelector(FOCAVEIS);
    alvo?.focus({ preventScroll: true });
}

function fechar() {
    const item = pilha.pop();
    if (!item) return;
    const { camada, origem } = item;
    camada.classList.remove("is-open");
    if (!pilha.length) document.documentElement.classList.remove("locked");
    setTimeout(() => {
        if (!camada.classList.contains("is-open")) camada.hidden = true;
    }, 240);
    origem?.focus?.();
}

function fecharMenus(exceto) {
    document.querySelectorAll("[data-menu]").forEach((menu) => {
        if (menu === exceto) return;
        menu.querySelector("[data-menu-panel]").hidden = true;
        menu.querySelector("[data-menu-btn]").setAttribute("aria-expanded", "false");
    });
}

function prenderFoco(event, raiz) {
    const itens = [...raiz.querySelectorAll(FOCAVEIS)].filter(visivel);
    if (!itens.length) return;
    const primeiro = itens[0];
    const ultimo = itens[itens.length - 1];
    const fora = !raiz.contains(document.activeElement);
    if (event.shiftKey && (fora || document.activeElement === primeiro || document.activeElement === raiz)) {
        event.preventDefault();
        ultimo.focus();
    } else if (!event.shiftKey && (fora || document.activeElement === ultimo)) {
        event.preventDefault();
        primeiro.focus();
    }
}

export function initOverlays() {
    document.addEventListener("click", (event) => {
        const abre = event.target.closest("[data-overlay-open]");
        if (abre) return abrir(abre.dataset.overlayOpen);
        if (event.target.closest("[data-overlay-close]")) return fechar();

        const botaoMenu = event.target.closest("[data-menu-btn]");
        if (botaoMenu) {
            const menu = botaoMenu.closest("[data-menu]");
            const painel = menu.querySelector("[data-menu-panel]");
            painel.hidden = !painel.hidden;
            botaoMenu.setAttribute("aria-expanded", String(!painel.hidden));
            return;
        }
        if (!event.target.closest("[data-menu]")) fecharMenus();
        if (event.target.closest("[data-overlay] .drawer-nav a")) fechar();
    });

    document.addEventListener("keydown", (event) => {
        const confirmacao = window.Alpine?.store("confirm").open;
        if (event.key === "Tab") {
            const raiz = confirmacao
                ? document.querySelector(".confirm-overlay [data-focus-trap]")
                : pilha.at(-1)?.camada.querySelector(".overlay-panel");
            if (raiz) prenderFoco(event, raiz);
            return;
        }
        if (event.key !== "Escape" || confirmacao || event.defaultPrevented) return;
        const menuAberto = document.querySelector("[data-menu-panel]:not([hidden])");
        if (menuAberto) {
            menuAberto.closest("[data-menu]").querySelector("[data-menu-btn]").focus();
            return fecharMenus();
        }
        fechar();
    });

    document.querySelectorAll("[data-overlay-reopen]").forEach((camada) => abrir(camada.id));
}

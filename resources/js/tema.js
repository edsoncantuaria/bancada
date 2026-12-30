/** Tema claro/escuro: preferência salva ou do sistema. */
export function initTema() {
    const escuroDoSistema = window.matchMedia("(prefers-color-scheme: dark)");
    const atual = () =>
        document.documentElement.getAttribute("data-theme") || (escuroDoSistema.matches ? "dark" : "light");

    const sincronizar = () => {
        const escuro = atual() === "dark";
        document.querySelectorAll("[data-toggle-theme]").forEach((botao) => {
            botao.setAttribute("aria-pressed", String(escuro));
            const rotulo = botao.querySelector("[data-theme-label]");
            if (rotulo) rotulo.textContent = escuro ? rotulo.dataset.dark : rotulo.dataset.light;
        });
    };

    document.addEventListener("click", (event) => {
        if (!event.target.closest("[data-toggle-theme]")) return;
        const novo = atual() === "dark" ? "light" : "dark";
        document.documentElement.setAttribute("data-theme", novo);
        try {
            localStorage.setItem("bancada-theme", novo);
        } catch {
            // Sem armazenamento (modo privado): o tema vale só nesta página.
        }
        sincronizar();
    });

    escuroDoSistema.addEventListener("change", sincronizar);
    sincronizar();
}

/** Combobox próprio (substitui o select nativo). */
function filtrar(combo, termo) {
    const t = termo.trim().toLowerCase();
    let visiveis = 0;
    combo.querySelectorAll("[data-combo-option]").forEach((op) => {
        op.hidden = t !== "" && !op.textContent.toLowerCase().includes(t);
        if (!op.hidden) visiveis++;
    });
    const vazio = combo.querySelector("[data-combo-empty]");
    if (vazio) vazio.hidden = visiveis > 0;
}

export function sincronizar(input) {
    const combo = input.closest("[data-combo]");
    let texto = input.dataset.label || "";
    combo.querySelectorAll("[data-combo-option]").forEach((op) => {
        const ativo = op.dataset.value === input.value;
        op.classList.toggle("active", ativo);
        op.setAttribute("aria-selected", String(ativo));
        if (ativo) texto = op.textContent.trim();
    });
    combo.querySelector("[data-combo-label]").textContent = texto;
    input.dataset.label = texto;
    const campo = combo.dataset.fieldLabel;
    if (campo) combo.querySelector("[data-combo-btn]").setAttribute("aria-label", `${campo}: ${texto}`);
}

/** Escolhe um valor por código (linha de tabela, cadastro rápido). */
export function escolher(input, valor) {
    input.value = valor;
    sincronizar(input);
    input.dispatchEvent(new Event("input", { bubbles: true }));
    input.dispatchEvent(new Event("change", { bubbles: true }));
}

function fecharTodos(exceto) {
    let fechou = false;
    document.querySelectorAll("[data-combo]").forEach((combo) => {
        const menu = combo.querySelector("[data-combo-menu]");
        if (combo === exceto || menu.hidden) return;
        menu.hidden = true;
        combo.querySelector("[data-combo-btn]").setAttribute("aria-expanded", "false");
        fechou = true;
    });
    return fechou;
}

function alternar(botao) {
    const combo = botao.closest("[data-combo]");
    const menu = combo.querySelector("[data-combo-menu]");
    fecharTodos(combo);
    menu.hidden = !menu.hidden;
    botao.setAttribute("aria-expanded", String(!menu.hidden));
    if (menu.hidden) return;
    // Abre para cima quando não cabe abaixo.
    menu.classList.remove("acima");
    const { bottom } = menu.getBoundingClientRect();
    if (bottom > window.innerHeight && botao.getBoundingClientRect().top > menu.offsetHeight) menu.classList.add("acima");
    menu.scrollIntoView({ block: "nearest" });
    const busca = menu.querySelector("[data-combo-search]");
    if (busca) {
        busca.value = "";
        filtrar(combo, "");
        busca.focus({ preventScroll: true });
    }
}

export function initCombobox() {
    document.addEventListener("click", (event) => {
        const botao = event.target.closest("[data-combo-btn]");
        if (botao) return alternar(botao);

        const opcao = event.target.closest("[data-combo-option]");
        if (opcao) {
            const combo = opcao.closest("[data-combo]");
            fecharTodos();
            escolher(combo.querySelector('input[type="hidden"]'), opcao.dataset.value);
            combo.querySelector("[data-combo-btn]").focus({ preventScroll: true });
            if (combo.dataset.autosubmit === "1") combo.closest("form")?.requestSubmit();
            return;
        }
        if (!event.target.closest("[data-combo]")) fecharTodos();
    });

    // Fase de captura: o Esc fecha a lista antes de fechar o modal que a contém.
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && fecharTodos()) event.preventDefault();
        if (event.key === "Enter" && event.target.matches?.("[data-combo-search]")) {
            event.preventDefault();
            event.target.closest("[data-combo]").querySelector("[data-combo-option]:not([hidden])")?.click();
        }
    }, true);

    document.addEventListener("input", (event) => {
        if (event.target.matches("[data-combo-search]")) filtrar(event.target.closest("[data-combo]"), event.target.value);
    });
}

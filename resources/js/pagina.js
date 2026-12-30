/** Comportamentos de tela: abas, avisos, quadro, orçamento, CNPJ e landing. */
import { escolher } from "./combobox";
import { initCnpj } from "./cnpj";
import { initOrcamento } from "./orcamento";

function ativarAba(grupo, nome, gravar) {
    const dono = (el) => el.closest("[data-tabs]") === grupo;
    grupo.querySelectorAll("[data-tab]").forEach((aba) => {
        if (!dono(aba)) return;
        const ativa = aba.dataset.tab === nome;
        aba.setAttribute("aria-selected", String(ativa));
        aba.tabIndex = ativa ? 0 : -1;
    });
    grupo.querySelectorAll("[data-panel]").forEach((painel) => {
        if (dono(painel)) painel.classList.toggle("is-active", painel.dataset.panel === nome);
    });
    if (gravar && grupo.dataset.urlParam) {
        const url = new URL(window.location.href);
        url.searchParams.set(grupo.dataset.urlParam, nome);
        history.replaceState(null, "", url);
    }
}

function initAbas() {
    document.querySelectorAll("[data-tabs]").forEach((grupo) => {
        const ativa = grupo.querySelector('[data-tab][aria-selected="true"]');
        if (ativa) ativarAba(grupo, ativa.dataset.tab, false);
    });
    document.addEventListener("click", (event) => {
        const aba = event.target.closest("[data-tab]");
        if (aba) return ativarAba(aba.closest("[data-tabs]"), aba.dataset.tab, true);

        const atalho = event.target.closest("[data-goto-tab]");
        if (atalho) {
            const grupo = document.querySelector("[data-tabs]");
            ativarAba(grupo, atalho.dataset.gotoTab, true);
            document.getElementById(atalho.dataset.gotoFocus)?.focus();
        }
    });
    // Setas percorrem as abas (padrão ARIA).
    document.addEventListener("keydown", (event) => {
        const aba = event.target.closest?.('[role="tab"][data-tab]');
        const passo = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
        if (!aba || !passo) return;
        event.preventDefault();
        const irmas = [...aba.parentElement.querySelectorAll("[data-tab]")];
        const alvo = irmas[(irmas.indexOf(aba) + passo + irmas.length) % irmas.length];
        alvo.focus();
        alvo.click();
    });
}

function avisar(texto) {
    const aviso = document.createElement("div");
    aviso.className = "toast";
    aviso.setAttribute("role", "status");
    aviso.append(Object.assign(document.createElement("p"), { textContent: texto }));
    document.querySelector(".toasts").append(aviso);
    setTimeout(() => dispensar(aviso), 4000);
}

function dispensar(aviso) {
    aviso.classList.add("saindo");
    setTimeout(() => aviso.remove(), 160);
}

function initAvisos() {
    document.addEventListener("click", async (event) => {
        const fecha = event.target.closest("[data-toast-close]");
        if (fecha) return dispensar(fecha.closest("[data-toast]"));

        const copia = event.target.closest("[data-copiar]");
        if (copia) {
            try {
                await navigator.clipboard.writeText(copia.dataset.copiar);
                avisar(copia.dataset.tCopied);
            } catch {
                // Sem acesso à área de transferência: o link visível continua selecionável.
                avisar(copia.dataset.copiar);
            }
        }
    });
    // Sucesso some sozinho; falha fica até ser fechada.
    document.querySelectorAll("[data-toast-auto]").forEach((aviso) => setTimeout(() => dispensar(aviso), 8000));
}

function initLanding() {
    const secoes = document.querySelectorAll(".revelar");
    if (!("IntersectionObserver" in window)) {
        secoes.forEach((el) => el.classList.add("visto"));
        return;
    }
    const observador = new IntersectionObserver((entradas) => {
        entradas.filter((e) => e.isIntersecting).forEach((e) => {
            e.target.classList.add("visto");
            observador.unobserve(e.target);
        });
    }, { threshold: 0.08 });
    secoes.forEach((el) => observador.observe(el));
}

/** Tabela que rola de lado precisa receber foco para rolar pelo teclado. */
function initTabelas() {
    if (!("ResizeObserver" in window)) return;
    const observador = new ResizeObserver((entradas) => {
        entradas.forEach(({ target }) => {
            if (target.scrollWidth > target.clientWidth) target.tabIndex = 0;
            else target.removeAttribute("tabindex");
        });
    });
    document.querySelectorAll(".table-wrap").forEach((el) => observador.observe(el));
}

export function initPagina() {
    initTabelas();
    initAbas();
    initAvisos();
    initLanding();
    initCnpj();
    initOrcamento();

    document.addEventListener("change", (event) => {
        const campo = event.target;
        if (campo.matches("[data-etapa-select]")) {
            document.querySelectorAll("[data-coluna]").forEach((coluna) => {
                coluna.classList.toggle("is-active", coluna.dataset.coluna === campo.value);
            });
        }
        if (campo.matches("[data-action-select]")) campo.form.action = campo.value;
    });

    // Botão de linha pré-seleciona a peça no modal de entrada ou ajuste.
    document.addEventListener("click", (event) => {
        const botao = event.target.closest("[data-pick]");
        if (botao) escolher(document.getElementById(botao.dataset.pick), botao.dataset.value);
    });

    document.querySelectorAll("[data-filtro-busca]").forEach((input) => {
        input.addEventListener("change", () => input.form.requestSubmit());
    });

    const mensagem = document.getElementById("msg-whatsapp");
    const link = document.getElementById("link-whatsapp");
    if (mensagem && link) {
        mensagem.addEventListener("input", () => {
            link.href = `${link.dataset.waBase}?text=${encodeURIComponent(mensagem.value)}`;
        });
    }
}

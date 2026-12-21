import Alpine from "alpinejs";

window.Alpine = Alpine;

document.addEventListener("alpine:init", () => {
    Alpine.store("confirm", {
        open: false,
        title: "",
        message: "",
        confirmLabel: "Confirmar",
        cancelLabel: "Cancelar",
        action: null,
        targetForm: null,
        opener: null,

        ask(detail) {
            this.title = detail.title || "Confirmar";
            this.message = detail.message || "Deseja continuar?";
            this.confirmLabel = detail.confirmLabel || "Confirmar";
            this.cancelLabel = detail.cancelLabel || "Cancelar";
            this.action = detail.action || null;
            this.targetForm = detail.form || null;
            this.opener = detail.opener || document.activeElement;
            this.open = true;
            setTimeout(() => {
                const el = document.querySelector("[data-confirm-cancel]");
                if (el) el.focus();
            }, 50);
        },

        close() {
            this.open = false;
            this.targetForm = null;
            this.action = null;
            const opener = this.opener;
            this.opener = null;
            if (opener && typeof opener.focus === "function") {
                setTimeout(() => opener.focus(), 0);
            }
        },

        accept() {
            const form = this.targetForm;
            const action = this.action;
            this.open = false;
            this.targetForm = null;
            this.action = null;
            const opener = this.opener;
            this.opener = null;
            if (form) {
                form.submit();
            } else if (typeof action === "function") {
                action();
            }
            if (opener && typeof opener.focus === "function") {
                setTimeout(() => opener.focus(), 0);
            }
        },
    });
});

// Regiões roláveis (tabelas com rolagem horizontal em telas estreitas) precisam
// ser alcançáveis por teclado — e só viram tab-stop quando realmente rolam.
function atualizarRolaveis() {
    document.querySelectorAll(".table-wrap").forEach((el) => {
        // Oculto (ex.: aba fechada): sem medida confiável; mantém o tabindex do HTML.
        if (el.offsetParent === null) {
            return;
        }
        const rola = el.scrollWidth > el.clientWidth + 1;
        if (rola) {
            el.setAttribute("tabindex", "0");
        } else {
            el.removeAttribute("tabindex");
        }
    });
}
document.addEventListener("DOMContentLoaded", atualizarRolaveis);
window.addEventListener("resize", atualizarRolaveis);
// Abas da ficha: ao abrir, a região rolável volta a ter medida — reavalia depois do Alpine.
document.addEventListener("click", (event) => {
    if (event.target.closest && event.target.closest(".tab-os")) {
        requestAnimationFrame(atualizarRolaveis);
    }
});

Alpine.data("confirmAction", () => ({
    submitWithConfirm(event) {
        const form = event.target.closest("form");
        if (!form) return;
        event.preventDefault();
        Alpine.store("confirm").ask({
            title: form.dataset.confirmTitle || "Confirmar",
            message: form.dataset.confirmMessage || "Deseja continuar?",
            confirmLabel: form.dataset.confirmLabel || "Confirmar",
            cancelLabel: form.dataset.confirmCancel || "Cancelar",
            form,
        });
    },
}));

Alpine.start();

if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => {
        navigator.serviceWorker.register("/sw.js").catch(() => {});
    });
}

/* ===== Tema claro / escuro (respeita prefers-color-scheme e alternância manual) ===== */
function initTema() {
    const mediaDark =
        window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)");

    const temaAtual = () => {
        const attr = document.documentElement.getAttribute("data-theme");
        if (attr === "dark" || attr === "light") return attr;
        return mediaDark && mediaDark.matches ? "dark" : "light";
    };

    const syncButtons = (dark) => {
        document.querySelectorAll("[data-toggle-theme]").forEach((btn) => {
            btn.setAttribute("aria-pressed", String(dark));
            const lbl = btn.querySelector("[data-theme-label]");
            if (lbl) lbl.textContent = dark ? "Claro" : "Escuro";
        });
    };

    const aplicar = (tema, salvar = false) => {
        const dark = tema === "dark";
        document.documentElement.setAttribute(
            "data-theme",
            dark ? "dark" : "light",
        );
        if (salvar) {
            try {
                localStorage.setItem("bancada-theme", dark ? "dark" : "light");
            } catch {}
        }
        syncButtons(dark);
    };

    let saved = null;
    try {
        saved = localStorage.getItem("bancada-theme");
    } catch {}
    if (saved === "dark" || saved === "light") {
        aplicar(saved, false);
    } else {
        syncButtons(temaAtual() === "dark");
    }

    document.addEventListener("click", (ev) => {
        const btn = ev.target.closest
            ? ev.target.closest("[data-toggle-theme]")
            : null;
        if (!btn) return;
        aplicar(temaAtual() === "dark" ? "light" : "dark", true);
    });
}

/* ===== Popovers (i), Drawer mobile e Modais acessíveis ===== */
function initOverlays() {
    const fecharPopovers = () => {
        document
            .querySelectorAll(".info-btn")
            .forEach((b) => b.setAttribute("aria-expanded", "false"));
        document.querySelectorAll(".popover").forEach((p) => {
            p.hidden = true;
        });
    };

    const fecharDrawer = () => {
        const dr = document.getElementById("mob-drawer");
        const btn = document.getElementById("btn-mob-mais");
        if (dr) dr.hidden = true;
        if (btn) btn.setAttribute("aria-expanded", "false");
    };

    let ultimoFocoModal = null;
    const abrirModal = (id) => {
        const el = document.getElementById(id);
        if (!el) return;
        ultimoFocoModal = document.activeElement;
        el.hidden = false;
        const foco = el.querySelector(
            'input:not([type="hidden"]), select, textarea, button:not(.modal-close)',
        );
        if (foco) setTimeout(() => foco.focus(), 30);
    };
    const fecharModais = () => {
        let fechou = false;
        document
            .querySelectorAll(".modal-backdrop[data-modal-dialog]")
            .forEach((m) => {
                if (!m.hidden) {
                    m.hidden = true;
                    fechou = true;
                }
            });
        if (
            fechou &&
            ultimoFocoModal &&
            typeof ultimoFocoModal.focus === "function"
        ) {
            try {
                ultimoFocoModal.focus();
            } catch {}
            ultimoFocoModal = null;
        }
    };

    document.addEventListener("click", (ev) => {
        const infoBtn = ev.target.closest
            ? ev.target.closest(".info-btn")
            : null;
        if (infoBtn) {
            ev.stopPropagation();
            const pop = infoBtn.parentElement?.querySelector(".popover");
            const aberto = infoBtn.getAttribute("aria-expanded") === "true";
            fecharPopovers();
            if (!aberto && pop) {
                pop.hidden = false;
                infoBtn.setAttribute("aria-expanded", "true");
            }
            return;
        }
        if (!ev.target.closest || !ev.target.closest(".info")) {
            fecharPopovers();
        }

        const mobBtn = ev.target.closest
            ? ev.target.closest("#btn-mob-mais")
            : null;
        const dr = document.getElementById("mob-drawer");
        if (mobBtn && dr) {
            ev.stopPropagation();
            const aberto = !dr.hidden;
            dr.hidden = aberto;
            mobBtn.setAttribute("aria-expanded", String(!aberto));
            return;
        }
        if (
            dr &&
            !dr.hidden &&
            (!ev.target.closest || !ev.target.closest("#mob-drawer"))
        ) {
            fecharDrawer();
        }

        const openModalBtn = ev.target.closest
            ? ev.target.closest("[data-modal-open]")
            : null;
        if (openModalBtn) {
            abrirModal(openModalBtn.getAttribute("data-modal-open"));
            return;
        }
        const closeModalBtn = ev.target.closest
            ? ev.target.closest("[data-modal-close]")
            : null;
        if (closeModalBtn) {
            fecharModais();
            return;
        }
        if (
            ev.target.matches &&
            ev.target.matches(".modal-backdrop[data-modal-dialog]")
        ) {
            fecharModais();
        }
    });

    document.addEventListener("keydown", (ev) => {
        if (ev.key === "Escape") {
            fecharPopovers();
            fecharDrawer();
            fecharModais();
        }
    });
}

/* ===== Contadores animados no Painel ===== */
function initCountUp() {
    const reduce =
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) return;
    document.querySelectorAll("[data-count-up]").forEach((el) => {
        const target = Number(el.dataset.countUp);
        if (!Number.isFinite(target) || target <= 0) return;
        const started = performance.now();
        const step = (now) => {
            const t = Math.min(1, Math.max(0, (now - started) / 420));
            el.textContent = String(
                Math.round(target * (1 - Math.pow(1 - t, 3))),
            );
            if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
}

/* ===== Estado de carregamento em formulários e sync WhatsApp ===== */
function initInteracoes() {
    document.addEventListener("submit", (ev) => {
        const form = ev.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (ev.defaultPrevented || form.hasAttribute("data-confirm-title"))
            return;
        // Segundo envio do mesmo formulário (clique duplo ou Enter repetido) é descartado.
        if (form.dataset.enviando) {
            ev.preventDefault();
            return;
        }
        const btn = form.querySelector('button[type="submit"]:not(:disabled)');
        if (!btn) return;
        form.dataset.enviando = "1";
        btn.classList.add("is-loading");
        // Desabilita depois que o navegador montou os dados do envio.
        setTimeout(() => {
            btn.disabled = true;
        }, 0);
    });

    // Voltar pelo histórico restaura a página do cache: libera o formulário de novo.
    window.addEventListener("pageshow", (ev) => {
        if (!ev.persisted) return;
        document.querySelectorAll("form[data-enviando]").forEach((form) => {
            delete form.dataset.enviando;
            form.querySelectorAll("button.is-loading").forEach((btn) => {
                btn.classList.remove("is-loading");
                btn.disabled = false;
            });
        });
    });

    const msgWpp = document.getElementById("msg-whatsapp");
    const linkWpp = document.getElementById("link-whatsapp");
    if (msgWpp && linkWpp && linkWpp.dataset.waBase) {
        msgWpp.addEventListener("input", () => {
            linkWpp.href = `${linkWpp.dataset.waBase}?text=${encodeURIComponent(msgWpp.value)}`;
        });
    }

    // Modal de entrada de peça (sem inline event handlers, compatível com CSP estrita)
    document.addEventListener("click", (ev) => {
        const btn = ev.target.closest
            ? ev.target.closest("[data-entrada-action]")
            : null;
        if (!btn) return;
        const form = document.getElementById("form-entrada-peca");
        const label = document.getElementById("ent-peca-nome");
        const sel = document.getElementById("ent-peca-select");
        if (form)
            form.action =
                btn.getAttribute("data-entrada-action") || form.action;
        if (label)
            label.textContent = btn.getAttribute("data-entrada-label") || "";
        if (sel && btn.getAttribute("data-entrada-action")) {
            sel.value = btn.getAttribute("data-entrada-action");
            sel.dataset.label = btn.getAttribute("data-entrada-label") || "";
            if (window.syncCombobox) window.syncCombobox(sel);
        }
    });
    const entSelect = document.querySelector("[data-entrada-select]");
    if (entSelect) {
        entSelect.addEventListener("change", () => {
            const form = document.getElementById("form-entrada-peca");
            const label = document.getElementById("ent-peca-nome");
            if (form) form.action = entSelect.value;
            if (label) label.textContent = entSelect.dataset.label || "";
        });
    }
}

/* ===== Landing: revelação ao rolar, contadores e trilho da bancada ===== */
function initLanding() {
    if (!document.querySelector(".lp")) return;
    document.documentElement.classList.add("js");
    const reduce = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    const reveals = document.querySelectorAll(".lp-reveal");
    if (reduce || !("IntersectionObserver" in window)) {
        reveals.forEach((el) => el.classList.add("is-in"));
    } else {
        const io = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-in");
                        io.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12 },
        );
        reveals.forEach((el) => io.observe(el));
    }

    // Etapas da landing acendem em sequência (transform/opacity via classe);
    // com reduced-motion ficam todas acesas, sem temporizador.
    const etapas = document.querySelectorAll("[data-lp-etapa]");
    if (etapas.length) {
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            etapas.forEach((el) => el.classList.add("is-ativa"));
        } else {
            let atual = 0;
            const acende = () => {
                etapas.forEach((el, i) => el.classList.toggle("is-ativa", i <= atual));
                atual = (atual + 1) % etapas.length;
            };
            acende();
            setInterval(acende, 1400);
        }
    }
}

/* ===== Combobox próprio (substitui o select nativo) ===== */
function filtrarOpcoesCombo(combo, termo) {
    const t = termo.trim().toLowerCase();
    combo.querySelectorAll("[data-combo-option]").forEach((op) => {
        op.hidden = t !== "" && !op.textContent.toLowerCase().includes(t);
    });
}
function sincronizarCombo(input) {
    const combo = input.closest("[data-combo]");
    if (!combo) return;
    const rotulo = combo.querySelector("[data-combo-label]");
    let texto = input.dataset.label || "";
    combo.querySelectorAll("[data-combo-option]").forEach((op) => {
        const ativo = op.getAttribute("data-value") === input.value;
        op.classList.toggle("active", ativo);
        op.setAttribute("aria-selected", String(ativo));
        if (ativo) texto = op.textContent.trim();
    });
    if (rotulo && texto) rotulo.textContent = texto;
    input.dataset.label = texto;
    const btn = combo.querySelector("[data-combo-btn]");
    const campo = combo.dataset.fieldLabel || "";
    if (btn && campo && texto)
        btn.setAttribute("aria-label", campo + ": " + texto);
}
window.syncCombobox = sincronizarCombo;
function initCombobox() {
    const fecharCombos = (exceto) => {
        document.querySelectorAll("[data-combo]").forEach((combo) => {
            if (combo === exceto) return;
            const menu = combo.querySelector("[data-combo-menu]");
            const btn = combo.querySelector("[data-combo-btn]");
            if (menu) menu.hidden = true;
            if (btn) btn.setAttribute("aria-expanded", "false");
        });
    };
    document.addEventListener("click", (ev) => {
        const btn = ev.target.closest
            ? ev.target.closest("[data-combo-btn]")
            : null;
        if (btn) {
            const combo = btn.closest("[data-combo]");
            const menu = combo.querySelector("[data-combo-menu]");
            const aberto = !menu.hidden;
            fecharCombos(combo);
            menu.hidden = aberto;
            btn.setAttribute("aria-expanded", String(!aberto));
            if (!aberto) {
                const busca = menu.querySelector("[data-combo-search]");
                if (busca) {
                    busca.value = "";
                    filtrarOpcoesCombo(combo, "");
                    setTimeout(() => busca.focus(), 0);
                }
            }
            return;
        }
        const opcao = ev.target.closest
            ? ev.target.closest("[data-combo-option]")
            : null;
        if (opcao) {
            const combo = opcao.closest("[data-combo]");
            const input = combo.querySelector('input[type="hidden"]');
            input.value = opcao.getAttribute("data-value");
            sincronizarCombo(input);
            input.dispatchEvent(new Event("input", { bubbles: true }));
            input.dispatchEvent(new Event("change", { bubbles: true }));
            fecharCombos();
            const form = combo.closest("form");
            if (combo.dataset.autosubmit === "1" && form) form.requestSubmit();
            return;
        }
        if (!ev.target.closest || !ev.target.closest("[data-combo]"))
            fecharCombos();
    });
    document.addEventListener("keydown", (ev) => {
        if (ev.key === "Escape") fecharCombos();
        if (ev.key === "Enter") {
            const busca = ev.target.closest
                ? ev.target.closest("[data-combo-search]")
                : null;
            if (busca) {
                ev.preventDefault();
                const primeira = busca
                    .closest("[data-combo]")
                    .querySelector("[data-combo-option]:not([hidden])");
                if (primeira) primeira.click();
            }
        }
    });
    document.addEventListener("input", (ev) => {
        const busca = ev.target.closest
            ? ev.target.closest("[data-combo-search]")
            : null;
        if (busca)
            filtrarOpcoesCombo(busca.closest("[data-combo]"), busca.value);
    });
    // Busca do quadro envia ao confirmar (Enter ou sair do campo).
    document.querySelectorAll("[data-filtro-busca]").forEach((input) => {
        input.addEventListener("change", () => {
            const form = input.closest("form");
            if (form) form.requestSubmit();
        });
    });
}

document.addEventListener("DOMContentLoaded", () => {
    initTema();
    initOverlays();
    initCombobox();
    initCountUp();
    initInteracoes();
    document.querySelectorAll("[data-date-br]").forEach((input) => {
        input.addEventListener("input", () => {
            const d = input.value.replace(/\D/g, "").slice(0, 8);
            input.value = [d.slice(0, 2), d.slice(2, 4), d.slice(4)]
                .filter(Boolean)
                .join("/");
        });
    });
    initLanding();
});

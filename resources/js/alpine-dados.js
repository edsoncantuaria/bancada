/** Estado Alpine: confirmação própria do sistema e assistente de abertura de OS. */
export function registrarDadosAlpine(Alpine) {
    Alpine.store("confirm", {
        open: false,
        title: "",
        message: "",
        confirmLabel: "",
        cancelLabel: "",
        danger: false,
        form: null,
        opener: null,

        ask({ title, message, confirmLabel, cancelLabel, danger, form }) {
            Object.assign(this, { title, message, confirmLabel, cancelLabel, danger, form });
            this.opener = document.activeElement;
            this.open = true;
            document.documentElement.classList.add("locked");
            setTimeout(() => document.querySelector("[data-confirm-cancel]")?.focus(), 50);
        },

        close() {
            this.open = false;
            this.form = null;
            if (!document.querySelector("[data-overlay].is-open")) {
                document.documentElement.classList.remove("locked");
            }
            const opener = this.opener;
            this.opener = null;
            setTimeout(() => opener?.focus?.(), 0);
        },

        accept() {
            const form = this.form;
            this.close();
            form?.submit();
        },
    });

    Alpine.data("confirmAction", () => ({
        submitWithConfirm(event) {
            const form = event.target.closest("form");
            if (!form) return;
            event.preventDefault();
            const textos = document.body.dataset;
            Alpine.store("confirm").ask({
                title: form.dataset.confirmTitle || textos.tConfirm,
                message: form.dataset.confirmMessage || textos.tContinue,
                confirmLabel: form.dataset.confirmLabel || textos.tConfirm,
                cancelLabel: textos.tCancel,
                danger: form.hasAttribute("data-confirm-danger"),
                form,
            });
        },
    }));

    Alpine.data("novaOS", (inicial) => ({
        passo: inicial,
        resumo: { cliente: "", aparelho: "", defeito: "", fotos: 0 },

        init() {
            this.$nextTick(() => this.resumir());
        },

        /** Valida o passo atual sem balões do navegador. */
        validar() {
            const campos = this.$refs["passo" + this.passo].querySelectorAll("input, textarea");
            for (const campo of campos) {
                if (!campo.checkValidity()) {
                    campo.focus();
                    return false;
                }
            }
            return true;
        },

        proximo() {
            if (this.validar()) this.passo = Math.min(4, this.passo + 1);
        },

        voltar() {
            this.passo = Math.max(1, this.passo - 1);
        },

        ir(destino) {
            if (destino < this.passo || this.validar()) this.passo = destino;
        },

        resumir() {
            const raiz = this.$root;
            const valor = (nome) => raiz.querySelector(`[name="${nome}"]`)?.value.trim() || "";
            const cliente = raiz.querySelector('[name="cliente_id"]');
            this.resumo = {
                cliente: cliente?.value ? cliente.dataset.label : valor("cliente_nome"),
                aparelho: [valor("tipo"), valor("marca"), valor("modelo")].filter(Boolean).join(" "),
                defeito: valor("defeito_relatado"),
                fotos: raiz.querySelector('[name="fotos[]"]')?.files.length || 0,
            };
        },
    }));
}

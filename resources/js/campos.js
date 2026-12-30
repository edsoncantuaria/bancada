/** Máscaras, mensagens de validação próprias, arquivos e envio único. */
const digitos = (valor) => valor.replace(/\D/g, "");

const MASCARAS = {
    phone(valor) {
        const d = digitos(valor).slice(0, 11);
        if (d.length < 3) return d;
        const corte = d.length > 10 ? 7 : 6;
        return `(${d.slice(0, 2)}) ${d.slice(2, corte)}${d.length > corte ? "-" + d.slice(corte) : ""}`;
    },
    doc(valor) {
        const d = digitos(valor).slice(0, 14);
        if (d.length <= 11) {
            return d.replace(/^(\d{3})(\d)/, "$1.$2").replace(/^(\d{3}\.\d{3})(\d)/, "$1.$2").replace(/\.(\d{3})(\d)/, ".$1-$2");
        }
        return d.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{0,2}).*/, "$1.$2.$3/$4-$5").replace(/-$/, "");
    },
    date(valor) {
        const d = digitos(valor).slice(0, 8);
        return [d.slice(0, 2), d.slice(2, 4), d.slice(4)].filter(Boolean).join("/");
    },
    money: (valor) => valor.replace(/[^\d.,]/g, ""),
};

/** "150" vira "150,00"; não transforma o que já foi digitado em centavos. */
function formatarDinheiro(valor) {
    if (!valor) return valor;
    const limpo = valor.includes(",") ? valor.replace(/\./g, "").replace(",", ".") : valor;
    const numero = Number(limpo);
    return Number.isFinite(numero)
        ? numero.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        : valor;
}

function mensagemDe(campo) {
    return campo.closest(".campo, .check-item")?.querySelector("[data-erro]");
}

function mostrarErro(campo) {
    campo.setAttribute("aria-invalid", "true");
    const caixa = campo.closest(".campo");
    if (!caixa) return;
    let erro = mensagemDe(campo);
    if (!erro) {
        erro = document.createElement("p");
        erro.className = "field-error";
        erro.dataset.erro = "";
        erro.id = `${campo.id || campo.name}-erro`;
        caixa.append(erro);
        campo.setAttribute("aria-describedby", erro.id);
    }
    const textos = document.body.dataset;
    erro.textContent = campo.validity.valueMissing ? textos.tRequired : textos.tInvalid;
}

export function initCampos() {
    document.addEventListener("input", (event) => {
        const campo = event.target;
        if (!(campo instanceof HTMLInputElement || campo instanceof HTMLTextAreaElement)) return;
        const mascara = campo.dataset.mask || (campo.hasAttribute("data-date-br") ? "date" : null);
        if (mascara) campo.value = MASCARAS[mascara](campo.value);
        if (campo.getAttribute("aria-invalid") && campo.checkValidity()) {
            campo.removeAttribute("aria-invalid");
            mensagemDe(campo)?.remove();
        }
    });
    document.addEventListener("focusout", (event) => {
        if (event.target.dataset?.mask === "money") event.target.value = formatarDinheiro(event.target.value);
    });

    // Sem balões nativos: a mensagem aparece junto do campo, no estilo do sistema.
    document.addEventListener("invalid", (event) => {
        event.preventDefault();
        mostrarErro(event.target);
        const primeiro = event.target.form?.querySelector(":invalid");
        if (primeiro === event.target) event.target.focus();
    }, true);

    document.addEventListener("change", (event) => {
        const campo = event.target;
        if (!campo.matches("[data-arquivo]")) return;
        const saida = campo.closest(".arquivo").querySelector("[data-arquivo-nomes]");
        saida.textContent = [...campo.files].map((f) => f.name).join(", ") || saida.dataset.vazio;
    });

    // Segundo envio do mesmo formulário (clique duplo ou Enter repetido) é descartado.
    document.addEventListener("submit", (event) => {
        const form = event.target;
        if (event.defaultPrevented || form.hasAttribute("data-confirm-title")) return;
        if (form.dataset.enviando) return event.preventDefault();
        const botao = form.querySelector('button[type="submit"]:not(:disabled)');
        if (!botao) return;
        form.dataset.enviando = "1";
        setTimeout(() => {
            botao.disabled = true;
        }, 0);
    });
    window.addEventListener("pageshow", (event) => {
        if (!event.persisted) return;
        document.querySelectorAll("form[data-enviando]").forEach((form) => {
            delete form.dataset.enviando;
            form.querySelectorAll('button[type="submit"]').forEach((botao) => (botao.disabled = false));
        });
    });
}

/** Itens do orçamento e cadastro rápido de peça sem perder o formulário. */
import { escolher } from "./combobox";

function adicionarItem(botao) {
    const corpo = botao.closest("form");
    const lista = corpo.querySelector("[data-itens]");
    const indice = Number(lista.dataset.proximo);
    const modelo = corpo.querySelector("[data-item-modelo]").innerHTML.replaceAll("__i__", String(indice));
    lista.dataset.proximo = String(indice + 1);
    lista.insertAdjacentHTML("beforeend", modelo);
    lista.lastElementChild.querySelector("input.input")?.focus();
}

function incluirOpcao(combo, valor, rotulo) {
    const opcao = document.createElement("button");
    opcao.type = "button";
    opcao.role = "option";
    opcao.dataset.comboOption = "";
    opcao.dataset.value = valor;
    opcao.textContent = rotulo;
    combo.querySelector(".combo-lista").append(opcao);
}

async function salvarPeca(caixa) {
    const status = caixa.querySelector("[data-peca-status]");
    const form = caixa.closest("form");
    const corpo = new FormData();
    corpo.set("_token", form.querySelector('[name="_token"]').value);
    corpo.set("minimo", "0");
    caixa.querySelectorAll("[data-campo]").forEach((campo) => corpo.set(campo.dataset.campo, campo.value));
    try {
        const resposta = await fetch(caixa.dataset.url, { method: "POST", body: corpo, headers: { Accept: "application/json" } });
        const dados = await resposta.json();
        if (!resposta.ok) throw new Error(Object.values(dados.errors || {}).flat()[0] || dados.message);

        const valor = String(dados.id);
        form.querySelectorAll("[data-peca-select]").forEach((input) => incluirOpcao(input.closest("[data-combo]"), valor, dados.label));
        // O modelo de novos itens também precisa conhecer a peça.
        const modelo = form.querySelector("[data-item-modelo]");
        const combo = modelo.content.querySelector("[data-peca-select]")?.closest("[data-combo]");
        if (combo) incluirOpcao(combo, valor, dados.label);

        const alvo = [...form.querySelectorAll("[data-itens] [data-item]")].find((item) => !item.querySelector("[data-peca-select]").value)
            || form.querySelector("[data-itens] [data-item]:last-child");
        escolher(alvo.querySelector("[data-peca-select]"), valor);
        escolher(alvo.querySelector('input[name$="[tipo]"]'), "peca");
        const descricao = alvo.querySelector('input[name$="[descricao]"]');
        if (!descricao.value) descricao.value = corpo.get("nome");
        const preco = alvo.querySelector('input[name$="[valor_unitario]"]');
        if (!preco.value) preco.value = corpo.get("venda");
        status.textContent = caixa.dataset.tSaved;
    } catch (erro) {
        status.textContent = erro.message || caixa.dataset.tError;
    }
}

export function initOrcamento() {
    document.addEventListener("click", (event) => {
        const adicionar = event.target.closest("[data-item-adicionar]");
        if (adicionar) return adicionarItem(adicionar);

        const remover = event.target.closest("[data-item-remover]");
        if (remover) return remover.closest("[data-item]").remove();

        const salvar = event.target.closest("[data-peca-salvar]");
        if (salvar) salvarPeca(salvar.closest("[data-peca-rapida]"));
    });
}

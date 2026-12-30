/** Consulta de CNPJ com tentativa repetida; resposta antiga não sobrescreve a recente. */
export function initCnpj() {
    document.querySelectorAll("[data-cnpj]").forEach((caixa) => {
        const campo = caixa.querySelector("#cnpj_cpf");
        const status = caixa.querySelector("[data-cnpj-status]");
        const buscar = caixa.querySelector("[data-cnpj-buscar]");
        const repetir = caixa.querySelector("[data-cnpj-repetir]");
        let pedido = 0;

        const preencher = (dados) => {
            const alvos = {
                [caixa.dataset.preencher || "nome"]: dados.tradeName || dados.legalName,
                endereco: dados.address,
                telefone_whatsapp: dados.phone,
            };
            for (const [id, valor] of Object.entries(alvos)) {
                const alvo = document.getElementById(id);
                if (alvo && valor && !alvo.value) {
                    alvo.value = valor;
                    alvo.dispatchEvent(new Event("input", { bubbles: true }));
                }
            }
        };

        const consultar = async () => {
            const meu = ++pedido;
            repetir.hidden = true;
            buscar.disabled = true;
            status.textContent = caixa.dataset.tLoading;
            try {
                const cnpj = campo.value.replace(/\D/g, "") || "0";
                const resposta = await fetch(`/consulta/cnpj/${cnpj}`, { headers: { Accept: "application/json" } });
                const dados = await resposta.json();
                if (meu !== pedido) return;
                if (!resposta.ok) throw new Error(dados.message);
                preencher(dados);
                status.textContent = `${caixa.dataset.tFound} ${dados.legalName}`;
            } catch (erro) {
                if (meu !== pedido) return;
                status.textContent = erro.message || caixa.dataset.tError;
                repetir.hidden = false;
            } finally {
                if (meu === pedido) buscar.disabled = false;
            }
        };

        buscar.addEventListener("click", consultar);
        repetir.addEventListener("click", consultar);
    });
}

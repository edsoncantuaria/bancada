import { test, expect, type Page } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";

const SENHA = "senha-demo-1234";

async function checkA11y(page: Page, name: string) {
    await page.addStyleTag({
        content:
            "*, *::before, *::after { transition: none !important; animation: none !important; }",
    });
    await page.waitForTimeout(150);
    const results = await new AxeBuilder({ page }).analyze();
    const violations = results.violations.map((v) => ({
        id: v.id,
        impact: v.impact,
        nodes: v.nodes.length,
        help: v.help,
        alvos: v.nodes.map((n) => n.target),
    }));
    expect(violations, `Violações de acessibilidade em ${name}`).toEqual([]);
}

async function noHorizontalOverflow(page: Page, label: string) {
    const overflow = await page.evaluate(() => ({
        diff:
            document.documentElement.scrollWidth -
            document.documentElement.clientWidth,
    }));
    expect(
        overflow.diff,
        `Overflow horizontal em ${label}: ${JSON.stringify(overflow)}`,
    ).toBeLessThanOrEqual(2);
}

// Todas as páginas de um teste escrevem na mesma lista, afirmada no fim.
function watchProblemas(page: Page, erros: string[] = [], onde = "principal") {
    page.on("console", (m) => {
        if (m.type() === "error") erros.push(`${onde} console: ${m.text()}`);
    });
    page.on("pageerror", (e) => erros.push(`${onde} pageerror: ${String(e)}`));
    page.on("dialog", async (dialog) => {
        erros.push(`${onde} dialog nativo: ${dialog.type()}`);
        await dialog.dismiss();
    });
    return erros;
}

async function login(page: Page, email: string) {
    await page.goto("/entrar");
    await page.getByLabel("E-mail").fill(email);
    await page.getByLabel("Senha").fill(SENHA);
    await page.getByRole("button", { name: "Entrar" }).click();
    await page.waitForURL("**/painel");
}

async function sair(page: Page) {
    await page.getByRole("button", { name: "Sair" }).click();
    await page.waitForURL("**/");
}

async function irAba(page: Page, nome: string) {
    await page.getByRole("button", { name: nome, exact: true }).click();
}

async function moverPara(page: Page, destino: string) {
    await page.getByRole("button", { name: "Mover para" }).click();
    await page.getByRole("option", { name: destino }).click();
}

async function escolherCombo(page: Page, rotulo: string, opcao: string) {
    await page.getByRole("button", { name: rotulo }).click();
    await page.getByRole("option", { name: opcao }).click();
}

async function criarOS(
    page: Page,
    cliente: string,
    defeito: string,
): Promise<string> {
    await page.goto("/os/nova");
    await expect(page.getByRole("heading", { name: "Nova OS" })).toBeVisible();
    await page.getByLabel("Nome do cliente").fill(cliente);
    await page.getByLabel("WhatsApp").fill("11988887777");
    await page.getByRole("button", { name: "Próximo" }).click();
    await page.getByLabel("Tipo").fill("Celular");
    await page.getByLabel("Marca").fill("Samsung");
    await page.getByLabel("Modelo").fill("Galaxy S23");
    await page.getByRole("button", { name: "Próximo" }).click();
    await page.getByLabel("Defeito relatado").fill(defeito);
    await page.getByRole("button", { name: "Próximo" }).click();
    await page.getByRole("button", { name: "Abrir OS" }).click();
    await page.waitForURL(/\/os\/\d+$/);
    return page.url();
}

async function salvarDiagnostico(page: Page, texto: string) {
    await page.getByLabel("O que foi encontrado").fill(texto);
    await page.getByRole("button", { name: "Salvar diagnóstico" }).click();
    await expect(page.getByText("Diagnóstico salvo.")).toBeVisible();
    await expect(page.getByText("REGISTRADO", { exact: true })).toBeVisible();
}

async function lancarOrcamento(page: Page, descricao: string, valor: string) {
    await irAba(page, "Orçamento");
    await page
        .getByRole("button", { name: "Novo orçamento / nova versão" })
        .click();
    await escolherCombo(page, "Tipo", "Serviço");
    await page.locator('input[name="itens[0][descricao]"]').fill(descricao);
    await page.locator('input[name="itens[0][quantidade]"]').fill("1");
    await page.locator('input[name="itens[0][valor_unitario]"]').fill(valor);
    await page.getByRole("button", { name: "Salvar orçamento" }).click();
    await expect(
        page.getByText("Orçamento salvo como rascunho."),
    ).toBeVisible();
    await irAba(page, "Orçamento");
    await page
        .getByRole("button", { name: "Enviar orçamento ao cliente" })
        .click();
    await expect(page.getByText("Orçamento enviado.")).toBeVisible();
}

async function linkPublico(page: Page): Promise<string> {
    await irAba(page, "Orçamento");
    const href = await page
        .getByRole("link", { name: /\/orcamento\// })
        .first()
        .getAttribute("href");
    expect(href, "Link público do orçamento deve existir").toBeTruthy();
    return href!;
}

async function linkRecibo(page: Page, indice: number): Promise<string> {
    await irAba(page, "Pagamentos");
    const href = await page
        .getByRole("link", { name: "RECIBO PDF" })
        .nth(indice)
        .getAttribute("href");
    expect(href, `Link do recibo ${indice} deve existir`).toBeTruthy();
    return href!;
}

async function conferirPdf(page: Page, url: string, nome: string) {
    const res = await page.request.get(url);
    expect(res.status(), `PDF ${nome} deve responder 200`).toBe(200);
    expect(res.headers()["content-type"], `Content-Type do ${nome}`).toContain(
        "application/pdf",
    );
    const corpo = await res.body();
    expect(
        corpo.subarray(0, 5).toString("ascii"),
        `Magic bytes do ${nome}`,
    ).toBe("%PDF-");
    expect(corpo.length, `${nome} não pode ser vazio`).toBeGreaterThan(500);
}

test("ciclo completo: OS → diagnóstico → orçamento → aprovação → entrada 50% → conserto → pronto → resto + entrega com recibo → garantia", async ({
    browser,
}) => {
    test.setTimeout(240_000);
    const ctx = await browser.newContext({
        viewport: { width: 1440, height: 900 },
    });
    const page = await ctx.newPage();
    const problemas = watchProblemas(page);

    // ── 01 Recebido: criação da OS ────────────────────────────────────────
    await login(page, "atendente@bancada.local");
    const urlOS = await criarOS(
        page,
        "Cliente Ciclo Completo",
        "Não liga e aquece muito",
    );
    await expect(page.getByRole("heading", { name: /OS-\d+/ })).toBeVisible();
    await expect(page.getByText("Diagnóstico técnico")).toBeVisible();
    await expect(page.getByText("PENDENTE", { exact: true })).toBeVisible();
    await checkA11y(page, "os-recebido");
    await noHorizontalOverflow(page, "os-recebido");

    // ── 02 Em diagnóstico: registro do diagnóstico ────────────────────────
    await moverPara(page, "Em diagnóstico");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(page.getByText("Status atualizado.")).toBeVisible();
    await salvarDiagnostico(
        page,
        "Placa com umidade e conector de carga oxidado; limpeza ultrassônica e troca do conector.",
    );

    // ── 03 Aguardando aprovação: orçamento técnico ────────────────────────
    await sair(page);
    await login(page, "tecnico@bancada.local");
    await page.goto(urlOS);
    await lancarOrcamento(
        page,
        "Limpeza de placa e troca do conector de carga",
        "180,00",
    );
    const hrefOrc = await linkPublico(page);

    // ── Aprovação pelo link público ───────────────────────────────────────
    const pubPage = await ctx.newPage();
    watchProblemas(pubPage, problemas, "orcamento-publico");
    await pubPage.goto(hrefOrc);
    await expect(
        pubPage.getByRole("heading", { name: /Orçamento OS-/ }),
    ).toBeVisible();
    await expect(
        pubPage.getByText(
            "A forma de pagamento e a entrada são combinadas com a oficina.",
        ),
    ).toBeVisible();
    await checkA11y(pubPage, "orcamento-publico");
    await noHorizontalOverflow(pubPage, "orcamento-publico");
    await pubPage.getByRole("button", { name: "Aprovar conserto" }).click();
    await pubPage
        .getByRole("alertdialog")
        .getByRole("button", { name: "Aprovar" })
        .click();
    await expect(
        pubPage.getByText("Orçamento aprovado. A assistência já foi avisada."),
    ).toBeVisible();
    await pubPage.close();

    // ── 04 Aprovado: plano entrada 50% + baixa da entrada ─────────────────
    await sair(page);
    await login(page, "dono@bancada.local");
    await page.goto(urlOS);
    await expect(page.locator(".page-head .selo")).toContainText("Aprovado");
    await expect(page.locator("#pagamentos .pagto-resumo")).toContainText(
        "Total",
    );
    await expect(page.locator("#pagamentos .pagto-resumo")).toContainText(
        "R$ 180,00",
    );
    await checkA11y(page, "os-aprovado");
    await noHorizontalOverflow(page, "os-aprovado");

    await irAba(page, "Pagamentos");
    await page.getByText("Definir plano", { exact: true }).click();
    await page.getByRole("button", { name: /Plano:/ }).click();
    await page
        .getByRole("option", { name: "Entrada 50% + restante na entrega" })
        .click();
    await page.getByRole("button", { name: "Gerar parcelas" }).click();
    await expect(page.getByText("Plano de pagamento definido.")).toBeVisible();
    await irAba(page, "Pagamentos");
    await expect(
        page.getByText("Plano: Entrada 50% + restante na entrega"),
    ).toBeVisible();
    await expect(
        page.getByRole("cell", { name: "Entrada (50%)" }),
    ).toBeVisible();
    await expect(page.getByRole("cell", { name: "Restante" })).toBeVisible();
    await expect(
        page.getByRole("row", { name: /Entrada \(50%\)/ }),
    ).toContainText("R$ 90,00");
    await expect(page.getByRole("row", { name: /Restante/ })).toContainText(
        "R$ 90,00",
    );

    const linhaEntrada = page.getByRole("row", { name: /Entrada \(50%\)/ });
    await linhaEntrada.getByRole("button", { name: "Dar baixa" }).click();
    await expect(
        page.getByText(/Pagamento REC-\d{4} registrado: R\$ 90,00\./),
    ).toBeVisible();
    await expect(page.locator("#pagamentos .pagto-resumo")).toContainText(
        "R$ 90,00",
    );
    await irAba(page, "Pagamentos");
    await expect(
        page.getByRole("row", { name: /Entrada \(50%\)/ }),
    ).toContainText("Paga");

    // ── 05 Em conserto → 06 Pronto (checklist + laudo travando) ───────────
    await sair(page);
    await login(page, "tecnico@bancada.local");
    await page.goto(urlOS);
    await moverPara(page, "Em conserto");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(page.getByText("Status atualizado.")).toBeVisible();

    await moverPara(page, "Pronto");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(
        page.getByText(
            "Conclua os 6 testes do checklist de saída antes de marcar a OS como Pronto.",
        ),
    ).toBeVisible();
    await irAba(page, "Saída");
    for (const label of [
        "Liga e inicializa sem falhas",
        "Display, brilho e toque conferidos",
        "Carga e consumo na fonte estáveis",
        "Áudio, alto-falante e microfone ok",
        "Câmeras, Wi-Fi e sensores ok",
        "Limpeza final e lacre de garantia",
    ]) {
        await page.getByLabel(label).check();
    }
    await page
        .getByLabel("Laudo técnico (sai no termo de entrega)")
        .fill("Placa limpa, conector trocado e testado na fonte.");
    await page
        .getByRole("button", { name: "Salvar laudo e checklist" })
        .click();
    await expect(
        page.getByText("Laudo e checklist de saída salvos."),
    ).toBeVisible();
    await moverPara(page, "Pronto");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(page.getByText("Status atualizado.")).toBeVisible();

    // ── 07 Entrega: resto + confirmação num só passo ──────────────────────
    await sair(page);
    await login(page, "atendente@bancada.local");
    await page.goto(urlOS);
    await irAba(page, "Saída");
    await expect(
        page.locator('section[aria-labelledby="sec-entrega"] .selo'),
    ).toHaveText(/FALTA R\$ 90,00/);
    await expect(page.getByLabel("Valor recebido (R$)")).toHaveValue("90,00");
    await checkA11y(page, "os-pronto-entrega");
    await noHorizontalOverflow(page, "os-pronto-entrega");
    await page.getByRole("button", { name: "Confirmar entrega" }).click();
    await expect(page.getByText("Entrega registrada.")).toBeVisible();
    await expect(page.locator(".decisao-banner")).toContainText(
        "Recebido: R$ 180,00",
    );

    // ── Pagamentos registrados + recibos PDF abrem ────────────────────────
    await irAba(page, "Pagamentos");
    await expect(
        page.locator("#pagamentos .selo", { hasText: "QUITADA" }),
    ).toBeVisible();
    const tabelaParcelas = page.locator("#pagamentos table").first();
    const tabelaPagamentos = page.locator("#pagamentos table").nth(1);
    await expect(
        tabelaParcelas.getByRole("row", { name: /Entrada \(50%\)/ }),
    ).toContainText("Paga");
    await expect(
        tabelaParcelas.getByRole("row", { name: /Restante/ }),
    ).toContainText("Paga");
    await expect(
        tabelaPagamentos.getByRole("row", { name: /Entrada/ }),
    ).toContainText(/REC-\d{4}/);
    await expect(
        tabelaPagamentos.getByRole("row", { name: /Restante/ }),
    ).toContainText(/REC-\d{4}/);
    const hrefRec1 = await linkRecibo(page, 0);
    const hrefRec2 = await linkRecibo(page, 1);
    await conferirPdf(page, hrefRec1, "recibo 1");
    await conferirPdf(page, hrefRec2, "recibo 2");
    await conferirPdf(
        page,
        `/os/${new URL(urlOS).pathname.split("/").pop()}/documentos/entrega.pdf`,
        "termo de entrega",
    );

    // ── Garantia: reabertura cria nova OS em Recebido ─────────────────────
    await page.getByRole("button", { name: "Reabrir por garantia" }).click();
    const alerta = page.getByRole("alertdialog");
    await expect(alerta).toBeVisible();
    await alerta.getByRole("button", { name: "Reabrir" }).click();
    await page.waitForURL(/\/os\/\d+$/);
    await expect(page.getByText(/Garantia aberta como OS-\d+\./)).toBeVisible();
    await expect(
        page.getByText(/Reabertura por garantia da OS original #\d+\./),
    ).toBeVisible();
    await expect(page.locator(".page-head .selo")).toContainText("Recebido");
    const urlGarantia = page.url();
    expect(urlGarantia).not.toBe(urlOS);
    await checkA11y(page, "os-garantia");

    await ctx.close();

    // ── Ficha da OS entregue em claro/escuro, 360 e 768 px ────────────────
    for (const scheme of ["light", "dark"] as const) {
        const c = await browser.newContext({
            viewport: { width: 1440, height: 900 },
            colorScheme: scheme,
        });
        const p = await c.newPage();
        watchProblemas(p, problemas, `entregue-${scheme}`);
        await login(p, "dono@bancada.local");
        await p.goto(urlOS);
        await expect(p.locator(".page-head .selo")).toContainText("Entregue");
        await irAba(p, "Pagamentos");
        await expect(p.locator("#sec-pagamentos")).toBeVisible();
        await checkA11y(p, `os-entregue-${scheme}`);
        await noHorizontalOverflow(p, `os-entregue-${scheme}`);
        await c.close();
    }

    for (const [w, h] of [
        [360, 780],
        [768, 900],
    ] as const) {
        const c = await browser.newContext({
            viewport: { width: w, height: h },
        });
        const p = await c.newPage();
        watchProblemas(p, problemas, `entregue-${w}`);
        await login(p, "dono@bancada.local");
        await p.goto(urlOS);
        await irAba(p, "Pagamentos");
        await expect(p.locator("#sec-pagamentos")).toBeVisible();
        await noHorizontalOverflow(p, `os-entregue-${w}`);
        await checkA11y(p, `os-entregue-${w}`);
        await p.goto(urlGarantia);
        await expect(
            p.getByText(/Reabertura por garantia da OS original/),
        ).toBeVisible();
        await noHorizontalOverflow(p, `os-garantia-${w}`);
        await c.close();
    }

    expect(problemas).toEqual([]);
});

test("ciclo recusado: orçamento recusado → pronto → entrega R$ 0,00", async ({
    browser,
}) => {
    test.setTimeout(180_000);
    const ctx = await browser.newContext({
        viewport: { width: 1440, height: 900 },
    });
    const page = await ctx.newPage();
    const problemas = watchProblemas(page);

    await login(page, "dono@bancada.local");
    const urlOS = await criarOS(
        page,
        "Cliente Recusa Orçamento",
        "Sem imagem após queda",
    );

    // diagnóstico + orçamento (dono pode tudo)
    await salvarDiagnostico(
        page,
        "Trincado além do reparo econômico; placa íntegra. Recomendada a retirada sem conserto.",
    );
    await lancarOrcamento(page, "Diagnóstico completo e devolução", "80,00");
    const hrefOrc = await linkPublico(page);

    // recusa pelo link público
    const pubPage = await ctx.newPage();
    watchProblemas(pubPage, problemas, "orcamento-publico");
    await pubPage.goto(hrefOrc);
    await expect(
        pubPage.getByRole("heading", { name: /Orçamento OS-/ }),
    ).toBeVisible();
    await pubPage.getByRole("button", { name: "Recusar", exact: true }).click();
    await pubPage
        .getByRole("alertdialog")
        .getByRole("button", { name: "Recusar" })
        .click();
    await expect(
        pubPage.getByText("Orçamento recusado. A assistência já foi avisada."),
    ).toBeVisible();
    await pubPage.close();

    // OS em Recusado: nada a cobrar
    await page.goto(urlOS);
    await expect(page.locator(".page-head .selo")).toContainText("Recusado");
    await irAba(page, "Pagamentos");
    await expect(
        page.getByText(
            "Orçamento recusado: nada a cobrar; a retirada é sem custo.",
        ),
    ).toBeVisible();
    await checkA11y(page, "os-recusado");
    await noHorizontalOverflow(page, "os-recusado");

    // Recusado → Pronto (sem checklist, pois não passou por conserto)
    await moverPara(page, "Pronto");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(page.getByText("Status atualizado.")).toBeVisible();

    // Entrega com R$ 0,00: sem exigir pagamento
    await irAba(page, "Saída");
    await expect(
        page.getByText(
            "Sem valor a cobrar: a entrega é registrada com R$ 0,00.",
        ),
    ).toBeVisible();
    await page.getByRole("button", { name: "Confirmar entrega" }).click();
    await expect(page.getByText("Entrega registrada.")).toBeVisible();
    await expect(page.locator(".decisao-banner")).toContainText("Sem cobrança");
    await expect(page.locator(".decisao-banner")).toContainText("R$ 0,00");
    await irAba(page, "Pagamentos");
    await expect(page.getByText("Nenhum pagamento registrado.")).toBeVisible();
    await conferirPdf(
        page,
        `/os/${new URL(urlOS).pathname.split("/").pop()}/documentos/entrega.pdf`,
        "termo de entrega recusado",
    );

    expect(problemas).toEqual([]);
    await ctx.close();
});

test("prefers-reduced-motion: trilho estático na ficha da OS com pagamentos", async ({
    browser,
}) => {
    const ctx = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        reducedMotion: "reduce",
    });
    const page = await ctx.newPage();
    const problemas = watchProblemas(page);
    await login(page, "dono@bancada.local");
    await page.goto("/os/6");
    await expect(page.locator(".trilho .estacao.atual")).toHaveCount(1);
    const animName = await page
        .locator(".trilho .estacao.atual")
        .evaluate((el) => getComputedStyle(el).animationName);
    expect(animName).toBe("none");
    await irAba(page, "Pagamentos");
    await expect(page.locator("#sec-pagamentos")).toBeVisible();
    expect(problemas).toEqual([]);
    await ctx.close();
});

test("balcão: aprovação por telefone cobra o total, duplo clique não duplica e cancelamento com dinheiro é bloqueado", async ({
    browser,
}) => {
    test.setTimeout(180_000);
    const ctx = await browser.newContext({
        viewport: { width: 1440, height: 900 },
    });
    const page = await ctx.newPage();
    const problemas = watchProblemas(page);

    await login(page, "dono@bancada.local");
    const urlOS = await criarOS(
        page,
        "Cliente Aprovação Balcão",
        "Alto-falante mudo",
    );
    await salvarDiagnostico(
        page,
        "Alto-falante inferior rompido; substituição simples.",
    );
    await lancarOrcamento(page, "Troca do alto-falante", "300,00");

    await expect(
        page.getByText("registra a aprovação do orçamento v1 em seu nome"),
    ).toBeVisible();
    await checkA11y(page, "os-aguardando-balcao");
    await moverPara(page, "Aprovado");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(
        page.getByText("aprovado pelo cliente, registrado no balcão"),
    ).toBeVisible();
    await expect(page.locator("#pagamentos .pagto-resumo")).toContainText(
        "R$ 300,00",
    );

    await irAba(page, "Pagamentos");
    await page.getByText("Registrar pagamento", { exact: true }).click();
    await page.locator("#pg-valor").fill("100,00");
    await page
        .getByRole("button", { name: "Registrar", exact: true })
        .dblclick();
    await expect(
        page.getByText(/Pagamento REC-\d{4} registrado: R\$ 100,00\./),
    ).toBeVisible();
    await page.goto(urlOS);
    await irAba(page, "Pagamentos");
    await expect(page.getByRole("link", { name: "RECIBO PDF" })).toHaveCount(1);

    await moverPara(page, "Cancelado");
    await page
        .getByLabel("Motivo do cancelamento (se cancelar)")
        .fill("Cliente desistiu");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(
        page.getByText(
            "O dono precisa estornar em Pagamentos antes de cancelar.",
        ),
    ).toBeVisible();
    await expect(page.locator(".page-head .selo")).toContainText("Aprovado");
    await noHorizontalOverflow(page, "os-cancelamento-bloqueado");

    expect(problemas).toEqual([]);
    await ctx.close();
});

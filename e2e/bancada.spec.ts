import { test, expect, type Page } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";
import fs from "node:fs";

async function checkA11y(page: Page, name: string) {
    // transições de cor em andamento geram contraste intermediário (falso positivo intermitente do axe)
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
    }));
    expect(violations, `Violações de acessibilidade em ${name}`).toEqual([]);
}

async function noHorizontalOverflow(page: Page) {
    const overflow = await page.evaluate(() => {
        const el = document.documentElement;
        return {
            scrollWidth: el.scrollWidth,
            clientWidth: el.clientWidth,
            diff: el.scrollWidth - el.clientWidth,
        };
    });
    expect(
        overflow.diff,
        `Overflow horizontal: ${JSON.stringify(overflow)}`,
    ).toBeLessThanOrEqual(2);
}

async function login(page: Page, email: string, senha: string) {
    await page.goto("/entrar");
    await page.getByLabel("E-mail").fill(email);
    await page.getByLabel("Senha").fill(senha);
    await page.getByRole("button", { name: "Entrar" }).click();
    await page.waitForURL("**/painel");
}

async function abrirNovaOS(
    page: Page,
    opts: {
        cliente: string;
        whatsapp: string;
        tipo: string;
        marca: string;
        modelo: string;
        defeito: string;
        urgente?: boolean;
    },
) {
    await page.goto("/os/nova");
    await expect(page.getByRole("heading", { name: "Nova OS" })).toBeVisible();
    // Passo 1
    await page.getByLabel("Nome do cliente").fill(opts.cliente);
    await page.getByLabel("WhatsApp").fill(opts.whatsapp);
    await page.getByRole("button", { name: "Próximo" }).click();
    // Passo 2
    await page.getByLabel("Tipo").fill(opts.tipo);
    await page.getByLabel("Marca").fill(opts.marca);
    await page.getByLabel("Modelo").fill(opts.modelo);
    await page.getByRole("button", { name: "Próximo" }).click();
    // Passo 3
    await page.getByLabel("Defeito relatado").fill(opts.defeito);
    if (opts.urgente) await escolherCombo(page, "Prioridade", "Urgente");
    await page.getByRole("button", { name: "Próximo" }).click();
    // Passo 4
    await page.getByRole("button", { name: "Abrir OS" }).click();
    await page.waitForURL(/\/os\//);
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

function watchNoNativeDialogs(page: Page) {
    const dialogs: string[] = [];
    page.on("dialog", async (dialog) => {
        dialogs.push(dialog.type());
        await dialog.dismiss();
    });
    return dialogs;
}

test("fluxo completo, telas, a11y e regras", async ({ page, browser }) => {
    test.setTimeout(120000);
    const dialogs = watchNoNativeDialogs(page);

    // Landing
    await page.goto("/");
    await expect(page.locator("#lp-titulo")).toBeVisible();
    // axe da landing roda em e2e/landing.spec.ts, depois que as revelações terminam (opacidade final)
    await noHorizontalOverflow(page);

    // Login
    await page.goto("/entrar");
    await expect(page.getByRole("heading", { name: "Entrar" })).toBeVisible();
    await checkA11y(page, "login");
    await noHorizontalOverflow(page);

    // Esqueci senha
    await page.goto("/esqueci-senha");
    await expect(
        page.getByRole("heading", { name: "Recuperar senha" }),
    ).toBeVisible();
    await checkA11y(page, "esqueci");
    await noHorizontalOverflow(page);

    // Cadastro
    await page.goto("/cadastro");
    await expect(
        page.getByRole("heading", { name: "Criar conta" }),
    ).toBeVisible();
    await checkA11y(page, "cadastro");
    await noHorizontalOverflow(page);

    // Login como atendente
    await login(page, "atendente@bancada.local", "senha-demo-1234");
    await expect(page.getByRole("heading", { name: "Painel" })).toBeVisible();
    await checkA11y(page, "painel");
    await noHorizontalOverflow(page);
    await page.screenshot({
        path: "docs/screenshots/quadro.png",
        fullPage: true,
    });

    // Nova OS - cada passo
    await page.goto("/os/nova");
    await expect(page.getByRole("heading", { name: "Nova OS" })).toBeVisible();
    await expect(page.getByText("Passo 1 de 4")).toBeVisible();
    await checkA11y(page, "nova-os-passo1");
    await noHorizontalOverflow(page);
    await page.screenshot({
        path: "docs/screenshots/nova-os.png",
        fullPage: true,
    });
    await page.getByLabel("Nome do cliente").fill("Cliente E2E");
    await page.getByLabel("WhatsApp").fill("11999998888");
    await page.getByRole("button", { name: "Próximo" }).click();
    await expect(page.getByText("Passo 2 de 4")).toBeVisible();
    await checkA11y(page, "nova-os-passo2");
    await page.getByLabel("Tipo").fill("Celular");
    await page.getByLabel("Marca").fill("Samsung");
    await page.getByLabel("Modelo").fill("A54");
    await page.getByRole("button", { name: "Próximo" }).click();
    await expect(page.getByText("Passo 3 de 4")).toBeVisible();
    await checkA11y(page, "nova-os-passo3");
    await page.getByLabel("Defeito relatado").fill("Não carrega");
    await page.getByLabel("Tela trincada").check();
    await page.getByRole("button", { name: "Próximo" }).click();
    await expect(page.getByText("Passo 4 de 4")).toBeVisible();
    await checkA11y(page, "nova-os-passo4");
    await page.getByRole("button", { name: "Abrir OS" }).click();
    await page.waitForURL(/\/os\//);
    const urlOsCriada = page.url();
    await expect(page.getByRole("heading", { name: /OS-\d+/ })).toBeVisible();
    await checkA11y(page, "detalhe-os");
    await noHorizontalOverflow(page);
    await page.screenshot({
        path: "docs/screenshots/detalhe.png",
        fullPage: true,
    });

    // Detalhe da OS - abas (Resumo por padrão, demais sob demanda)
    await expect(page.getByRole("heading", { name: "Resumo" })).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "Checklist de entrada" }),
    ).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "Linha do tempo" }),
    ).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "Avisar cliente" }),
    ).toBeVisible();
    await irAba(page, "Orçamento");
    await expect(
        page.getByRole("heading", { name: "Orçamento" }),
    ).toBeVisible();
    await irAba(page, "Pagamentos");
    await expect(page.locator("#sec-pagamentos")).toBeVisible();
    await irAba(page, "Saída");
    await expect(
        page.getByRole("heading", { name: "Laudo e checklist de saída" }),
    ).toBeVisible();
    await irAba(page, "Fotos/Docs");
    await expect(page.getByRole("heading", { name: "Fotos" })).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "Documentos" }),
    ).toBeVisible();

    // Fluxo orçamento/aprovação
    await page.getByRole("button", { name: "Sair" }).click();
    await login(page, "tecnico@bancada.local", "senha-demo-1234");
    await page.goto(urlOsCriada);
    await expect(page.getByRole("heading", { name: /OS-\d+/ })).toBeVisible();

    // trava v1: o orçamento só segue ao cliente com o diagnóstico técnico registrado
    await page
        .getByLabel("O que foi encontrado")
        .fill("Conector de carga com mau contato confirmado na fonte.");
    await page.getByRole("button", { name: "Salvar diagnóstico" }).click();
    await expect(page.getByText("Diagnóstico salvo.")).toBeVisible();

    await irAba(page, "Orçamento");
    await page
        .getByRole("button", { name: "Novo orçamento / nova versão" })
        .click();
    await escolherCombo(page, "Tipo", "Serviço");
    await page
        .locator('input[name="itens[0][descricao]"]')
        .fill("Troca de conector");
    await page.locator('input[name="itens[0][quantidade]"]').fill("1");
    await page.locator('input[name="itens[0][valor_unitario]"]').fill("150,00");
    await page.getByRole("button", { name: "Salvar orçamento" }).click();
    await expect(
        page.getByText("Orçamento salvo como rascunho."),
    ).toBeVisible();
    await irAba(page, "Orçamento");
    await page
        .getByRole("button", { name: "Enviar orçamento ao cliente" })
        .click();
    await expect(page.getByText("Orçamento enviado.")).toBeVisible();

    await irAba(page, "Orçamento");
    const link = page.getByRole("link", { name: /\/orcamento\// });
    const href = await link.getAttribute("href");
    expect(href).toBeTruthy();

    // Aprovação pública mobile (token válido) + focus trap do modal
    const mobile = await browser.newContext({
        viewport: { width: 360, height: 740 },
    });
    const mobilePage = await mobile.newPage();
    const mobileDialogs = watchNoNativeDialogs(mobilePage);
    await mobilePage.goto(href!);
    await expect(
        mobilePage.getByRole("heading", { name: /Orçamento OS-/ }),
    ).toBeVisible();
    await checkA11y(mobilePage, "aprovacao-mobile");
    await noHorizontalOverflow(mobilePage);
    await mobilePage.screenshot({
        path: "docs/screenshots/aprovacao-mobile.png",
        fullPage: true,
    });
    await mobilePage.getByRole("button", { name: "Aprovar conserto" }).click();
    const dialog = mobilePage.getByRole("alertdialog");
    await expect(dialog).toBeVisible();
    // focus trap
    await expect(mobilePage.locator("[data-confirm-cancel]")).toBeFocused();
    await mobilePage.keyboard.press("Tab");
    await expect(mobilePage.locator("[data-confirm-accept]")).toBeFocused();
    await mobilePage.keyboard.press("Tab");
    await expect(mobilePage.locator("[data-confirm-cancel]")).toBeFocused();
    await mobilePage.keyboard.press("Shift+Tab");
    await expect(mobilePage.locator("[data-confirm-accept]")).toBeFocused();
    await mobilePage.keyboard.press("Escape");
    await expect(dialog).toBeHidden();
    // abre de novo e confirma
    await mobilePage.getByRole("button", { name: "Aprovar conserto" }).click();
    await mobilePage
        .getByRole("alertdialog")
        .getByRole("button", { name: "Aprovar" })
        .click();
    await expect(
        mobilePage.getByText(
            "Orçamento aprovado. A assistência já foi avisada.",
        ),
    ).toBeVisible();
    // Token já decidido
    await mobilePage.goto(href!);
    await expect(mobilePage.getByText("Orçamento aprovado.")).toBeVisible();
    expect(mobileDialogs).toEqual([]);
    await mobile.close();

    // Técnico conserta, tenta pronto (travado pelo checklist de saída), preenche 6/6 e marca pronto
    await page.reload();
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
        .fill("Conector trocado e testado na fonte.");
    await page
        .getByRole("button", { name: "Salvar laudo e checklist" })
        .click();
    await expect(
        page.getByText("Laudo e checklist de saída salvos."),
    ).toBeVisible();
    await moverPara(page, "Pronto");
    await page.getByRole("button", { name: "Atualizar status" }).click();
    await expect(page.getByText("Status atualizado.")).toBeVisible();

    // Atendente entrega
    await page.getByRole("button", { name: "Sair" }).click();
    await login(page, "atendente@bancada.local", "senha-demo-1234");
    await page.goto(urlOsCriada);
    await escolherCombo(page, "Forma de pagamento do restante", "Pix");
    await page.getByLabel("Valor recebido (R$)").fill("150,00");
    await page.getByRole("button", { name: "Confirmar entrega" }).click();
    await expect(page.getByText("Entrega registrada.")).toBeVisible();

    // Relatórios (dono)
    await page.getByRole("button", { name: "Sair" }).click();
    await login(page, "dono@bancada.local", "senha-demo-1234");
    await page.goto("/relatorios");
    await expect(
        page.getByRole("heading", { name: "Relatórios" }),
    ).toBeVisible();
    await checkA11y(page, "relatorios");
    await noHorizontalOverflow(page);
    await page.screenshot({
        path: "docs/screenshots/relatorios.png",
        fullPage: true,
    });

    // Clientes
    await page.goto("/clientes");
    await expect(page.getByRole("heading", { name: "Clientes" })).toBeVisible();
    await checkA11y(page, "clientes");
    await noHorizontalOverflow(page);

    // Equipe
    await page.goto("/equipe");
    await expect(page.getByRole("heading", { name: "Equipe" })).toBeVisible();
    await checkA11y(page, "equipe");
    await noHorizontalOverflow(page);

    // Configurações
    await page.goto("/configuracoes");
    await expect(
        page.getByRole("heading", { name: "Configurações" }),
    ).toBeVisible();
    await checkA11y(page, "configuracoes");
    await noHorizontalOverflow(page);

    // 404
    await page.goto("/pagina-que-nao-existe");
    await expect(
        page.getByRole("heading", { name: "Página não encontrada." }),
    ).toBeVisible();
    await checkA11y(page, "404");
    await noHorizontalOverflow(page);

    // 403 (técnico tentando acessar configurações)
    await page.goto("/painel");
    // garante logout se ainda estiver logado
    const sair = page.getByRole("button", { name: "Sair" });
    if (await sair.isVisible().catch(() => false)) {
        await sair.click();
        await page.waitForURL("**/");
    }
    await login(page, "tecnico@bancada.local", "senha-demo-1234");
    const resp403 = await page.goto("/configuracoes");
    expect(resp403?.status()).toBe(403);
    await expect(
        page.getByRole("heading", { name: "Acesso não permitido." }),
    ).toBeVisible();
    await checkA11y(page, "403");
    await noHorizontalOverflow(page);

    // Onboarding novo usuário
    const fresh2 = await browser.newContext();
    const freshPage2 = await fresh2.newPage();
    watchNoNativeDialogs(freshPage2);
    await freshPage2.goto("/cadastro");
    await freshPage2.getByLabel("Nome").fill("Novo Dono");
    await freshPage2.getByLabel("E-mail").fill("novo@bancada.local");
    await freshPage2
        .getByLabel("Senha", { exact: true })
        .fill("senha-segura-123");
    await freshPage2.getByLabel("Confirmar senha").fill("senha-segura-123");
    await freshPage2.getByRole("button", { name: "Criar conta" }).click();
    await freshPage2.waitForURL("**/primeiros-passos");
    await expect(
        freshPage2.getByRole("heading", { name: "Configure sua assistência" }),
    ).toBeVisible();
    await checkA11y(freshPage2, "onboarding");
    await noHorizontalOverflow(freshPage2);
    await freshPage2.close();

    expect(dialogs).toEqual([]);
});

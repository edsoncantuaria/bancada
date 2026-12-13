import { test, expect } from "@playwright/test";
import fs from "node:fs";
import path from "node:path";

const OUT = process.env.PAGTO_OUT_DEPOIS ?? "/tmp/bancada-pagto-depois";
const VITRINE = path.resolve("docs/screenshots");

test("capturas depois do pagamento @capturas", async ({ browser }) => {
    test.setTimeout(180_000);
    fs.mkdirSync(OUT, { recursive: true });

    async function abrirPagamentos(pg: typeof page) {
        await pg
            .getByRole("button", { name: "Pagamentos", exact: true })
            .click();
        await expect(pg.locator("#sec-pagamentos")).toBeVisible();
    }

    const ctx = await browser.newContext({
        viewport: { width: 1440, height: 900 },
    });
    const page = await ctx.newPage();
    const erros: string[] = [];
    page.on("console", (m) => {
        if (m.type() === "error") erros.push(m.text());
    });
    page.on("pageerror", (e) => erros.push(String(e)));

    await page.goto("/entrar");
    await page.getByLabel("E-mail").fill("dono@bancada.local");
    await page.getByLabel("Senha").fill("senha-demo-1234");
    await page.getByRole("button", { name: "Entrar" }).click();
    await page.waitForURL("**/painel");

    // Mesmas telas do ANTES + as novas de pagamento (OS 13: plano entrada paga + parcela pendente;
    // OS 14: parcela vencida → "A receber" e cobrança no WhatsApp)
    const shots: Array<[string, string]> = [
        ["painel", "/painel"],
        ["relatorios", "/relatorios"],
        ["os-plano-entrada-pago", "/os/13"],
        ["os-parcela-vencida", "/os/14"],
        ["os-pronto-entrega", "/os/7"],
        ["os-entregue", "/os/8"],
    ];
    for (const [name, url] of shots) {
        await page.goto(url);
        await page.waitForTimeout(900);
        if (url === "/os/13" || url === "/os/14") {
            await abrirPagamentos(page);
            await page.waitForTimeout(300);
        }
        await page.screenshot({
            path: path.join(OUT, `${name}.png`),
            fullPage: true,
        });
    }

    // Vitrine: ficha com a seção de pagamentos completa (entradas de docs/)
    await page.goto("/os/13");
    await page.waitForTimeout(900);
    await abrirPagamentos(page);
    await page.waitForTimeout(300);
    await page.screenshot({
        path: path.join(VITRINE, "os-pagamentos.png"),
        fullPage: true,
    });

    // PDFs: recibo por pagamento (novo) e termo de entrega (regenerado com pagamentos)
    await page.goto("/os/13");
    await page.waitForTimeout(600);
    await abrirPagamentos(page);
    const hrefRecibo = await page
        .getByRole("link", { name: "RECIBO PDF" })
        .first()
        .getAttribute("href");
    expect(hrefRecibo, "Link RECIBO PDF na ficha da OS 13").toBeTruthy();
    const recibo = await page.request.get(hrefRecibo!);
    expect(recibo.status()).toBe(200);
    fs.writeFileSync(
        path.join(OUT, "recibo-pagamento.pdf"),
        await recibo.body(),
    );
    const termo = await page.request.get("/os/8/documentos/entrega.pdf");
    expect(termo.status()).toBe(200);
    fs.writeFileSync(path.join(OUT, "termo-entrega.pdf"), await termo.body());

    await ctx.close();

    // Escuro: painel com "A receber" e ficha com plano de pagamento
    const dark = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        colorScheme: "dark",
    });
    const dp = await dark.newPage();
    dp.on("console", (m) => {
        if (m.type() === "error") erros.push(m.text());
    });
    await dp.goto("/entrar");
    await dp.getByLabel("E-mail").fill("dono@bancada.local");
    await dp.getByLabel("Senha").fill("senha-demo-1234");
    await dp.getByRole("button", { name: "Entrar" }).click();
    await dp.waitForURL("**/painel");
    await dp.waitForTimeout(900);
    await dp.screenshot({
        path: path.join(OUT, "painel-dark.png"),
        fullPage: true,
    });
    await dp.goto("/os/13");
    await dp.waitForTimeout(900);
    await abrirPagamentos(dp);
    await dp.waitForTimeout(300);
    await dp.screenshot({
        path: path.join(OUT, "os-plano-dark.png"),
        fullPage: true,
    });
    await dark.close();

    // Mobile 390: fichas com parcelas e lista de pagamentos
    const mob = await browser.newContext({
        viewport: { width: 390, height: 844 },
    });
    const mp = await mob.newPage();
    mp.on("console", (m) => {
        if (m.type() === "error") erros.push(m.text());
    });
    await mp.goto("/entrar");
    await mp.getByLabel("E-mail").fill("dono@bancada.local");
    await mp.getByLabel("Senha").fill("senha-demo-1234");
    await mp.getByRole("button", { name: "Entrar" }).click();
    await mp.waitForURL("**/painel");
    await mp.goto("/os/13");
    await mp.waitForTimeout(900);
    await abrirPagamentos(mp);
    await mp.waitForTimeout(300);
    await mp.screenshot({
        path: path.join(OUT, "os-plano-mobile.png"),
        fullPage: true,
    });
    await mp.goto("/os/14");
    await mp.waitForTimeout(900);
    await abrirPagamentos(mp);
    await mp.waitForTimeout(300);
    await mp.screenshot({
        path: path.join(OUT, "os-vencida-mobile.png"),
        fullPage: true,
    });
    await mob.close();

    fs.writeFileSync(
        path.join(OUT, "console-errors.json"),
        JSON.stringify(erros, null, 2),
    );
    expect(erros).toEqual([]);
});

import { expect, type Page } from "@playwright/test";

export async function irAba(page: Page, nome: string) {
    await page.getByRole("tab", { name: nome, exact: true }).click();
}

export async function sair(page: Page) {
    await page.getByRole("button", { name: "Menu da conta" }).click();
    await page.getByRole("button", { name: "Sair" }).click();
    await page.waitForURL(/\/$/);
}

/** Abre o modal de status (botão do cabeçalho), escolhe o destino e envia. */
export async function mudarStatus(page: Page, destino: string, motivo?: string) {
    const modal = page.getByRole("dialog", { name: "Mudar status" });
    if (!(await modal.isVisible())) {
        await page.getByRole("button", { name: "Mudar status" }).first().click();
    }
    await modal.getByRole("button", { name: /^Mover para/ }).click();
    await modal.getByRole("option", { name: destino }).click();
    if (motivo) await modal.getByLabel("Motivo do cancelamento (se cancelar)").fill(motivo);
    await modal.getByRole("button", { name: "Atualizar status" }).click();
}

/** Página aberta por link: confirma o cliente pelos 4 últimos dígitos do WhatsApp. */
export async function confirmarIdentidade(page: Page, codigo: string) {
    await page.getByLabel("4 últimos dígitos do WhatsApp cadastrado").fill(codigo);
    await page.getByRole("button", { name: "Confirmar identidade" }).click();
}

export async function preencherSaida(page: Page, laudo: string) {
    await irAba(page, "Diagnóstico e orçamento");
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
    await page.getByLabel("Laudo técnico (sai no termo de entrega)").fill(laudo);
    await page.getByRole("button", { name: "Salvar laudo e checklist" }).click();
    await expect(page.getByText("Laudo e checklist de saída salvos.")).toBeVisible();
}

export async function lancarOrcamento(page: Page, descricao: string, valor: string) {
    await irAba(page, "Diagnóstico e orçamento");
    await page.getByRole("button", { name: /^Novo orçamento/ }).first().click();
    const modal = page.getByRole("dialog", { name: "Novo orçamento / nova versão" });
    await modal.locator('input[name="itens[0][descricao]"]').fill(descricao);
    await modal.locator('input[name="itens[0][quantidade]"]').fill("1");
    await modal.locator('input[name="itens[0][valor_unitario]"]').fill(valor);
    await modal.getByRole("button", { name: "Salvar orçamento" }).click();
    await expect(page.getByText("Orçamento salvo como rascunho.")).toBeVisible();
    await page.getByRole("button", { name: "Enviar orçamento ao cliente" }).click();
    await expect(page.getByText("Orçamento enviado.")).toBeVisible();
}

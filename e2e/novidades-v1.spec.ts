import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { confirmarIdentidade, irAba } from './apoio';

async function checkA11y(page: Page, name: string) {
  await page.addStyleTag({ content: '*, *::before, *::after { transition: none !important; animation: none !important; }' });
  await page.waitForTimeout(150);
  const results = await new AxeBuilder({ page }).analyze();
  const violations = results.violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length, help: v.help }));
  expect(violations, `Violações de acessibilidade em ${name}`).toEqual([]);
}

async function noHorizontalOverflow(page: Page, label: string) {
  const diff = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(diff, `Overflow horizontal em ${label}`).toBeLessThanOrEqual(2);
}

async function sufixoWhatsapp(page: Page): Promise<string> {
  const numero = await page.locator('#painel-overview dt:text-is("WhatsApp") + dd').innerText();
  return numero.replace(/\D/g, '').slice(-4);
}

async function login(page: Page, email: string, senha: string) {
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha').fill(senha);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/painel');
}

test('novidades v1: estoque de peças, acompanhamento público, histórico por IMEI e a11y claro/escuro', async ({ browser }) => {
  test.setTimeout(120_000);

  for (const scheme of ['light', 'dark'] as const) {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme });
    const page = await ctx.newPage();
    await login(page, 'dono@bancada.local', 'senha-demo-1234');

    // 1. Estoque de peças (/pecas): KPIs, filtro em alerta, modal de entrada
    await page.goto('/pecas');
    await expect(page.getByRole('heading', { name: /Estoque de peças/ })).toBeVisible();
    await checkA11y(page, `pecas-${scheme}`);
    await noHorizontalOverflow(page, `pecas-${scheme}`);

    await page.getByRole('link', { name: /Somente em alerta/ }).click();
    await expect(page).toHaveURL(/filtro=alerta/);
    await expect(page.getByText('PEC-006', { exact: true })).toBeVisible();

    if (scheme === 'light') {
      await page.getByRole('button', { name: 'Registrar entrada', exact: true }).click();
      await expect(page.getByRole('dialog', { name: 'Registrar entrada de peça' })).toBeVisible();
      await page.getByLabel('Quantidade recebida').fill('2');
      await page.getByLabel('Nota / Fornecedor (opcional)').fill('NF E2E 999');
      await page.getByRole('button', { name: 'Confirmar entrada' }).click();
      await expect(page.getByText(/Entrada registrada: \+2 un\./)).toBeVisible();
    }

    // 2. Histórico do aparelho agrupado por IMEI na ficha do cliente
    await page.goto('/clientes/1');
    await irAba(page, 'Aparelhos e dados');
    await expect(page.getByRole('heading', { name: /Histórico por aparelho/ })).toBeVisible();
    await expect(page.getByText(/IMEI\/SÉRIE 358421098412301/)).toBeVisible();
    await checkA11y(page, `cliente-imei-${scheme}`);
    await noHorizontalOverflow(page, `cliente-imei-${scheme}`);

    await ctx.close();
  }

  // 3. Acompanhamento público ao vivo (mobile 390px, sem login, sem notas internas)
  const equipe = await browser.newContext();
  const ep = await equipe.newPage();
  await login(ep, 'dono@bancada.local', 'senha-demo-1234');
  await ep.goto('/os/6');
  const acompanhamento = await ep.getByRole('link', { name: /\/acompanhar\// }).getAttribute('href');
  const sufixo = await sufixoWhatsapp(ep);
  await equipe.close();

  const mob = await browser.newContext({ viewport: { width: 390, height: 780 } });
  const mp = await mob.newPage();
  await mp.goto(acompanhamento!);
  await expect(mp.getByText('Linha do tempo')).toHaveCount(0);
  await confirmarIdentidade(mp, sufixo);
  await expect(mp.getByText('OS-0006').first()).toBeVisible();
  await expect(mp.getByRole('heading', { name: 'Linha do tempo' })).toBeVisible();
  await checkA11y(mp, 'acompanhamento-publico-390');
  await noHorizontalOverflow(mp, 'acompanhamento-publico-390');
  await mob.close();
});

test('lista vazia de peças oferece cadastro e a peça salva já fica selecionada', async ({ page }) => {
  await login(page, 'dono@bancada.local', 'senha-demo-1234');
  await page.goto('/os/nova');
  await page.getByLabel('Nome do cliente').fill('Cliente Peça Rápida');
  await page.getByRole('button', { name: 'Próximo' }).click();
  await page.getByLabel('Tipo').fill('Celular');
  await page.getByRole('button', { name: 'Próximo' }).click();
  await page.getByLabel('Defeito relatado').fill('Sem som');
  await page.getByRole('button', { name: 'Próximo' }).click();
  await page.getByRole('button', { name: 'Abrir OS' }).click();
  await page.waitForURL(/\/os\/\d+$/);

  await page.getByRole('tab', { name: 'Diagnóstico e orçamento' }).click();
  await page.getByRole('button', { name: /^Novo orçamento/ }).first().click();
  const modal = page.getByRole('dialog', { name: 'Novo orçamento / nova versão' });
  await modal.locator('input[name="itens[0][descricao]"]').fill('Alto-falante');
  await modal.getByText('Cadastrar peça', { exact: true }).click();
  await modal.getByLabel('Código (SKU)').fill('PEC-E2E');
  await modal.getByLabel('Nome da peça').fill('Alto-falante E2E');
  await modal.getByLabel('Preço venda (R$)').fill('40,00');
  await modal.getByRole('button', { name: 'Salvar peça' }).click();
  await expect(modal.getByText('Peça salva e selecionada.')).toBeVisible();
  await expect(modal.getByRole('button', { name: /^Peça do estoque.*PEC-E2E/ })).toBeVisible();
  await expect(modal.locator('input[name="itens[0][descricao]"]')).not.toHaveValue('');
});

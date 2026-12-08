import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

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
      await page.getByRole('button', { name: '+ Registrar entrada' }).click();
      await expect(page.getByRole('dialog', { name: 'Registrar entrada de peça' })).toBeVisible();
      await page.getByLabel('Quantidade recebida').fill('2');
      await page.getByLabel('Nota / Fornecedor (opcional)').fill('NF E2E 999');
      await page.getByRole('button', { name: 'Confirmar entrada' }).click();
      await expect(page.getByText(/Entrada registrada: \+2 un\./)).toBeVisible();
    }

    // 2. Histórico do aparelho agrupado por IMEI na ficha do cliente
    await page.goto('/clientes/1');
    await expect(page.getByRole('heading', { name: /Histórico por aparelho/ })).toBeVisible();
    await expect(page.getByText(/IMEI\/SÉRIE 358421098412301/)).toBeVisible();
    await checkA11y(page, `cliente-imei-${scheme}`);
    await noHorizontalOverflow(page, `cliente-imei-${scheme}`);

    await ctx.close();
  }

  // 3. Acompanhamento público ao vivo (mobile 360px, sem login, sem notas internas)
  const mob = await browser.newContext({ viewport: { width: 360, height: 780 } });
  const mp = await mob.newPage();
  await mp.goto('/acompanhar/demo-acomp-6');
  await expect(mp.getByText('OS-0006')).toBeVisible();
  await expect(mp.getByText(/Estação 05 de 07/)).toBeVisible();
  await expect(mp.getByRole('heading', { name: 'Linha do tempo pública' })).toBeVisible();
  await checkA11y(mp, 'acompanhamento-publico-360');
  await noHorizontalOverflow(mp, 'acompanhamento-publico-360');
  await mob.close();
});

test('prefers-reduced-motion: animações desativadas nas telas internas e trilho estático', async ({ browser }) => {
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await login(page, 'dono@bancada.local', 'senha-demo-1234');
  await page.goto('/os/6');
  await expect(page.locator('.trilho .estacao.atual')).toHaveCount(1);
  const animName = await page.locator('.trilho .estacao.atual').evaluate((el) => getComputedStyle(el).animationName);
  expect(animName).toBe('none');
  await ctx.close();
});

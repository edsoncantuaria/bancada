import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const LARGURAS = [390, 768, 1024, 1280, 1440];
const PUBLICAS = ['/', '/entrar', '/cadastro', '/esqueci-senha'];
const INTERNAS = ['/painel', '/os', '/os?view=list', '/os/1', '/os/6', '/os/nova', '/clientes', '/clientes/1', '/pecas', '/relatorios', '/equipe', '/configuracoes'];

async function entrar(page: Page) {
  await page.goto('/entrar');
  await page.locator('input[name="email"]').fill('dono@bancada.local');
  await page.locator('input[name="password"]').fill('senha-demo-1234');
  await page.locator('form button[type="submit"]').click();
  await page.waitForURL('**/painel');
}

async function semRolagemLateral(page: Page, caminhos: string[], idioma: string) {
  const falhas: string[] = [];
  for (const caminho of caminhos) {
    for (const largura of LARGURAS) {
      await page.setViewportSize({ width: largura, height: 900 });
      await page.goto(caminho);
      const sobra = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (sobra > 1) falhas.push(`${idioma} ${caminho} @${largura}: ${sobra}px`);
    }
  }
  expect(falhas).toEqual([]);
}

async function semViolacoesSerias(page: Page, onde: string) {
  await page.addStyleTag({ content: '*, *::before, *::after { transition: none !important; animation: none !important; } .revelar { opacity: 1 !important; }' });
  const { violations } = await new AxeBuilder({ page }).analyze();
  const serias = violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(serias.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`), onde).toEqual([]);
}

test('sem escolha salva o idioma é EN e a troca vale para as próximas páginas', async ({ browser }) => {
  const contexto = await browser.newContext({ storageState: { cookies: [], origins: [] } });
  const page = await contexto.newPage();
  await page.goto('/');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(page.locator('#lp-titulo')).toHaveText('Every device in your care, tracked until handover.');

  for (const [sigla, lang, titulo] of [['PT', 'pt-BR', 'Entrar'], ['ES', 'es', 'Ingresar'], ['EN', 'en', 'Sign in']]) {
    await page.goto('/entrar');
    await page.getByRole('link', { name: sigla, exact: true }).first().click();
    await expect(page.locator('html')).toHaveAttribute('lang', lang!);
    await expect(page.getByRole('heading', { level: 1 })).toContainText(titulo!);
  }
  await contexto.close();
});

for (const idioma of ['en', 'pt_BR', 'es']) {
  test(`sem rolagem horizontal em ${idioma}`, async ({ page }) => {
    test.setTimeout(180_000);
    await page.goto(`/language/${idioma}`);
    await semRolagemLateral(page, PUBLICAS, idioma);
    await entrar(page);
    await semRolagemLateral(page, INTERNAS, idioma);
  });
}

for (const tema of ['light', 'dark'] as const) {
  test(`axe sem violações sérias nas telas internas (${tema})`, async ({ browser }) => {
    test.setTimeout(120_000);
    const contexto = await browser.newContext({ colorScheme: tema });
    const page = await contexto.newPage();
    const erros: string[] = [];
    page.on('console', (m) => { if (m.type() === 'error') erros.push(m.text()); });
    page.on('pageerror', (e) => erros.push(String(e)));
    await entrar(page);
    for (const caminho of INTERNAS) {
      await page.goto(caminho);
      await semViolacoesSerias(page, caminho);
    }
    expect(erros).toEqual([]);
    await contexto.close();
  });
}

test('configurações só no menu da conta, gaveta no celular e modal que trava a página', async ({ page }) => {
  await entrar(page);
  await expect(page.locator('.sidenav a[href$="/configuracoes"]')).toHaveCount(0);
  await page.getByRole('button', { name: 'Menu da conta' }).click();
  await expect(page.locator('#menu-conta a[href$="/configuracoes"]')).toBeVisible();
  await page.keyboard.press('Escape');

  await page.setViewportSize({ width: 390, height: 844 });
  const menu = page.getByRole('button', { name: 'Abrir menu' });
  await menu.click();
  const gaveta = page.getByRole('dialog', { name: 'Menu' });
  await expect(gaveta.getByRole('link', { name: 'Clientes' })).toBeVisible();
  await expect(page.locator('html')).toHaveClass(/locked/);
  await page.keyboard.press('Escape');
  await expect(gaveta).toBeHidden();
  await expect(menu).toBeFocused();
  await expect(page.locator('html')).not.toHaveClass(/locked/);
});

test('painel no celular mostra as ordens prioritárias em cards, sem rolagem lateral', async ({ page }) => {
  await entrar(page);
  await page.setViewportSize({ width: 390, height: 844 });
  const tabela = page.locator('.tbl-cartoes');
  await expect(tabela.locator('thead')).toBeHidden();
  const cartao = tabela.locator('tbody tr').first();
  for (const campo of ['.c-ordem', '.c-aparelho', '.c-estado', '.c-prazo', '.c-orcamento']) {
    await expect(cartao.locator(campo)).toBeInViewport({ ratio: 1 });
  }
  const sobra = await tabela.evaluate((t) => t.parentElement!.scrollWidth - t.parentElement!.clientWidth);
  expect(sobra).toBeLessThanOrEqual(1);
});

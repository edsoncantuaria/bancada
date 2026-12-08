import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const OUT = '/tmp/bancada-antes';

async function login(page: any) {
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill('dono@bancada.local');
  await page.getByLabel('Senha').fill('senha-demo-1234');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/painel');
}

test('capturas antes parte 2: os-show, cliente-show, orcamento publico @capturas', async ({ browser }) => {
  test.setTimeout(180_000);
  fs.mkdirSync(OUT, { recursive: true });
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await ctx.newPage();
  await login(page);
  await page.goto('/os/1');
  await page.waitForTimeout(1200);
  await page.screenshot({ path: path.join(OUT, 'os-show.png') });
  await page.goto('/clientes/1');
  await page.waitForTimeout(1200);
  await page.screenshot({ path: path.join(OUT, 'cliente-show.png') });
  // link público de orçamento: procura na OS 4 (aguardando aprovação) e na OS 1
  let href: string | null = null;
  for (const id of [4, 1, 2, 3]) {
    await page.goto(`/os/${id}`);
    await page.waitForTimeout(800);
    const pub = page.locator('a[href*="/orcamento/"]').first();
    if (await pub.count()) { href = await pub.getAttribute('href'); if (href) break; }
  }
  if (href) {
    const pubCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
    const pubPage = await pubCtx.newPage();
    await pubPage.goto(href);
    await pubPage.waitForTimeout(1200);
    await pubPage.screenshot({ path: path.join(OUT, 'orcamento-publico-mobile.png') });
    await pubCtx.close();
  } else {
    fs.writeFileSync(path.join(OUT, 'orcamento-publico-ausente.txt'), 'nenhuma OS demo com link publico de orcamento');
  }
  await ctx.close();
});

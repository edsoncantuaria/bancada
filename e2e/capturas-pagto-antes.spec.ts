import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const OUT = process.env.PAGTO_OUT ?? '/tmp/bancada-pagto-antes';
const shots: Array<[string, string]> = [
  ['painel', '/painel'],
  ['relatorios', '/relatorios'],
  ['os-pronta-entrega', '/os/7'],
  ['os-entregue', '/os/8'],
];

test('capturas de pagamento @capturas', async ({ browser }) => {
  test.setTimeout(120_000);
  fs.mkdirSync(OUT, { recursive: true });
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await ctx.newPage();
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill('dono@bancada.local');
  await page.getByLabel('Senha').fill('senha-demo-1234');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/painel');
  for (const [name, url] of shots) {
    await page.goto(url);
    await page.waitForTimeout(900);
    await page.screenshot({ path: path.join(OUT, `${name}.png`), fullPage: true });
  }
  const res = await page.request.get('/os/8/documentos/entrega.pdf');
  expect(res.status()).toBe(200);
  fs.writeFileSync(path.join(OUT, 'termo-entrega.pdf'), await res.body());
  await ctx.close();
});

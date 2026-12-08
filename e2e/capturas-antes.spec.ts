import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const OUT = '/tmp/bancada-antes';
const shots: Array<[string, string]> = [
  ['landing', '/'],
  ['login', '/entrar'],
  ['painel', '/painel'],
  ['quadro', '/os'],
  ['nova-os', '/os/nova'],
  ['clientes', '/clientes'],
  ['relatorios', '/relatorios'],
  ['equipe', '/equipe'],
  ['configuracoes', '/configuracoes'],
];

async function login(page: any) {
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill('dono@bancada.local');
  await page.getByLabel('Senha').fill('senha-demo-1234');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/painel');
}

test('capturas antes do redesign v1 @capturas', async ({ browser }) => {
  test.setTimeout(180_000);
  fs.mkdirSync(OUT, { recursive: true });
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await ctx.newPage();
  const errors: string[] = [];
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  page.on('pageerror', (e) => errors.push(String(e)));

  // landing + login sem auth
  for (const [name, url] of shots.slice(0, 2)) {
    await page.goto(url);
    await page.waitForTimeout(1200);
    await page.screenshot({ path: path.join(OUT, `${name}.png`) });
  }
  await login(page);
  for (const [name, url] of shots.slice(2)) {
    await page.goto(url);
    await page.waitForTimeout(1200);
    await page.screenshot({ path: path.join(OUT, `${name}.png`) });
  }
  // primeira OS da lista + primeiro cliente
  await page.goto('/os');
  await page.waitForTimeout(800);
  const osLink = page.locator('a[href^="/os/"]').first();
  if (await osLink.count()) {
    await osLink.click();
    await page.waitForTimeout(1200);
    await page.screenshot({ path: path.join(OUT, 'os-show.png') });
    const pub = page.locator('a[href*="/orcamento/"]').first();
    if (await pub.count()) {
      const href = await pub.getAttribute('href');
      if (href) {
        const pubCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const pubPage = await pubCtx.newPage();
        await pubPage.goto(href);
        await pubPage.waitForTimeout(1200);
        await pubPage.screenshot({ path: path.join(OUT, 'orcamento-publico-mobile.png') });
        await pubCtx.close();
      }
    }
  }
  await page.goto('/clientes');
  await page.waitForTimeout(800);
  const cliLink = page.locator('a[href^="/clientes/"]').first();
  if (await cliLink.count()) {
    await cliLink.click();
    await page.waitForTimeout(1200);
    await page.screenshot({ path: path.join(OUT, 'cliente-show.png') });
  }
  // painel escuro
  const dark = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: 'dark' });
  const dp = await dark.newPage();
  await login(dp);
  await dp.waitForTimeout(1000);
  await dp.screenshot({ path: path.join(OUT, 'painel-dark.png') });
  await dark.close();
  // mobile painel
  const mob = await browser.newContext({ viewport: { width: 390, height: 844 } });
  const mp = await mob.newPage();
  await login(mp);
  await mp.waitForTimeout(1000);
  await mp.screenshot({ path: path.join(OUT, 'painel-mobile.png') });
  await mob.close();
  await ctx.close();
  fs.writeFileSync(path.join(OUT, 'console-errors.json'), JSON.stringify(errors, null, 2));
  expect(errors).toEqual([]);
});

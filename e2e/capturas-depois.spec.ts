import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const OUT = '/tmp/bancada-depois';
const shots: Array<[string, string]> = [
  ['landing', '/'],
  ['login', '/entrar'],
  ['painel', '/painel'],
  ['quadro', '/os'],
  ['os-show', '/os/1'],
  ['nova-os', '/os/nova'],
  ['clientes', '/clientes'],
  ['cliente-show', '/clientes/1'],
  ['pecas', '/pecas'],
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

test('capturas depois do redesign v1 @capturas', async ({ browser }) => {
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
    await page.waitForTimeout(1000);
    await page.screenshot({ path: path.join(OUT, `${name}.png`) });
  }

  await login(page);
  for (const [name, url] of shots.slice(2)) {
    await page.goto(url);
    await page.waitForTimeout(1000);
    await page.screenshot({ path: path.join(OUT, `${name}.png`) });
  }

  // orçamento público mobile 390 (OS 4 aguardando aprovação)
  await page.goto('/os/4');
  await page.waitForTimeout(600);
  const pub = page.locator('a[href*="/orcamento/"]').first();
  if (await pub.count()) {
    const href = await pub.getAttribute('href');
    if (href) {
      const pubCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
      const pubPage = await pubCtx.newPage();
      pubPage.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
      await pubPage.goto(href);
      await pubPage.waitForTimeout(1000);
      await pubPage.screenshot({ path: path.join(OUT, 'orcamento-publico-mobile.png') });
      await pubCtx.close();
    }
  }

  // acompanhamento público mobile 390 (NOVO)
  const acompCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
  const acompPage = await acompCtx.newPage();
  acompPage.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  await acompPage.goto('/acompanhar/demo-acomp-6');
  await acompPage.waitForTimeout(1000);
  await acompPage.screenshot({ path: path.join(OUT, 'acompanhamento-publico-mobile.png') });
  await acompCtx.close();

  // painel escuro 1440
  const dark = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: 'dark' });
  const dp = await dark.newPage();
  dp.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  await login(dp);
  await dp.waitForTimeout(1000);
  await dp.screenshot({ path: path.join(OUT, 'painel-dark.png') });
  await dark.close();

  // painel mobile 390
  const mob = await browser.newContext({ viewport: { width: 390, height: 844 } });
  const mp = await mob.newPage();
  mp.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  await login(mp);
  await mp.waitForTimeout(1000);
  await mp.screenshot({ path: path.join(OUT, 'painel-mobile.png') });
  await mob.close();

  await ctx.close();
  fs.writeFileSync(path.join(OUT, 'console-errors.json'), JSON.stringify(errors, null, 2));
  expect(errors).toEqual([]);
});

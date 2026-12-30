import { test, expect, type Page } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const shots = path.resolve('docs/screenshots');
const assets = path.resolve('docs/assets');

// Documentação sai no idioma padrão do produto (EN).
test.use({ storageState: { cookies: [], origins: [] } });

async function settle(page: Page) {
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 400) {
      window.scrollTo(0, y);
      await new Promise((r) => setTimeout(r, 100));
    }
    window.scrollTo(0, 0);
  });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(900);
}

async function entrar(page: Page) {
  await page.goto('/entrar');
  await page.locator('input[name="email"]').fill('dono@bancada.local');
  await page.locator('input[name="password"]').fill('senha-demo-1234');
  await page.locator('form button[type="submit"]').click();
  await page.waitForURL('**/painel');
}

async function capturar(page: Page, nome: string, caminho?: string) {
  if (caminho) await page.goto(caminho);
  await settle(page);
  await page.screenshot({ path: path.join(shots, `${nome}.png`), fullPage: true });
}

test('landing em claro e escuro, hero, og e GIF @screenshots', async ({ browser }) => {
  test.setTimeout(120_000);
  fs.mkdirSync(shots, { recursive: true });

  for (const scheme of ['light', 'dark'] as const) {
    const contexto = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme });
    const page = await contexto.newPage();
    await capturar(page, `landing-${scheme}`, '/');
    await contexto.close();
  }

  const contexto = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: 'light' });
  const page = await contexto.newPage();
  await page.goto('/');
  await settle(page);
  await page.screenshot({ path: path.join(shots, 'hero.png') });

  const etiqueta = page.locator('.custodia');
  await etiqueta.scrollIntoViewIfNeeded();
  const frames = path.join(assets, '.frames');
  fs.rmSync(frames, { recursive: true, force: true });
  fs.mkdirSync(frames, { recursive: true });
  for (const [i, aba] of ['Intake', 'Quote', 'Handover'].entries()) {
    await etiqueta.getByRole('tab', { name: aba }).click();
    await page.waitForTimeout(400);
    await etiqueta.screenshot({ path: path.join(frames, `f-${i}.png`) });
  }
  execFileSync('/usr/bin/ffmpeg', ['-y', '-framerate', '0.8', '-i', path.join(frames, 'f-%d.png'), '-vf', 'split[a][b];[a]palettegen[p];[b][p]paletteuse', '-loop', '0', path.join(assets, 'preview.gif')], { stdio: 'ignore' });
  fs.rmSync(frames, { recursive: true, force: true });
  await contexto.close();

  const og = await browser.newContext({ viewport: { width: 1280, height: 640 } });
  const ogPage = await og.newPage();
  await ogPage.goto('/');
  await settle(ogPage);
  await ogPage.screenshot({ path: path.join(shots, 'og.png') });
  await og.close();
});

test('telas do produto @screenshots', async ({ browser }) => {
  test.setTimeout(120_000);
  const contexto = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await contexto.newPage();
  await entrar(page);
  await capturar(page, 'quadro', '/os');
  await capturar(page, 'nova-os', '/os/nova');
  await capturar(page, 'detalhe', '/os/6');
  await capturar(page, 'os-pagamentos', '/os/13?tab=payments');
  await capturar(page, 'relatorios', '/relatorios');

  // Orçamento enviado do seed, aberto pelo cliente em outro aparelho.
  await page.goto('/os?status=aguardando_aprovacao');
  await page.locator('.k-card a[href*="/os/"]').first().click();
  await page.waitForURL(/\/os\/\d+/);
  const link = await page.locator('a[href*="/orcamento/"]').first().getAttribute('href');
  const sufixo = (await page.locator('#painel-overview dt:text-is("WhatsApp") + dd').innerText()).replace(/\D/g, '').slice(-4);
  expect(link).toBeTruthy();
  await contexto.close();

  const celular = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1 });
  const cliente = await celular.newPage();
  await cliente.goto(link!);
  await cliente.locator('#codigo').fill(sufixo);
  await cliente.locator('form button[type="submit"]').click();
  await expect(cliente.locator('.orcamento-table')).toBeVisible();
  await capturar(cliente, 'aprovacao-mobile');
  await celular.close();
});

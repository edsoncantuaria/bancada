import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const shots = path.resolve('docs/screenshots');
const assets = path.resolve('docs/assets');
const capturas = path.resolve('capturas');

test('kit de capturas: landing (claro/escuro/390), app logado, hero, og e GIF @screenshots', async ({ browser }) => {
  test.setTimeout(120_000);
  fs.mkdirSync(shots, { recursive: true });
  fs.mkdirSync(assets, { recursive: true });
  fs.mkdirSync(capturas, { recursive: true });

  for (const scheme of ['light', 'dark'] as const) {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme });
    const page = await context.newPage();
    await page.goto('/');
    await expect(page.locator('#lp-titulo')).toBeVisible();
    // rola a página inteira para disparar as revelações e os contadores, e espera terminarem
    await page.evaluate(async () => {
      for (let y = 0; y < document.body.scrollHeight; y += 400) {
        window.scrollTo(0, y);
        await new Promise((r) => setTimeout(r, 120));
      }
    });
    await page.waitForTimeout(1_200);
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.screenshot({ path: path.join(shots, `landing-${scheme}.png`), fullPage: true });
    if (scheme === 'light') {
      await page.screenshot({ path: path.join(capturas, 'landing-1440.png'), fullPage: true });
    }
    await context.close();
  }

  // Landing mobile 390px
  const mobCtx = await browser.newContext({ viewport: { width: 390, height: 844 }, colorScheme: 'light' });
  const mobPage = await mobCtx.newPage();
  await mobPage.goto('/');
  await expect(mobPage.locator('#lp-titulo')).toBeVisible();
  await mobPage.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 400) {
      window.scrollTo(0, y);
      await new Promise((r) => setTimeout(r, 100));
    }
    window.scrollTo(0, 0);
  });
  await mobPage.waitForTimeout(800);
  const mobOverflow = await mobPage.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(mobOverflow, 'overflow horizontal em 390px').toBeLessThanOrEqual(1);
  await mobPage.screenshot({ path: path.join(capturas, 'landing-390.png'), fullPage: true });
  await mobCtx.close();

  // App logado 1440px (painel com sidebar verde-tapete + papel quente)
  const appCtx = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: 'light' });
  const appPage = await appCtx.newPage();
  await appPage.goto('/entrar');
  await appPage.getByLabel('E-mail').fill('dono@bancada.local');
  await appPage.getByLabel('Senha').fill('senha-demo-1234');
  await appPage.getByRole('button', { name: 'Entrar' }).click();
  await appPage.waitForURL('**/painel');
  await expect(appPage.getByRole('heading', { name: 'Painel' })).toBeVisible();
  await appPage.waitForTimeout(400);
  await appPage.screenshot({ path: path.join(capturas, 'app-1440.png'), fullPage: true });
  await appCtx.close();

  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: 'light' });
  const page = await context.newPage();
  await page.goto('/');
  const bench = page.locator('[data-lp-bench]');
  await expect(bench).toBeVisible();
  const frames = path.join(assets, '.frames');
  fs.rmSync(frames, { recursive: true, force: true });
  fs.mkdirSync(frames, { recursive: true });
  for (let i = 0; i < 7; i += 1) {
    await bench.evaluate((el, step) => el.dispatchEvent(new CustomEvent('lp:step', { detail: step })), i);
    await page.waitForTimeout(900);
    await bench.screenshot({ path: path.join(frames, `f-${String(i).padStart(2, '0')}.png`) });
  }
  await bench.evaluate((el) => el.dispatchEvent(new CustomEvent('lp:step', { detail: 4 })));
  await page.waitForTimeout(900);
  const box = (await page.locator('.lp-hero').boundingBox())!;
  await page.screenshot({ path: path.join(shots, 'hero.png'), clip: { x: Math.max(0, box.x - 32), y: Math.max(0, box.y), width: box.width + 64, height: box.height + 24 } });
  execFileSync('/usr/bin/ffmpeg', ['-y', '-framerate', '1.1', '-i', path.join(frames, 'f-%02d.png'), '-vf', 'scale=760:-1:flags=lanczos,split[a][b];[a]palettegen[p];[b][p]paletteuse', '-loop', '0', path.join(assets, 'preview.gif')], { stdio: 'ignore' });
  fs.rmSync(frames, { recursive: true, force: true });
  expect(fs.statSync(path.join(assets, 'preview.gif')).size).toBeLessThan(8 * 1024 * 1024);

  const og = await browser.newContext({ viewport: { width: 1280, height: 640 }, colorScheme: 'light' });
  const ogPage = await og.newPage();
  await ogPage.goto('/');
  await ogPage.evaluate(() => (document.querySelector('.topbar') as HTMLElement | null)?.setAttribute('hidden', ''));
  await ogPage.locator('[data-lp-bench]').evaluate((el) => el.dispatchEvent(new CustomEvent('lp:step', { detail: 4 })));
  await ogPage.waitForTimeout(900);
  await ogPage.screenshot({ path: path.join(shots, 'og.png') });
  await og.close();
  await context.close();
});

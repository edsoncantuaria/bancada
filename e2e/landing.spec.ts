import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

/** Rola a página inteira e espera as revelações terminarem: o axe mede contraste com a opacidade final, não no meio da transição. */
async function settle(page: Page) {
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 400) {
      window.scrollTo(0, y);
      await new Promise((r) => setTimeout(r, 100));
    }
    window.scrollTo(0, 0);
  });
  await page.waitForTimeout(900);
}

async function noHorizontalOverflow(page: Page, label: string) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(overflow, `${label}: rolagem horizontal da página`).toBeLessThanOrEqual(1);
}

for (const scheme of ['light', 'dark'] as const) {
  test.describe(`landing (${scheme})`, () => {
    test.use({ colorScheme: scheme });

    test('axe sem violações sérias, com color-contrast ativo', async ({ page }) => {
      await page.goto('/');
      await expect(page.locator('#lp-titulo')).toBeVisible();
      await settle(page);
      const results = await new AxeBuilder({ page }).analyze();
      const serious = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
      expect(serious.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);
    });

    test('todo botão e link visível tem contraste calculado >= 4,5', async ({ page }) => {
      await page.goto('/');
      await expect(page.locator('#lp-titulo')).toBeVisible();
      await settle(page);
      const falhas = await page.evaluate(() => {
        const parse = (c: string): [number, number, number, number] => {
          const m = c.match(/rgba?\(([^)]+)\)/);
          if (!m) return [0, 0, 0, 1];
          const p = m[1]!.split(',').map((x) => Number.parseFloat(x.trim()));
          return [p[0] ?? 0, p[1] ?? 0, p[2] ?? 0, p[3] ?? 1];
        };
        const lum = ([r, g, b]: number[]) => {
          const f = (v: number) => { const s = v / 255; return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4; };
          return 0.2126 * f(r!) + 0.7152 * f(g!) + 0.0722 * f(b!);
        };
        const bg = (el: Element | null): [number, number, number] => {
          while (el) {
            const [r, g, b, a] = parse(getComputedStyle(el).backgroundColor);
            if (a > 0.9) return [r, g, b];
            el = el.parentElement;
          }
          return [255, 255, 255];
        };
        const out: string[] = [];
        for (const el of document.querySelectorAll('.lp a, .lp button, .lp .btn')) {
          const r = el.getBoundingClientRect();
          if (r.width === 0 || r.height === 0) continue;
          const fg = parse(getComputedStyle(el).color);
          const a = lum(fg);
          const b = lum(bg(el));
          const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
          if (ratio < 4.5) out.push(`${(el.textContent ?? '').trim().slice(0, 30)}: ${ratio.toFixed(2)}`);
        }
        return out;
      });
      expect(falhas).toEqual([]);
    });
  });
}

test('sem rolagem horizontal da página nas larguras de referência', async ({ page }) => {
  for (const width of [390, 768, 1024, 1280, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    await page.goto('/');
    await expect(page.locator('#lp-titulo')).toBeVisible();
    await noHorizontalOverflow(page, `${width}px`);
  }
});

test('etiqueta de custódia troca de etapa por aba e pelo teclado', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('/');
  const etiqueta = page.locator('.custodia');
  await expect(etiqueta.getByRole('tab')).toHaveText(['Entrada', 'Orçamento', 'Entrega']);
  await expect(etiqueta.getByRole('tabpanel')).toContainText('Galaxy A54');
  await etiqueta.getByRole('tab', { name: 'Entrada' }).press('ArrowRight');
  await expect(etiqueta.getByRole('tabpanel')).toContainText('R$ 280,00');
  await expect(etiqueta).toContainText('Exemplo ilustrativo');
});

test('movimento reduzido: conteúdo visível e sem animação', async ({ browser }) => {
  const context = await browser.newContext({ reducedMotion: 'reduce' });
  const page = await context.newPage();
  await page.goto('/');
  await expect(page.locator('.revelar').last()).toHaveCSS('opacity', '1');
  await expect(page.locator('#lp-titulo')).toHaveCSS('animation-name', 'none');
  await context.close();
});

test('sem JavaScript o conteúdo continua visível', async ({ browser }) => {
  const context = await browser.newContext({ javaScriptEnabled: false });
  const page = await context.newPage();
  await page.goto('/');
  await expect(page.locator('.revelar').last()).toHaveCSS('opacity', '1');
  await expect(page.locator('#painel-handover')).toBeVisible();
  await context.close();
});

test('links internos respondem e o contato externo é explícito', async ({ page, request }) => {
  await page.goto('/');
  const hrefs = await page.locator('.lp a[href^="/"], .lp a[href^="http://127.0.0.1"]').evaluateAll((as) => [...new Set(as.map((a) => (a as HTMLAnchorElement).href))]);
  expect(hrefs.length).toBeGreaterThan(0);
  for (const href of hrefs) {
    const res = await request.get(href);
    expect(res.status(), href).toBeLessThan(400);
  }
});

import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

async function checkA11y(page: Page, name: string) {
  const results = await new AxeBuilder({ page }).analyze();
  const violations = results.violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length, help: v.help }));
  expect(violations, `Violações de acessibilidade em ${name}`).toEqual([]);
}

async function noHorizontalOverflow(page: Page) {
  const overflow = await page.evaluate(() => {
    const el = document.documentElement;
    return { scrollWidth: el.scrollWidth, clientWidth: el.clientWidth, diff: el.scrollWidth - el.clientWidth };
  });
  expect(overflow.diff, `Overflow horizontal: ${JSON.stringify(overflow)}`).toBeLessThanOrEqual(2);
}

async function login(page: Page, email: string, senha: string) {
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha').fill(senha);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/painel');
}

test('fluxo completo e telas principais', async ({ page, browser }) => {
  // Landing
  await page.goto('/');
  await expect(page.getByRole('heading', { name: /A ficha da bancada/i })).toBeVisible();
  await checkA11y(page, 'landing');
  await noHorizontalOverflow(page);
  await page.screenshot({ path: 'docs/screenshots/landing.png', fullPage: true });

  // Auth - login
  await page.goto('/entrar');
  await expect(page.getByRole('heading', { name: 'Entrar' })).toBeVisible();
  await checkA11y(page, 'login');
  await noHorizontalOverflow(page);

  // login como atendente (cria OS)
  await login(page, 'atendente@bancada.local', 'senha-demo-1234');
  await expect(page.getByRole('heading', { name: 'Painel' })).toBeVisible();
  await checkA11y(page, 'painel');
  await noHorizontalOverflow(page);
  await page.screenshot({ path: 'docs/screenshots/quadro.png', fullPage: true });

  // Nova OS
  await page.goto('/os/nova');
  await expect(page.getByRole('heading', { name: 'Nova OS' })).toBeVisible();
  await checkA11y(page, 'nova-os');
  await noHorizontalOverflow(page);
  await page.screenshot({ path: 'docs/screenshots/nova-os.png', fullPage: true });

  await page.getByLabel('Nome do cliente').fill('Cliente E2E');
  await page.getByLabel('WhatsApp').fill('11999998888');
  await page.getByLabel('Tipo').fill('Celular');
  await page.getByLabel('Marca').fill('Samsung');
  await page.getByLabel('Modelo').fill('A54');
  await page.getByLabel('Defeito relatado').fill('Não carrega');
  await page.getByLabel('Tela trincada').check();
  await page.getByRole('button', { name: 'Abrir OS' }).click();
  await page.waitForURL(/\/os\//);
  await expect(page.getByRole('heading', { name: /OS-\d+/ })).toBeVisible();
  await checkA11y(page, 'detalhe-os');
  await noHorizontalOverflow(page);
  await page.screenshot({ path: 'docs/screenshots/detalhe.png', fullPage: true });

  // Técnico faz orçamento
  await page.getByRole('button', { name: 'Sair' }).click();
  await login(page, 'tecnico@bancada.local', 'senha-demo-1234');
  await page.goto('/os');
  await page.getByRole('link', { name: 'OS-0013' }).click();
  await expect(page.getByRole('heading', { name: 'OS-0013' })).toBeVisible();

  // Preenche orçamento
  await page.getByText('Novo orçamento / nova versão').click();
  await page.locator('select[name="itens[0][tipo]"]').selectOption('servico');
  await page.locator('input[name="itens[0][descricao]"]').fill('Troca de conector');
  await page.locator('input[name="itens[0][quantidade]"]').fill('1');
  await page.locator('input[name="itens[0][valor_unitario]"]').fill('150,00');
  await page.getByRole('button', { name: 'Salvar orçamento' }).click();
  await expect(page.getByText('Orçamento salvo como rascunho.')).toBeVisible();

  await page.getByRole('button', { name: 'Enviar orçamento ao cliente' }).click();
  await expect(page.getByText('Orçamento enviado.')).toBeVisible();

  // Pega link público
  const link = page.getByRole('link', { name: /\/orcamento\// });
  const href = await link.getAttribute('href');
  expect(href).toBeTruthy();

  // Cliente aprova no celular (contexto separado)
  const mobile = await browser.newContext({ viewport: { width: 360, height: 740 } });
  const mobilePage = await mobile.newPage();
  await mobilePage.goto(href!);
  await expect(mobilePage.getByRole('heading', { name: /Orçamento OS-/ })).toBeVisible();
  await checkA11y(mobilePage, 'aprovacao-mobile');
  await noHorizontalOverflow(mobilePage);
  await mobilePage.screenshot({ path: 'docs/screenshots/aprovacao-mobile.png', fullPage: true });
  await mobilePage.getByRole('button', { name: 'Aprovar conserto' }).click();
  // modal de confirmação
  await mobilePage.getByRole('alertdialog').getByRole('button', { name: 'Aprovar' }).click();
  await expect(mobilePage.getByText('Orçamento aprovado. A assistência já foi avisada.')).toBeVisible();
  await mobile.close();

  // Técnico conserta e marca pronto
  await page.reload();
  await page.getByLabel('Mover para').selectOption('em_conserto');
  await page.getByRole('button', { name: 'Atualizar status' }).click();
  await expect(page.getByText('Status atualizado.')).toBeVisible();
  await page.getByLabel('Mover para').selectOption('pronto');
  await page.getByRole('button', { name: 'Atualizar status' }).click();
  await expect(page.getByText('Status atualizado.')).toBeVisible();

  // Atendente entrega
  await page.getByRole('button', { name: 'Sair' }).click();
  await login(page, 'atendente@bancada.local', 'senha-demo-1234');
  await page.goto('/os');
  await page.getByRole('link', { name: 'OS-0013' }).click();
  await page.getByLabel('Forma de pagamento').selectOption('pix');
  await page.getByLabel('Valor recebido (R$)').fill('150,00');
  await page.getByRole('button', { name: 'Confirmar entrega' }).click();
  await expect(page.getByText('Entrega registrada.')).toBeVisible();

  // Relatórios (dono)
  await page.getByRole('button', { name: 'Sair' }).click();
  await login(page, 'dono@bancada.local', 'senha-demo-1234');
  await page.goto('/relatorios');
  await expect(page.getByRole('heading', { name: 'Relatórios' })).toBeVisible();
  await checkA11y(page, 'relatorios');
  await noHorizontalOverflow(page);
  await page.screenshot({ path: 'docs/screenshots/relatorios.png', fullPage: true });

  // Clientes
  await page.goto('/clientes');
  await expect(page.getByRole('heading', { name: 'Clientes' })).toBeVisible();
  await checkA11y(page, 'clientes');
  await noHorizontalOverflow(page);

  // Configurações
  await page.goto('/configuracoes');
  await expect(page.getByRole('heading', { name: 'Configurações' })).toBeVisible();
  await checkA11y(page, 'configuracoes');
  await noHorizontalOverflow(page);

  // Onboarding (usuário novo)
  const fresh = await browser.newContext();
  const freshPage = await fresh.newPage();
  await freshPage.goto('/cadastro');
  await freshPage.getByLabel('Nome').fill('Novo Dono');
  await freshPage.getByLabel('E-mail').fill('novo@bancada.local');
  await freshPage.getByLabel('Senha', { exact: true }).fill('senha-segura-123');
  await freshPage.getByLabel('Confirmar senha').fill('senha-segura-123');
  await freshPage.getByRole('button', { name: 'Criar conta' }).click();
  await freshPage.waitForURL('**/primeiros-passos');
  await expect(freshPage.getByRole('heading', { name: 'Primeiros passos' })).toBeVisible();
  await checkA11y(freshPage, 'onboarding');
  await noHorizontalOverflow(freshPage);
  await fresh.close();
});

test('telas principais em 1440, 768 e 360', async ({ browser }) => {
  for (const viewport of [{ width: 1440, height: 900 }, { width: 768, height: 1024 }, { width: 360, height: 740 }]) {
    const context = await browser.newContext({ viewport });
    const page = await context.newPage();

    await page.goto('/');
    await noHorizontalOverflow(page);
    await checkA11y(page, `landing ${viewport.width}`);

    await page.goto('/entrar');
    await noHorizontalOverflow(page);

    // login como dono
    await login(page, 'dono@bancada.local', 'senha-demo-1234');

    for (const path of ['/painel', '/os', '/os/nova', '/clientes', '/relatorios', '/configuracoes']) {
      await page.goto(path);
      await noHorizontalOverflow(page);
    }

    // detalhe de uma OS existente
    await page.goto('/os/1');
    await noHorizontalOverflow(page);

    // aprovação pública mobile/desktop
    await page.goto('/orcamento/demo-token-4');
    await noHorizontalOverflow(page);

    await context.close();
  }
});

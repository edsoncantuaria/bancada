import { test, expect } from '@playwright/test';
import fs from 'node:fs';

const LOG = 'storage/logs/laravel.log';

test('recuperação de senha de ponta a ponta lendo o link do transporte de log', async ({ page }) => {
  const email = `recupera-${Date.now()}@bancada.test`;
  const senhaNova = 'senha-nova-98765';

  // usuário próprio: não depende (nem altera) o usuário demo dos outros testes
  await page.goto('/cadastro');
  await page.getByLabel('Nome').fill('Dona Recuperação');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha', { exact: true }).fill('senha-original-123');
  await page.getByLabel('Confirmar senha').fill('senha-original-123');
  await page.getByRole('button', { name: 'Criar conta' }).click();
  await page.waitForURL('**/primeiros-passos');

  await page.context().clearCookies({ name: /^(?!bancada_lang)/ });
  fs.writeFileSync(LOG, '');

  await page.goto('/esqueci-senha');
  await page.getByLabel('E-mail').fill(email);
  await page.getByRole('button', { name: 'Enviar link' }).click();
  await expect(page.getByRole('status')).toBeVisible();

  // o e-mail vai ao log em MIME quoted-printable: remove quebras suaves e decodifica "="
  const mail = fs.readFileSync(LOG, 'utf8').replace(/=\r?\n/g, '').replace(/=3D/g, '=').replace(/&amp;/g, '&');
  const link = mail.match(/http:\/\/127\.0\.0\.1:18050\/redefinir-senha\/[^\s"'<>)]+/g)?.at(-1);
  expect(link, 'link de redefinição no log de e-mail').toBeTruthy();

  await page.goto(link!);
  await page.getByLabel('Nova senha', { exact: true }).fill(senhaNova);
  await page.getByLabel('Confirmar nova senha').fill(senhaNova);
  await page.getByRole('button', { name: 'Redefinir senha' }).click();
  await page.waitForURL(/\/(painel|primeiros-passos|entrar)/);

  // link de uso único: a segunda tentativa com o mesmo link não pode funcionar
  await page.context().clearCookies({ name: /^(?!bancada_lang)/ });
  await page.goto(link!);
  await page.getByLabel('Nova senha', { exact: true }).fill('outra-senha-45678');
  await page.getByLabel('Confirmar nova senha').fill('outra-senha-45678');
  await page.getByRole('button', { name: 'Redefinir senha' }).click();
  await expect(page.locator('.field-error, [role=alert], .alert-error').first()).toBeVisible();

  // a senha nova funciona
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha').fill(senhaNova);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL(/\/(painel|primeiros-passos)/);
});

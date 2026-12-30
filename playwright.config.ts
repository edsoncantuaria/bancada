import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: 'list',
  use: {
    baseURL: 'http://127.0.0.1:18050',
    trace: 'on-first-retry',
    // As jornadas rodam em pt-BR; e2e/idioma-layout.spec.ts cobre o padrão EN e a troca.
    storageState: {
      cookies: [{ name: 'bancada_lang', value: 'pt_BR', domain: '127.0.0.1', path: '/', expires: -1, httpOnly: false, secure: false, sameSite: 'Lax' }],
      origins: [],
    },
  },
  projects: [
    { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
  ],
  webServer: {
    command: 'bash -lc "CACHE_STORE=file php artisan cache:clear >/dev/null && rm -f database/e2e.sqlite && touch database/e2e.sqlite && APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=$(pwd)/database/e2e.sqlite BANCADA_RATE_LIMIT=1000 SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=log APP_KEY=base64:qtuNkp0WQGBf6pR4RDtj/Xx5oD7NVu2BwzXLcqlLAfI= APP_URL=http://127.0.0.1:18050 php artisan migrate:fresh --seed --force --no-interaction >/tmp/bancada-e2e-migrate.log 2>&1 && APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=$(pwd)/database/e2e.sqlite BANCADA_RATE_LIMIT=1000 SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=log APP_KEY=base64:qtuNkp0WQGBf6pR4RDtj/Xx5oD7NVu2BwzXLcqlLAfI= APP_URL=http://127.0.0.1:18050 php artisan serve --host=127.0.0.1 --port=18050"',
    url: 'http://127.0.0.1:18050',
    reuseExistingServer: false,
    timeout: 120000,
  },
});

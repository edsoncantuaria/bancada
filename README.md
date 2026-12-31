<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="Landing page: headline and sign-up call to action above a photo of a repair bench" width="760">
</p>

<h1 align="center">Bancada</h1>

<p align="center">
  Service orders for repair shops: from device intake to delivery with warranty.<br>
  <a href="#quickstart">Quickstart</a> · <a href="docs/decisions.md">Decisions</a> · <a href="docs/revisao.md">Honest review (pt-BR)</a> · <a href="SECURITY.md">Security</a>
</p>

<p align="center"><b>English</b> · <a href="README.pt-BR.md">Português</a> · <a href="README.es.md">Español</a></p>

> [!IMPORTANT]
> Brazilian product with fictional demo data in Portuguese. It does not issue tax invoices, take online payments or integrate with ERPs. The demo credentials live only in the seeder.

<p align="center"><img src="docs/assets/preview.gif" alt="Custody tag switching between intake, quote and handover" width="760"></p>

## What it is

A web application in English (default), Brazilian Portuguese and Spanish for repair shops covering phones, computers, home appliances and light workshops. Visual identity: navy and amber, a custody tag as the landing signature, self-hosted Zilla Slab, Hanken Grotesk and Fragment Mono, and Fluent icons. The landing photo comes from [Pexels](https://www.pexels.com/photo/close-up-of-technician-repairing-electronics-with-soldering-iron-38264269/). Each device becomes a service order that moves through the repair stages; the customer confirms their identity on a signed link and approves the quote from their phone; delivery produces a warranty term with technical report, receipts and a QR label. Payments are recorded by hand at the counter: plans (cash, 50% down payment + rest on delivery, or 2–12 interest-free installments), per-installment settlement with due dates, partial payments with a live balance, a PDF receipt per payment, refunds with a required reason, and a "to receive" panel — no online gateway.

## What it is not

- It does not issue tax invoices or communicate with city hall or SEFAZ.
- It does not charge online: down payments, installments and receipts are recorded by hand, without a gateway.
- It does not store the customer's device password or pattern: it only records whether it was provided.
- It does not integrate with an ERP. See [LEGAL.md](LEGAL.md).

## Features

- Shop, team (owner, counter staff, technician) and customers with history grouped by IMEI/serial; service order opened in 4 steps with an intake checklist and up to 4 photos.
- "Today at the shop" dashboard with the repair stages, actionable exceptions (urgent, overdue, ready, parts in alert) and amounts to receive.
- Stage board with filters and an accessible "Move to..." action.
- State machine with a timeline (who, when, from/to, note) and an exit checklist lock (6 final tests) + technical report before marking "Ready".
- Technical diagnosis recorded on the ticket (with a PENDING/RECORDED badge and a timeline note); the quote only goes to the customer once the diagnosis is filled in.
- Parts inventory (`/pecas`): balance, minimum, shortage alert, reservation linked to the service order and automatic deduction when the repair is completed.
- Itemized quote, discount and versions; public approval link with the decision recorded.
- Full payment on the service order: cash plan, 50% down payment + rest on delivery, or 2–12 interest-free installments (the sum matches the total exactly, with cents adjusted on the last installment); partial payment at any time with the balance always visible (Total · Paid · Remaining); per-installment settlement with due date (overdue marked with a word and badge, plus "Charge on WhatsApp"); delivery released only with zero balance (the rest is received in the same confirmation step); PDF receipt per payment with number, installment x/y and balance after payment; refund with a required reason that restores the installments and marks the receipt as CANCELLED (never deletes); and "To receive" (pending, overdue and due within 7 days) on the dashboard and in reports.
- Live public tracking (`/acompanhar/{token}`) without exposing internal notes.
- PDFs: intake receipt, quote, delivery term with report, warranty and payment list, receipt per payment, 60x40 label with QR and A4 sheet.
- Owner reports: service orders by stage, average time per technician, revenue by payment method, average ticket, quote approval rate, most used parts/services, to receive, CSV (`UTF-8 BOM ;`).
- Installable PWA (the service worker only caches static assets) and persistent light/dark theme.

<p align="center"><img src="docs/screenshots/os-pagamentos.png" alt="OS-0013 ticket with the Payments section: 50% down payment plan with the down payment paid, pending balance with per-installment settlement, receipt REC-0004 and auditable timeline" width="760"></p>

## Screenshots

| Stage board | Service order detail |
| --- | --- |
| <img src="docs/screenshots/quadro.png" alt="Stage board with columns by repair stage, filters and accessible move action" width="560"> | <img src="docs/screenshots/detalhe.png" alt="Service order detail with diagnosis, quote, photos and timeline" width="560"> |

| Reports | Public approval (360px) |
| --- | --- |
| <img src="docs/screenshots/relatorios.png" alt="Owner reports with service orders by stage, average time, revenue and approval rate" width="560"> | <img src="docs/screenshots/aprovacao-mobile.png" alt="Public quote approval page on a phone screen" width="220"> |

## Quickstart

Requirements: PHP 8.3+ (CI runs PHP 8.5), Composer, Node.js 24 and SQLite. The mobile app also requires stable Flutter and the Android SDK.

```bash
composer setup                 # dependencies, .env, key, migrations and assets
php artisan db:seed --class=DemoSeeder
composer dev                   # opens http://localhost:8000
```

Demo users (password `senha-demo-1234`, defined in `database/seeders/DemoSeeder.php`): `dono@bancada.local`, `atendente@bancada.local`, `tecnico@bancada.local`.

Expected output of `composer check` (formatting, static analysis and tests):

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":177,"passed":177,"assertions":2327,...}
```

## Mobile app (Flutter)

`mobile/` is the Android client: sign-in, service-order list, ticket detail with the 7-station track, stage advance, photos (camera or gallery), new ticket and a ready-to-copy WhatsApp message, in English (default), Portuguese and Spanish. It talks to the `/api/v1` API (Bearer token, hashed at rest, 30-day expiry, revoked on logout) and also has an offline demo mode with 5 fictional orders from "Assistência Horizonte". Delivery stays in the web ticket because it requires receiving the balance. State uses Riverpod and interface text uses `gen-l10n` (`lib/l10n/app_en.arb` is the template). The API routes live in `routes/api.php`. See [mobile/README.md](mobile/README.md).

## What it validates

- **State machine:** every valid and invalid transition is tested.
- **Full cycle in the browser:** ticket created → diagnosis recorded → quote → approval through the public link → 50% down payment → repair with checklist/report lock → ready → rest collected at delivery with the PDF receipt verified → warranty reopening as a new ticket; plus the refused branch (quote refused → ready → R$ 0.00 delivery), in light/dark, 390/768/1024/1280/1440, with axe, zero console errors and no overflow.
- **Quote:** total always computed on the server (items, discount as value and as %); editing a sent quote invalidates the previous link and approval.
- **Payment:** the plan sums exactly to the total (cents adjusted on the last installment), overpayment is blocked, delivery with a pending balance is blocked, a refund restores the deducted installments and the PDF receipt shows the installment and the balance after payment.
- **Per-shop access:** an IDOR test for every authenticated route; photos only through an authenticated route.
- **Public link:** forged or expired signature, identity confirmation before any data, attempt limit, renewal, old version and decision already made.
- **Languages:** English by default, switching and pt-BR/es key parity (PHPUnit and browser).
- **UI:** axe with `color-contrast` enabled on the screens and on the landing page, computed-contrast test for every button and link, no horizontal overflow at 390/768/1024/1280/1440 in three languages, light and dark themes.
- **Landing:** reduced motion, content visible without JavaScript, custody tag by click and keyboard, internal links, Open Graph metadata.

## How to test

```bash
composer check        # Pint, Larastan level 5 and PHPUnit (same command as CI)
npm run test:e2e      # Playwright + axe against the built app (port 18050, isolated database)
npm run screenshots   # regenerates docs/screenshots, the hero and preview.gif
cd mobile && flutter analyze && flutter test   # mobile app
```

## Stack

PHP 8.3+ (CI runs 8.5) and Laravel 13, SQLite, Blade + Alpine.js + Tailwind CSS 4 (Vite), DomPDF and SVG QR, PHPUnit, Larastan, Pint, Playwright and axe-core. The mobile client uses Flutter, Riverpod and `gen-l10n`.

## Configuration

| Variable | Purpose |
| --- | --- |
| `APP_KEY` | Application encryption key (generated by `composer setup`) |
| `APP_URL` | Public application URL (`.env.example` uses `http://localhost:8000`) |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | Locale and fallback locale (default `en`; visitors switch between EN, PT and ES) |
| `DB_CONNECTION` | Database driver (`sqlite` by default) |
| `MAIL_MAILER` and `MAIL_*` | Outgoing e-mail (team invites and password recovery); `.env.example` uses `log` in development |
| `BANCADA_RATE_LIMIT` | Attempts per minute on login, registration, password recovery and public approval (default 5; the e2e suite uses 1000) |
| `BANCADA_CNPJ_API_URL` | CNPJ lookup endpoint (default `https://brasilapi.com.br/api/cnpj/v1`) |

No external services are required: `.env.example` is configured for SQLite and log mail.

## Docker

**Upgrading:** run `php artisan migrate --force` on the production database. The additive migration `database/migrations/2026_12_30_000001_links_publicos_assinados.php` converts quote, service-order tracking and invitation links to signed links and stores token hashes. **Links sent before this migration stop working**; send new links to customers. Keep the same `APP_KEY`. For English as the default language, set `APP_LOCALE=en` and `APP_FALLBACK_LOCALE=en`.

`Dockerfile` builds a `php:8.3-cli` image with SQLite, GD and ZIP extensions, runs `composer install` and the migrations at build time, and serves with `php artisan serve` on port 8000. Container build and runtime had not been validated at the time of the honest review; see [docs/revisao.md](docs/revisao.md).

## Documentation

[Decisions](docs/decisions.md) · [Honest review](docs/revisao.md) · [Specification](docs/ESPECIFICACAO.md) · [Contributing](CONTRIBUTING.md) · [Security](SECURITY.md) · [Legal notice](LEGAL.md) · [Mobile app](mobile/README.md)

The documents in `docs/` and `mobile/README.md` are in Portuguese.

## License

MIT. See [LICENSE](LICENSE).

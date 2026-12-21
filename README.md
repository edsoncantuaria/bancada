<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="Landing page: headline, a real photo of a phone main board and the repair stages" width="760">
</p>

<h1 align="center">Bancada</h1>

<p align="center">
  Service orders for repair shops: from device intake to delivery with warranty.<br>
  <a href="#quickstart">Quickstart</a> · <a href="docs/decisions.md">Decisions</a> · <a href="docs/revisao.md">Honest review (pt-BR)</a> · <a href="SECURITY.md">Security</a>
</p>

<p align="center"><b>English</b> · <a href="README.pt-BR.md">Português</a></p>

> [!IMPORTANT]
> Brazilian-Portuguese product with fictional demo data. It does not issue tax invoices, take online payments or integrate with ERPs. The full README is in [Portuguese](README.pt-BR.md).

## What it is

A web app for phone, computer and appliance repair shops. Visual identity: a stage board for the repair counter — cold gray work field (`#EAECEF`), a light top bar (the board gets the width), contained cobalt (`#1D4ED8`) for the primary action and the current stage, and self-hosted Titillium Web. The landing hero is a real photo of a phone main board (Raimond Spekking, CC BY-SA 4.0, via Wikimedia Commons, embedded in `public/images/placa-celular.jpg`). Each device becomes a service order that moves through the repair stages; the customer approves the quote and tracks repairs live from their phone; parts deduct automatically on completion; delivery produces a warranty term with technical report, receipts and a QR label. Payments are recorded by hand at the counter: plans (cash, 50% down payment + rest on delivery, or 2–12 interest-free installments), per-installment settlement with due dates, partial payments with a live balance, a PDF receipt per payment, refunds with a required reason, and an "to receive" panel — no online gateway.

## Quickstart

```bash
composer setup
php artisan db:seed --class=DemoSeeder
composer dev        # http://localhost:8000
```

Demo users (password `senha-demo-1234`, defined in `database/seeders/DemoSeeder.php`): `dono@bancada.local`, `atendente@bancada.local`, `tecnico@bancada.local`.

Expected output of `composer check` (formatting, static analysis and tests):

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":159,"passed":159,"assertions":659,...}
```

## What it validates

- State machine: every valid and invalid transition is tested; the landing page reads its transition count from the code.
- Full cycle in the browser: ticket created → diagnosis recorded → quote → approval through the public link → 50% down payment → repair with checklist/report lock → ready → rest collected at delivery with the PDF receipt verified → warranty reopening as a new ticket; plus the refused branch (quote refused → ready → R$ 0.00 delivery), in light/dark, 360/768/1440, with axe, zero console errors and no overflow.
- Quotes: totals always computed on the server; editing a sent quote invalidates the old link and approval.
- Payments: the plan sums exactly to the total (cents adjusted on the last installment), overpayment is blocked, delivery with a pending balance is blocked, a refund reopens the linked installment and each PDF receipt shows the installment and the balance after it.
- Per-shop access: an IDOR test for every authenticated route; photos only through an authenticated route.
- Public link: wrong token, expired, old version, decision already made.
- UI: axe with `color-contrast` enabled, computed-contrast test for every button and link, no horizontal overflow at 360/768/1440, light and dark themes.

## Mobile app (Flutter)

`mobile/` is the Android client: sign-in, service-order list, ticket detail
with the 7-station track, stage advance, photos, new ticket and a ready-to-copy
WhatsApp message, in English (default), Portuguese and Spanish. It talks to
the `/api/v1` API (Bearer token, hashed at rest, 30-day expiry) and also has an
offline demo mode with fictional orders. See [mobile/README.md](mobile/README.md).

## How to test

```bash
composer check       # Pint, Larastan level 5, PHPUnit (same as CI)
npm run test:e2e     # Playwright + axe against the built app
cd mobile && flutter analyze && flutter test   # mobile app
```

## License

MIT. See [LICENSE](LICENSE).

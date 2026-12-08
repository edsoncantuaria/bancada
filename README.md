<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="The bench rail: ticket OS-0001 at the repair stage, with the stage summary and the quote value" width="760">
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

A web app for phone, computer and appliance repair shops. Each device becomes a ticket that moves through seven numbered stations; the customer approves the quote and tracks repairs live from their phone; parts deduct automatically on completion; delivery produces a warranty term with technical report, receipts and a QR label.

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
{"tool":"phpunit","result":"passed","tests":110,"passed":110,"assertions":380,...}
```

## What it validates

- State machine: every valid and invalid transition is tested; the landing page reads its transition count from the code.
- Quotes: totals always computed on the server; editing a sent quote invalidates the old link and approval.
- Per-shop access: an IDOR test for every authenticated route; photos only through an authenticated route.
- Public link: wrong token, expired, old version, decision already made.
- UI: axe with `color-contrast` enabled, computed-contrast test for every button and link, no horizontal overflow at 360/768/1440, light and dark themes.

## How to test

```bash
composer check       # Pint, Larastan level 5, PHPUnit (same as CI)
npm run test:e2e     # Playwright + axe against the built app
```

## License

MIT. See [LICENSE](LICENSE).

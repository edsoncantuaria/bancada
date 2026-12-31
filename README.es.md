<a id="readme-top"></a>

<p align="center">
  <img src="docs/screenshots/hero.png" alt="Landing: titular y botón de registro sobre la foto de un banco de reparación" width="760">
</p>

<h1 align="center">Bancada</h1>

<p align="center">
  Órdenes de servicio para talleres de reparación: desde la entrada del aparato hasta la entrega con término y garantía.<br>
  <a href="#inicio-rápido">Inicio rápido</a> · <a href="docs/decisions.md">Decisiones</a> · <a href="docs/revisao.md">Revisión honesta (pt-BR)</a> · <a href="SECURITY.md">Seguridad</a>
</p>

<p align="center"><a href="README.md">English</a> · <a href="README.pt-BR.md">Português</a> · <b>Español</b></p>

> [!IMPORTANT]
> Producto en portugués de Brasil con datos ficticios de demostración. Bancada no emite factura fiscal, no cobra en línea ni se integra con ERP. Las credenciales de prueba solo viven en el seeder.

<p align="center"><img src="docs/assets/preview.gif" alt="Etiqueta de custodia que alterna entre ingreso, presupuesto y entrega" width="760"></p>

## Qué es

Una aplicación web en inglés (predeterminado), portugués de Brasil y español para talleres de celulares, informática, electrodomésticos y talleres ligeros. Identidad visual: azul marino y ámbar, una etiqueta de custodia como firma de la landing, Zilla Slab, Hanken Grotesk y Fragment Mono incluidas e iconos Fluent. La foto de la landing es de [Pexels](https://www.pexels.com/photo/close-up-of-technician-repairing-electronics-with-soldering-iron-38264269/). Cada equipo se convierte en una orden de servicio que pasa por las etapas de reparación; el cliente confirma su identidad en un enlace firmado y aprueba el presupuesto desde el teléfono; la entrega genera las condiciones de garantía con informe técnico, recibos y etiqueta QR. Los pagos se registran a mano en el mostrador: planes (pago único, anticipo del 50% + saldo en la entrega o 2–12 cuotas sin interés), pago por cuota con vencimiento, pagos parciales con saldo visible, recibo PDF por pago, reembolso con motivo obligatorio y panel "por cobrar" — sin pasarela en línea.

## Qué no es

- No emite factura ni documento fiscal, ni se comunica con la municipalidad o SEFAZ.
- No cobra en línea: entrada, cuotas y recibos se registran a mano, sin pasarela.
- No guarda la contraseña ni el patrón del aparato del cliente: solo registra si se informó.
- No se integra con ERP. Ver [LEGAL.md](LEGAL.md).

## Funcionalidades

- Tienda, equipo (dueño, personal de mostrador, técnico) y clientes con historial agrupado por IMEI/serie; apertura de OS en 4 pasos con checklist de entrada y hasta 4 fotos.
- Panel "Hoy en el taller" con las etapas de la reparación, excepciones accionables (urgentes, atrasadas, listas, piezas en alerta) y valores por cobrar.
- Tablero por etapa con filtros y acción accesible "Mover a...".
- Máquina de estados con línea de tiempo (quién, cuándo, de/a, nota) y bloqueo de checklist de salida (6 pruebas finales) + informe técnico antes de marcar "Listo".
- Diagnóstico técnico registrado en la ficha (con sello PENDIENTE/REGISTRADO y nota en la línea de tiempo); el presupuesto solo pasa al cliente con el diagnóstico completo.
- Inventario de piezas (`/pecas`): saldo, mínimo, alerta de falta, reserva vinculada a la OS y baja automática al concluir la reparación.
- Presupuesto por ítems, descuento y versiones; enlace público de aprobación con registro de la decisión.
- Pago completo en la orden de servicio: plan al contado, entrada del 50% + resto en la entrega o en 2–12 cuotas sin intereses (la suma cuadra exactamente con el total, con ajuste de centavos en la última cuota); pago parcial en cualquier momento con saldo siempre visible (Total · Pagado · Falta); liquidación por cuota con vencimiento (vencida señalizada con palabra y sello, más "Cobrar por WhatsApp"); entrega liberada solo con saldo cero (el resto se recibe en el mismo paso de la confirmación); recibo PDF por pago con número, cuota x/y y saldo tras el pago; anulación con motivo obligatorio que restaura las cuotas y marca el recibo como CANCELADO (nunca lo borra); y "A receber" (pendiente, vencido y por vencer en 7 días) en el panel y en los informes.
- Seguimiento público en vivo (`/acompanhar/{token}`) sin exponer notas internas.
- PDFs: comprobante de entrada, presupuesto, término de entrega con informe, garantía y lista de pagos, recibo por pago, etiqueta 60x40 con QR y hoja A4.
- Informes del dueño: OS por etapa, tiempo medio por técnico, ingresos por forma de pago, ticket medio, tasa de aprobación, piezas/servicios más usados, por cobrar, CSV (`UTF-8 BOM ;`).
- PWA instalable (el service worker solo guarda activos estáticos) y tema claro/oscuro persistente.

<p align="center"><img src="docs/screenshots/os-pagamentos.png" alt="Ficha de la OS-0013 con la sección Pagos: plan con entrada del 50% pagada, resto pendiente con liquidación por cuota, recibo REC-0004 y línea de tiempo auditable" width="760"></p>

## Capturas de pantalla

| Tablero de etapas | Detalle de la OS |
| --- | --- |
| <img src="docs/screenshots/quadro.png" alt="Tablero de etapas con columnas por etapa de la reparación, filtros y acción accesible de mover" width="560"> | <img src="docs/screenshots/detalhe.png" alt="Detalle de la orden de servicio con diagnóstico, presupuesto, fotos y línea de tiempo" width="560"> |

| Informes | Aprobación pública (360px) |
| --- | --- |
| <img src="docs/screenshots/relatorios.png" alt="Informes del dueño con OS por etapa, tiempo medio, ingresos y tasa de aprobación" width="560"> | <img src="docs/screenshots/aprovacao-mobile.png" alt="Página pública de aprobación de presupuesto en pantalla de celular" width="220"> |

## Inicio rápido

Requisitos: PHP 8.3+ (el CI ejecuta PHP 8.5), Composer, Node.js 24 y SQLite. La app móvil también requiere Flutter estable y Android SDK.

```bash
composer setup                 # dependencias, .env, clave, migraciones y assets
php artisan db:seed --class=DemoSeeder
composer dev                   # abre http://localhost:8000
```

Usuarios de demostración (contraseña `senha-demo-1234`, definidos en `database/seeders/DemoSeeder.php`): `dono@bancada.local`, `atendente@bancada.local` y `tecnico@bancada.local`.

Salida esperada de `composer check` (formateo, análisis estático y pruebas):

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":177,"passed":177,"assertions":2327,...}
```

## App móvil (Flutter)

`mobile/` es el cliente Android: inicio de sesión, lista de órdenes de servicio, detalle con el riel de las 7 estaciones, avance de etapa, fotos (cámara o galería), apertura de OS y mensaje de WhatsApp listo para copiar, en inglés (predeterminado), portugués y español. Se comunica con la API `/api/v1` (token Bearer, con hash en la base de datos, expiración de 30 días, revocado al cerrar sesión) y tiene un modo de demostración offline con 5 OS ficticias de "Assistência Horizonte". La entrega continúa en la ficha web, porque exige el cobro del saldo. El estado usa Riverpod y los textos usan `gen-l10n` (`lib/l10n/app_en.arb` es la plantilla). Las rutas de la API están en `routes/api.php`. Ver [mobile/README.md](mobile/README.md).

## Qué valida

- **Máquina de estados**: toda transición válida e inválida está probada.
- **Ciclo completo en el navegador**: OS creada → diagnóstico registrado → presupuesto → aprobación por el enlace público → entrada del 50% → reparación con bloqueo de checklist/informe → lista → resto recibido en la entrega con recibo PDF verificado → reapertura por garantía en nueva OS; y la rama rechazada (presupuesto rechazado → lista → entrega con R$ 0,00), en claro/oscuro, 390/768/1024/1280/1440, con axe, sin errores de consola y sin desbordamiento.
- **Presupuesto**: total siempre calculado en el servidor (ítems, descuento en valor y en %); editar un presupuesto enviado invalida el enlace y la aprobación anteriores.
- **Pago**: el plan cuadra con el total (centavos ajustados en la última cuota), el pago por encima del saldo está bloqueado, la entrega con saldo pendiente está bloqueada, la anulación restaura las cuotas descontadas y el recibo PDF muestra la cuota y el saldo tras el pago.
- **Acceso por tienda**: prueba de IDOR en toda ruta autenticada; fotos solo por ruta autenticada.
- **Enlace público**: token incorrecto, expirado, versión antigua y decisión ya tomada.
- **Interfaz**: axe con `color-contrast` activado en las pantallas y en la landing, prueba de contraste calculado en todo botón y enlace, sin desplazamiento horizontal en 360, 768 y 1440, tema claro y oscuro.
- **Landing**: movimiento reducido, contenido visible sin JavaScript, etiqueta de custodia con clic y teclado, enlaces internos, metadatos Open Graph.

## Cómo probar

```bash
composer check        # Pint, Larastan nivel 5 y PHPUnit (el mismo comando del CI)
npm run test:e2e      # Playwright + axe contra la app compilada (puerto 18050, base aislada)
npm run screenshots   # regenera docs/screenshots, el hero y preview.gif
cd mobile && flutter analyze && flutter test   # app móvil
```

## Tecnología

PHP 8.3+ (el CI ejecuta 8.5) y Laravel 13, SQLite, Blade + Alpine.js + Tailwind CSS 4 (Vite), DomPDF y QR en SVG, PHPUnit, Larastan, Pint, Playwright y axe-core. El cliente móvil usa Flutter, Riverpod y `gen-l10n`.

## Configuración

| Variable | Para qué |
| --- | --- |
| `APP_KEY` | Clave de cifrado de la aplicación (generada por `composer setup`) |
| `APP_URL` | URL pública de la aplicación (`.env.example` usa `http://localhost:8000`) |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | Idioma e idioma de reserva (por defecto `en`; se puede elegir EN, PT o ES) |
| `DB_CONNECTION` | Driver de la base de datos (`sqlite` por defecto) |
| `MAIL_MAILER` y `MAIL_*` | Correos salientes (invitaciones de equipo y recuperación de contraseña); `.env.example` usa `log` en desarrollo |
| `BANCADA_RATE_LIMIT` | Intentos por minuto en inicio de sesión, registro, recuperación de contraseña y aprobación pública (por defecto 5; la suite e2e usa 1000) |
| `BANCADA_CNPJ_API_URL` | Endpoint de consulta de CNPJ (por defecto `https://brasilapi.com.br/api/cnpj/v1`) |

Ningún servicio externo es obligatorio: `.env.example` ya viene configurado para SQLite y correo en log.

## Docker

**Actualización:** ejecute `php artisan migrate --force` en la base de producción. La migración aditiva `database/migrations/2026_12_30_000001_links_publicos_assinados.php` convierte los enlaces de presupuesto, seguimiento de órdenes de servicio e invitaciones en enlaces firmados y guarda los hashes de los tokens. **Los enlaces enviados antes de esta migración dejan de funcionar**; envíe nuevos enlaces a los clientes. Conserve la misma `APP_KEY`. Para usar inglés como idioma predeterminado, defina `APP_LOCALE=en` y `APP_FALLBACK_LOCALE=en`.

El `Dockerfile` arma una imagen `php:8.3-cli` con las extensiones SQLite, GD y ZIP, ejecuta `composer install` y las migraciones en el build y sirve con `php artisan serve` en el puerto 8000. El build y la ejecución en contenedor no se habían validado en la revisión honesta; ver [docs/revisao.md](docs/revisao.md).

## Documentación

[Decisiones](docs/decisions.md) · [Revisión honesta](docs/revisao.md) · [Especificación](docs/ESPECIFICACAO.md) · [Contribución](CONTRIBUTING.md) · [Seguridad](SECURITY.md) · [Aviso legal](LEGAL.md) · [App móvil](mobile/README.md)

Los documentos en `docs/` y `mobile/README.md` están en portugués.

## Licencia

MIT. Ver [LICENSE](LICENSE).

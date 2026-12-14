# Bancada — app Android (Flutter)

Cliente móvel da Bancada: login, lista de ordens de serviço, detalhe com o
trilho das 7 estações, avanço de etapa, fotos (câmera/galeria), abertura de OS
e mensagem de WhatsApp pronta para copiar. A entrega continua na ficha web,
porque exige o recebimento do saldo.

Interface em inglês (padrão), português (pt-BR) e espanhol, com `gen-l10n`
(`lib/l10n/app_en.arb` é o template). Estado com Riverpod. A identidade é a
mesma da web: tapete antiestático `#1E3631`, ficha de papel quente `#F6F3EE`,
vermelho-ferramenta `#B42318` na ação e cobre `#C88442` na presilha.

## Rodar

Pré-requisitos: Flutter estável e Android SDK.

```bash
flutter pub get
flutter analyze
flutter test
flutter build apk --debug
```

## Conectar na Bancada real

O app fala com a API `/api/v1` do Laravel (token Bearer com hash no banco,
expiração de 30 dias, revogado no logout). Na tela de login, informe a URL do
servidor e as credenciais da loja. Padrões:

- Emulador Android + `php artisan serve` no PC: `http://10.0.2.2:8000`
  (já vem preenchido; troque com `--dart-define=API_BASE_URL=https://...`).
- Aparelho físico: URL pública HTTPS da Bancada.

Usuários de demonstração do seeder web (`database/seeders/DemoSeeder.php`):
`dono@bancada.local`, `atendente@bancada.local`, `tecnico@bancada.local`.

## Demonstração offline

O botão "Explore the demo" entra sem servidor, com 5 OS fictícias da
"Assistência Horizonte": lista, busca, filtro por etapa, detalhe, avanço,
criação e foto local funcionam; nada é enviado para lugar nenhum.

## Estrutura

```text
lib/main.dart                 entrada, tema e idiomas
lib/src/theme.dart            identidade: tapete, ficha picotada, selos 01–07
lib/src/models.dart           OS, etapas, fotos, eventos
lib/src/api.dart              API real + repositório de demonstração
lib/src/state.dart            sessão e idioma (Riverpod)
lib/src/screens/              login, lista, detalhe, nova OS
lib/l10n/                     app_en.arb (template), app_pt.arb, app_es.arb
test/app_test.dart            fluxo demo, transições e estados vazios
```

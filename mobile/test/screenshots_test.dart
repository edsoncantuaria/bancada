import 'dart:io';

import 'package:bancada_app/main.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// Capturas de referência nos três idiomas (goldens).
/// Rodar: flutter test --dart-define=SCREENSHOTS=true --update-goldens test/screenshots_test.dart
/// Fora desse modo o arquivo é pulado (depende de fonte do sistema).
const _ativo = bool.fromEnvironment('SCREENSHOTS');

Future<void> _carregarFonte() async {
  for (final familia in ['Roboto', 'Ahem']) {
    await _carregarFamilia(familia);
  }
}

Future<void> _carregarFamilia(String familia) async {
  final loader = FontLoader(familia);
  for (final path in ['/usr/share/fonts/truetype/ubuntu/Ubuntu-R.ttf']) {
    final file = File(path);
    if (file.existsSync()) {
      loader.addFont(
        Future.value(ByteData.view(file.readAsBytesSync().buffer)),
      );
    }
  }
  await loader.load();
  final icons = File(
    '${Platform.environment['HOME']}/development/flutter/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf',
  );
  if (icons.existsSync()) {
    final iconLoader = FontLoader('MaterialIcons')
      ..addFont(Future.value(ByteData.view(icons.readAsBytesSync().buffer)));
    await iconLoader.load();
  }
}

void main() {
  setUpAll(_carregarFonte);

  Future<void> shot(WidgetTester tester, String nome, String lang) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(const ProviderScope(child: BancadaApp()));
    await tester.pumpAndSettle();
    if (lang != 'EN') {
      await tester.tap(find.text(lang));
      await tester.pumpAndSettle();
    }
    await expectLater(
      find.byType(BancadaApp),
      matchesGoldenFile('../docs/screenshots/login-$nome.png'),
    );
    final demo = find
        .textContaining(RegExp('demo|demonstra', caseSensitive: false))
        .first;
    await tester.tap(demo);
    await tester.pumpAndSettle();
    await expectLater(
      find.byType(BancadaApp),
      matchesGoldenFile('../docs/screenshots/lista-$nome.png'),
    );
    await tester.tap(find.text('OS-0003'));
    await tester.pumpAndSettle();
    await expectLater(
      find.byType(BancadaApp),
      matchesGoldenFile('../docs/screenshots/detalhe-$nome.png'),
    );
  }

  testWidgets('capturas EN', (t) => shot(t, 'en', 'EN'), skip: !_ativo);
  testWidgets('capturas PT', (t) => shot(t, 'pt', 'PT'), skip: !_ativo);
  testWidgets('capturas ES', (t) => shot(t, 'es', 'ES'), skip: !_ativo);
}

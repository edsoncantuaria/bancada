import 'package:bancada_app/main.dart';
import 'package:bancada_app/src/api.dart';
import 'package:bancada_app/src/models.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('demo lista 5 OS fictícias e filtra por etapa', () async {
    final repo = DemoRepository();
    expect((await repo.listar()).length, 5);
    expect((await repo.listar(status: 'pronto')).single.numero, 'OS-0005');
    expect(
      (await repo.listar(busca: 'iphone')).single.clienteNome,
      'Carla Mendes',
    );
  });

  test('demo avança etapa válida e bloqueia salto', () async {
    final repo = DemoRepository();
    final nova = await repo.transicionar(1, 'em_diagnostico');
    expect(nova.status, 'em_diagnostico');
    expect(nova.eventos.first.paraStatus, 'em_diagnostico');
    await expectLater(
      repo.transicionar(1, 'pronto'),
      throwsA(isA<ApiException>()),
    );
  });

  test('demo cria OS e adiciona foto local', () async {
    final repo = DemoRepository();
    final nova = await repo.criar({
      'cliente_nome': 'Teste',
      'tipo': 'Celular',
      'defeito_relatado': 'Não liga',
    });
    expect(nova.status, 'recebido');
    final foto = await repo.enviarFoto(nova.id, '/tmp/entrada.jpg');
    expect(foto.localPath, '/tmp/entrada.jpg');
    expect((await repo.detalhe(nova.id)).fotos.length, 1);
  });

  test('transições padrão não incluem entrega pelo app', () {
    for (final lista in transicoesPadrao.values) {
      expect(lista, isNot(contains('entregue')));
    }
  });

  testWidgets('login mostra demo e entra na lista fictícia', (tester) async {
    await tester.pumpWidget(const ProviderScope(child: BancadaApp()));
    await tester.pumpAndSettle();
    expect(find.text('Explore the demo'), findsOneWidget);
    await tester.tap(find.text('Explore the demo'));
    await tester.pumpAndSettle();
    expect(find.text('Service orders'), findsWidgets);
    expect(find.text('OS-0001'), findsOneWidget);
    expect(find.text('Celular Samsung A54'), findsOneWidget);
  });

  testWidgets('lista vazia ao buscar sem resultado', (tester) async {
    await tester.pumpWidget(const ProviderScope(child: BancadaApp()));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Explore the demo'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byType(TextField).first,
      'aparelho-que-nao-existe',
    );
    await tester.pumpAndSettle();
    expect(find.text('No orders here'), findsOneWidget);
  });
}

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'l10n/app_localizations.dart';
import 'src/screens/login.dart';
import 'src/screens/orders.dart';
import 'src/state.dart';
import 'src/theme.dart';

void main() {
  runApp(const ProviderScope(child: BancadaApp()));
}

class BancadaApp extends ConsumerStatefulWidget {
  const BancadaApp({super.key});
  @override
  ConsumerState<BancadaApp> createState() => _BancadaAppState();
}

class _BancadaAppState extends ConsumerState<BancadaApp> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(sessaoProvider.notifier).restaurar());
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(localeProvider);
    final sessao = ref.watch(sessaoProvider);
    return MaterialApp(
      onGenerateTitle: (context) => AppLocalizations.of(context)!.appTitle,
      debugShowCheckedModeBanner: false,
      theme: bancadaTheme(),
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: sessao.logado ? const OrdersScreen() : const LoginScreen(),
    );
  }
}

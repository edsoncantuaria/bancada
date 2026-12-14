import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../l10n/app_localizations.dart';
import 'api.dart';
import 'models.dart';

const apiBasePadrao = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://10.0.2.2:8000',
);

class Sessao {
  const Sessao({this.repository, this.usuario});
  final BancadaRepository? repository;
  final Usuario? usuario;
  bool get logado => repository != null && usuario != null;
}

class SessaoNotifier extends Notifier<Sessao> {
  @override
  Sessao build() => const Sessao();

  Future<void> restaurar() async {
    SharedPreferences prefs;
    try {
      prefs = await SharedPreferences.getInstance();
    } catch (_) {
      return;
    }
    final token = prefs.getString('token');
    final base = prefs.getString('base_url') ?? apiBasePadrao;
    if (token == null) return;
    final api = BancadaApi(baseUrl: base, token: token);
    try {
      final usuario = await api.me();
      state = Sessao(repository: api, usuario: usuario);
    } catch (_) {
      await prefs.remove('token');
    }
  }

  Future<void> login(String baseUrl, String email, String password) async {
    final api = BancadaApi(baseUrl: baseUrl.replaceAll(RegExp(r'/$'), ''));
    final usuario = await api.login(email, password);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('token', api.token ?? '');
    await prefs.setString('base_url', api.baseUrl);
    state = Sessao(repository: api, usuario: usuario);
  }

  Future<void> demo() async {
    final repo = DemoRepository();
    state = Sessao(repository: repo, usuario: await repo.me());
  }

  Future<void> logout() async {
    await state.repository?.logout();
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('token');
    state = const Sessao();
  }
}

final sessaoProvider = NotifierProvider<SessaoNotifier, Sessao>(
  SessaoNotifier.new,
);

class LocaleNotifier extends Notifier<Locale> {
  @override
  Locale build() => const Locale('en');
  void set(Locale locale) => state = locale;
}

final localeProvider = NotifierProvider<LocaleNotifier, Locale>(
  LocaleNotifier.new,
);

String rotuloEtapa(AppLocalizations l, String status) => switch (status) {
  'recebido' => l.stageRecebido,
  'em_diagnostico' => l.stageEmDiagnostico,
  'aguardando_aprovacao' => l.stageAguardando,
  'aprovado' => l.stageAprovado,
  'em_conserto' => l.stageEmConserto,
  'pronto' => l.stagePronto,
  'entregue' => l.stageEntregue,
  'recusado' => l.stageRecusado,
  'cancelado' => l.stageCancelado,
  _ => status,
};

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../l10n/app_localizations.dart';
import '../api.dart';
import '../state.dart';
import '../theme.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});
  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _server = TextEditingController(text: apiBasePadrao);
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _server.dispose();
    super.dispose();
  }

  Future<void> _entrar() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref
          .read(sessaoProvider.notifier)
          .login(_server.text.trim(), _email.text.trim(), _password.text);
    } catch (e) {
      setState(
        () => _error = e is ApiException
            ? e.message
            : AppLocalizations.of(context)!.errorGeneric,
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      backgroundColor: BancadaCor.tapete,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'BANCADA',
                    style: TextStyle(
                      color: BancadaCor.cobre,
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 3,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    l.loginTitle,
                    style: const TextStyle(
                      color: BancadaCor.papel,
                      fontSize: 30,
                      fontWeight: FontWeight.w800,
                      height: 1.15,
                      letterSpacing: -0.5,
                    ),
                  ),
                  const SizedBox(height: 28),
                  Ficha(
                    child: Form(
                      key: _form,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TextFormField(
                            controller: _email,
                            keyboardType: TextInputType.emailAddress,
                            autofillHints: const [AutofillHints.email],
                            decoration: InputDecoration(labelText: l.email),
                            validator: (v) => (v == null || !v.contains('@'))
                                ? l.required
                                : null,
                          ),
                          const SizedBox(height: 14),
                          TextFormField(
                            controller: _password,
                            obscureText: true,
                            autofillHints: const [AutofillHints.password],
                            decoration: InputDecoration(labelText: l.password),
                            validator: (v) =>
                                (v == null || v.isEmpty) ? l.required : null,
                          ),
                          const SizedBox(height: 14),
                          TextFormField(
                            controller: _server,
                            keyboardType: TextInputType.url,
                            decoration: InputDecoration(labelText: l.server),
                          ),
                          if (_error != null) ...[
                            const SizedBox(height: 14),
                            Text(
                              _error!,
                              style: const TextStyle(
                                color: BancadaCor.acao,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                          const SizedBox(height: 20),
                          FilledButton(
                            onPressed: _busy ? null : _entrar,
                            child: _busy
                                ? const SizedBox(
                                    width: 22,
                                    height: 22,
                                    child: CircularProgressIndicator(
                                      color: Colors.white,
                                      strokeWidth: 2.5,
                                    ),
                                  )
                                : Text(l.signIn),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  OutlinedButton(
                    onPressed: _busy
                        ? null
                        : () => ref.read(sessaoProvider.notifier).demo(),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: BancadaCor.papel,
                      side: const BorderSide(color: BancadaCor.cobre),
                      minimumSize: const Size.fromHeight(52),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(4),
                      ),
                    ),
                    child: Text(l.demo),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    l.demoHint,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      color: Color(0xFFB9C4BF),
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 20),
                  _LanguagePicker(),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _LanguagePicker extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(localeProvider);
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        for (final (code, label) in [('en', 'EN'), ('pt', 'PT'), ('es', 'ES')])
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4),
            child: ChoiceChip(
              label: Text(label),
              selected: locale.languageCode == code,
              onSelected: (_) =>
                  ref.read(localeProvider.notifier).set(Locale(code)),
            ),
          ),
      ],
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../l10n/app_localizations.dart';
import '../state.dart';
import '../theme.dart';

class CreateScreen extends ConsumerStatefulWidget {
  const CreateScreen({super.key});
  @override
  ConsumerState<CreateScreen> createState() => _CreateScreenState();
}

class _CreateScreenState extends ConsumerState<CreateScreen> {
  final _form = GlobalKey<FormState>();
  final _cliente = TextEditingController();
  final _whatsapp = TextEditingController();
  final _tipo = TextEditingController();
  final _marca = TextEditingController();
  final _modelo = TextEditingController();
  final _defeito = TextEditingController();
  final _notas = TextEditingController();
  String _prioridade = 'normal';
  bool _busy = false;

  @override
  void dispose() {
    for (final c in [
      _cliente,
      _whatsapp,
      _tipo,
      _marca,
      _modelo,
      _defeito,
      _notas,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _criar() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      await ref.read(sessaoProvider).repository!.criar({
        'cliente_nome': _cliente.text.trim(),
        'cliente_whatsapp': _whatsapp.text.trim(),
        'tipo': _tipo.text.trim(),
        'marca': _marca.text.trim(),
        'modelo': _modelo.text.trim(),
        'defeito_relatado': _defeito.text.trim(),
        'prioridade': _prioridade,
        'observacoes_internas': _notas.text.trim(),
      });
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text('$e')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    Widget campo(
      TextEditingController c,
      String label, {
      bool obrigatorio = false,
      int linhas = 1,
      TextInputType? teclado,
    }) {
      return Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: TextFormField(
          controller: c,
          maxLines: linhas,
          keyboardType: teclado,
          decoration: InputDecoration(labelText: label),
          validator: obrigatorio
              ? (v) => (v == null || v.trim().isEmpty) ? l.required : null
              : null,
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(title: Text(l.newOrder)),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Ficha(
              child: Column(
                children: [
                  campo(_cliente, l.customer, obrigatorio: true),
                  campo(_whatsapp, l.whatsapp, teclado: TextInputType.phone),
                  campo(_tipo, l.deviceType, obrigatorio: true),
                  Row(
                    children: [
                      Expanded(child: campo(_marca, l.brand)),
                      const SizedBox(width: 12),
                      Expanded(child: campo(_modelo, l.model)),
                    ],
                  ),
                  campo(_defeito, l.defect, obrigatorio: true, linhas: 3),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      l.priority,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      ChoiceChip(
                        label: Text(l.normal),
                        selected: _prioridade == 'normal',
                        onSelected: (_) =>
                            setState(() => _prioridade = 'normal'),
                      ),
                      const SizedBox(width: 8),
                      ChoiceChip(
                        label: Text(l.urgent),
                        selected: _prioridade == 'urgent',
                        selectedColor: BancadaCor.acao,
                        labelStyle: TextStyle(
                          color: _prioridade == 'urgent'
                              ? Colors.white
                              : BancadaCor.tinta,
                        ),
                        onSelected: (_) =>
                            setState(() => _prioridade = 'urgent'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  campo(_notas, l.notes, linhas: 2),
                ],
              ),
            ),
            const SizedBox(height: 18),
            FilledButton(
              onPressed: _busy ? null : _criar,
              child: _busy
                  ? const SizedBox(
                      width: 22,
                      height: 22,
                      child: CircularProgressIndicator(
                        color: Colors.white,
                        strokeWidth: 2.5,
                      ),
                    )
                  : Text(l.create),
            ),
          ],
        ),
      ),
    );
  }
}

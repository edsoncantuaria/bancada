import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';

import '../../l10n/app_localizations.dart';
import '../models.dart';
import '../state.dart';
import '../theme.dart';

class DetailScreen extends ConsumerStatefulWidget {
  const DetailScreen({super.key, required this.id});
  final int id;
  @override
  ConsumerState<DetailScreen> createState() => _DetailScreenState();
}

class _DetailScreenState extends ConsumerState<DetailScreen> {
  late Future<OrdemServico> _future;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(sessaoProvider).repository!.detalhe(widget.id);
  }

  void _recarregar() {
    setState(() {
      _future = ref.read(sessaoProvider).repository!.detalhe(widget.id);
    });
  }

  Future<void> _avancar(OrdemServico ordem, String status) async {
    final l = AppLocalizations.of(context)!;
    String? nota;
    if (status == 'cancelado') {
      nota = await _pedirTexto(l.cancelReason);
      if (nota == null || nota.isEmpty) return;
    }
    setState(() => _busy = true);
    try {
      final nova = await ref
          .read(sessaoProvider)
          .repository!
          .transicionar(ordem.id, status, nota: nota);
      setState(() => _future = Future.value(nova));
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text('$e')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<String?> _pedirTexto(String titulo) {
    final controller = TextEditingController();
    final l = AppLocalizations.of(context)!;
    return showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(titulo),
        content: TextField(
          controller: controller,
          autofocus: true,
          maxLines: 3,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text(l.back),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, controller.text.trim()),
            child: Text(l.confirm),
          ),
        ],
      ),
    );
  }

  Future<void> _foto(OrdemServico ordem) async {
    final l = AppLocalizations.of(context)!;
    final fonte = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.photo_camera_outlined),
              title: Text(l.camera),
              onTap: () => Navigator.pop(context, ImageSource.camera),
            ),
            ListTile(
              leading: const Icon(Icons.photo_library_outlined),
              title: Text(l.gallery),
              onTap: () => Navigator.pop(context, ImageSource.gallery),
            ),
          ],
        ),
      ),
    );
    if (fonte == null) return;
    final picked = await ImagePicker().pickImage(
      source: fonte,
      maxWidth: 1920,
      imageQuality: 85,
    );
    if (picked == null) return;
    setState(() => _busy = true);
    try {
      await ref
          .read(sessaoProvider)
          .repository!
          .enviarFoto(ordem.id, picked.path);
      _recarregar();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text('$e')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _whatsapp(OrdemServico ordem) async {
    final l = AppLocalizations.of(context)!;
    final mensagem = l.waTemplate(
      ordem.clienteNome ?? '',
      ordem.aparelho ?? '',
      rotuloEtapa(l, ordem.status),
      ordem.numero,
    );
    await Clipboard.setData(ClipboardData(text: mensagem));
    if (mounted) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(l.copied)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.orders)),
      body: FutureBuilder<OrdemServico>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(color: BancadaCor.tapete),
            );
          }
          if (snap.hasError || snap.data == null) {
            return Center(child: Text('${snap.error}'));
          }
          final ordem = snap.data!;
          final transicoes = transicoesPadrao[ordem.status] ?? [];
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Ficha(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          ordem.numero,
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 0.4,
                          ),
                        ),
                        const Spacer(),
                        Text(
                          rotuloEtapa(l, ordem.status),
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            color: BancadaCor.acao,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Text(
                      ordem.aparelho ?? '',
                      style: const TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.4,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      ordem.defeito,
                      style: const TextStyle(
                        fontSize: 16,
                        color: BancadaCor.tintaSecundaria,
                      ),
                    ),
                    const SizedBox(height: 14),
                    _linha(Icons.person_outline, ordem.clienteNome),
                    _linha(Icons.chat_outlined, ordem.clienteWhatsapp),
                    _linha(Icons.handyman_outlined, ordem.tecnico),
                    if (ordem.diagnostico != null &&
                        ordem.diagnostico!.isNotEmpty)
                      _bloco(l.diagnosis, ordem.diagnostico!),
                    if (ordem.observacoes != null &&
                        ordem.observacoes!.isNotEmpty)
                      _bloco(l.internalNotes, ordem.observacoes!),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              _Trilho(status: ordem.status),
              const SizedBox(height: 20),
              for (final status in transicoes.where((s) => s != 'cancelado'))
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: FilledButton.icon(
                    onPressed: _busy ? null : () => _avancar(ordem, status),
                    icon: const Icon(Icons.arrow_forward),
                    label: Text('${l.advance} ${rotuloEtapa(l, status)}'),
                  ),
                ),
              OutlinedButton.icon(
                onPressed: _busy ? null : () => _whatsapp(ordem),
                icon: const Icon(Icons.chat_outlined),
                label: Text(l.whatsappMessage),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size.fromHeight(52),
                  foregroundColor: BancadaCor.tapete,
                  side: const BorderSide(color: BancadaCor.tapete),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              if (transicoes.contains('cancelado')) ...[
                const SizedBox(height: 6),
                TextButton(
                  onPressed: _busy ? null : () => _avancar(ordem, 'cancelado'),
                  child: Text(
                    l.cancelOrder,
                    style: const TextStyle(color: BancadaCor.acao),
                  ),
                ),
              ],
              const SizedBox(height: 24),
              Row(
                children: [
                  Text(
                    l.photos,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const Spacer(),
                  TextButton.icon(
                    onPressed: _busy ? null : () => _foto(ordem),
                    icon: const Icon(Icons.add_a_photo_outlined),
                    label: Text(l.addPhoto),
                  ),
                ],
              ),
              if (ordem.fotos.isEmpty)
                Text(
                  l.photosCount('0'),
                  style: const TextStyle(color: BancadaCor.tintaSecundaria),
                )
              else
                GridView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 3,
                    crossAxisSpacing: 8,
                    mainAxisSpacing: 8,
                  ),
                  itemCount: ordem.fotos.length,
                  itemBuilder: (context, i) {
                    final foto = ordem.fotos[i];
                    final repo = ref.read(sessaoProvider).repository!;
                    return ClipRRect(
                      borderRadius: BorderRadius.circular(4),
                      child: foto.localPath != null
                          ? Image.file(File(foto.localPath!), fit: BoxFit.cover)
                          : Image.network(
                              foto.url ?? '',
                              fit: BoxFit.cover,
                              headers: repo.imageHeaders,
                              errorBuilder: (_, _, _) => const ColoredBox(
                                color: BancadaCor.linha,
                                child: Icon(Icons.broken_image_outlined),
                              ),
                            ),
                    );
                  },
                ),
              const SizedBox(height: 24),
              Text(
                l.history,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 10),
              for (final evento in ordem.eventos)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        width: 10,
                        height: 10,
                        margin: const EdgeInsets.only(top: 5),
                        decoration: const BoxDecoration(
                          shape: BoxShape.circle,
                          color: BancadaCor.cobre,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              rotuloEtapa(l, evento.paraStatus),
                              style: const TextStyle(
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            if (evento.nota != null && evento.nota!.isNotEmpty)
                              Text(
                                evento.nota!,
                                style: const TextStyle(
                                  color: BancadaCor.tintaSecundaria,
                                ),
                              ),
                            if (evento.em != null)
                              Text(
                                DateFormat.yMd(
                                  Localizations.localeOf(context).toString(),
                                ).add_Hm().format(evento.em!),
                                style: const TextStyle(
                                  color: BancadaCor.tintaSecundaria,
                                  fontSize: 12.5,
                                ),
                              ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 32),
            ],
          );
        },
      ),
    );
  }

  Widget _linha(IconData icon, String? valor) {
    if (valor == null || valor.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        children: [
          Icon(icon, size: 18, color: BancadaCor.tintaSecundaria),
          const SizedBox(width: 8),
          Expanded(child: Text(valor)),
        ],
      ),
    );
  }

  Widget _bloco(String titulo, String texto) {
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            titulo.toUpperCase(),
            style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w800,
              letterSpacing: 1.2,
              color: BancadaCor.tintaSecundaria,
            ),
          ),
          const SizedBox(height: 4),
          Text(texto),
        ],
      ),
    );
  }
}

/// Trilho das 7 estações com selos numerados; a ficha desliza até a atual.
class _Trilho extends StatelessWidget {
  const _Trilho({required this.status});
  final String status;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final atual = etapasTrilho.indexOf(status);
    return Ficha(
      child: Column(
        children: [
          Row(
            children: [
              for (var i = 0; i < etapasTrilho.length; i++) ...[
                if (i > 0)
                  Expanded(
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 350),
                      height: 3,
                      color: atual >= i ? BancadaCor.tapete : BancadaCor.linha,
                    ),
                  ),
                SeloEtapa(
                  numero: '0${i + 1}',
                  ativo: i == atual,
                  feito: atual > i,
                ),
              ],
            ],
          ),
          const SizedBox(height: 10),
          Text(
            atual >= 0 ? rotuloEtapa(l, status) : rotuloEtapa(l, status),
            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
          ),
        ],
      ),
    );
  }
}

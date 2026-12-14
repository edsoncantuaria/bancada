import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../l10n/app_localizations.dart';
import '../models.dart';
import '../state.dart';
import '../theme.dart';
import 'create.dart';
import 'detail.dart';

class OrdersScreen extends ConsumerStatefulWidget {
  const OrdersScreen({super.key});
  @override
  ConsumerState<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends ConsumerState<OrdersScreen> {
  String? _status;
  String _busca = '';
  late Future<List<OrdemServico>> _future;

  @override
  void initState() {
    super.initState();
    _future = _carregar();
  }

  Future<List<OrdemServico>> _carregar() {
    final repo = ref.read(sessaoProvider).repository!;
    return repo.listar(status: _status, busca: _busca);
  }

  void _recarregar() {
    setState(() {
      _future = _carregar();
    });
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final sessao = ref.watch(sessaoProvider);
    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l.orders,
              style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
            ),
            Text(
              [
                sessao.usuario?.lojaNome,
                if (sessao.repository?.isDemo ?? false) l.demoBadge,
              ].whereType<String>().join(' · '),
              style: const TextStyle(fontSize: 12.5, color: Color(0xFFB9C4BF)),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: l.logout,
            onPressed: () => ref.read(sessaoProvider.notifier).logout(),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: BancadaCor.acao,
        foregroundColor: Colors.white,
        onPressed: () async {
          final criou = await Navigator.of(
            context,
          ).push<bool>(MaterialPageRoute(builder: (_) => const CreateScreen()));
          if (criou == true) _recarregar();
        },
        icon: const Icon(Icons.add),
        label: Text(l.newOrder),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: TextField(
              onChanged: (v) {
                _busca = v;
                _recarregar();
              },
              decoration: InputDecoration(
                hintText: l.search,
                prefixIcon: const Icon(Icons.search),
              ),
            ),
          ),
          SizedBox(
            height: 46,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                _chip(l.all, null),
                for (final s in etapasTrilho) _chip(rotuloEtapa(l, s), s),
              ],
            ),
          ),
          Expanded(
            child: FutureBuilder<List<OrdemServico>>(
              future: _future,
              builder: (context, snap) {
                if (snap.connectionState == ConnectionState.waiting) {
                  return const Center(
                    child: CircularProgressIndicator(color: BancadaCor.tapete),
                  );
                }
                if (snap.hasError) {
                  return _Erro(mensagem: '${snap.error}', onRetry: _recarregar);
                }
                final ordens = snap.data ?? [];
                if (ordens.isEmpty) {
                  return Center(
                    child: Padding(
                      padding: const EdgeInsets.all(32),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.inbox_outlined,
                            size: 44,
                            color: BancadaCor.cobre,
                          ),
                          const SizedBox(height: 12),
                          Text(
                            l.emptyTitle,
                            style: const TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            l.emptyBody,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              color: BancadaCor.tintaSecundaria,
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                }
                return RefreshIndicator(
                  onRefresh: () async => _recarregar(),
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                    itemCount: ordens.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                    itemBuilder: (context, i) => _OrderCard(
                      ordem: ordens[i],
                      onTap: () async {
                        await Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => DetailScreen(id: ordens[i].id),
                          ),
                        );
                        _recarregar();
                      },
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _chip(String label, String? status) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label),
        selected: _status == status,
        selectedColor: BancadaCor.tapete,
        labelStyle: TextStyle(
          color: _status == status ? Colors.white : BancadaCor.tinta,
        ),
        onSelected: (_) {
          _status = status;
          _recarregar();
        },
      ),
    );
  }
}

class _OrderCard extends StatelessWidget {
  const _OrderCard({required this.ordem, required this.onTap});
  final OrdemServico ordem;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Ficha(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                ordem.numero,
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  letterSpacing: 0.4,
                  fontFeatures: [FontFeature.tabularFigures()],
                ),
              ),
              const SizedBox(width: 10),
              _StagePill(status: ordem.status),
              const Spacer(),
              if (ordem.urgente)
                const Icon(
                  Icons.priority_high,
                  size: 18,
                  color: BancadaCor.acao,
                ),
              if (ordem.atrasada)
                Padding(
                  padding: const EdgeInsets.only(left: 6),
                  child: Text(
                    l.late,
                    style: const TextStyle(
                      color: BancadaCor.acao,
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            ordem.aparelho ?? '',
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
          ),
          Text(
            ordem.defeito,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: BancadaCor.tintaSecundaria),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              const Icon(
                Icons.person_outline,
                size: 16,
                color: BancadaCor.tintaSecundaria,
              ),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  ordem.clienteNome ?? '',
                  style: const TextStyle(
                    color: BancadaCor.tintaSecundaria,
                    fontSize: 13.5,
                  ),
                ),
              ),
              if (ordem.fotosCount > 0) ...[
                const Icon(
                  Icons.photo_outlined,
                  size: 16,
                  color: BancadaCor.tintaSecundaria,
                ),
                const SizedBox(width: 4),
                Text(
                  '${ordem.fotosCount}',
                  style: const TextStyle(
                    color: BancadaCor.tintaSecundaria,
                    fontSize: 13.5,
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

class _StagePill extends StatelessWidget {
  const _StagePill({required this.status});
  final String status;
  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final pronta = status == 'pronto';
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: pronta ? BancadaCor.tapete : BancadaCor.papel,
        borderRadius: BorderRadius.circular(4),
        border: Border.all(
          color: pronta ? BancadaCor.tapete : BancadaCor.cobre,
        ),
      ),
      child: Text(
        rotuloEtapa(l, status),
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: pronta ? Colors.white : BancadaCor.tinta,
        ),
      ),
    );
  }
}

class _Erro extends StatelessWidget {
  const _Erro({required this.mensagem, required this.onRetry});
  final String mensagem;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              size: 44,
              color: BancadaCor.acao,
            ),
            const SizedBox(height: 12),
            Text(mensagem, textAlign: TextAlign.center),
            const SizedBox(height: 16),
            FilledButton(onPressed: onRetry, child: Text(l.retry)),
          ],
        ),
      ),
    );
  }
}

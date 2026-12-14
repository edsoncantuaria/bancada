import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import 'models.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode});
  final String message;
  final int? statusCode;
  @override
  String toString() => message;
}

/// Contrato único do app: a API real da Bancada e o modo demonstração
/// (fixture local) implementam a mesma interface.
abstract class BancadaRepository {
  bool get isDemo;
  String? get token;
  Map<String, String> get imageHeaders;
  Future<Usuario> login(String email, String password);
  Future<Usuario> me();
  Future<void> logout();
  Future<List<OrdemServico>> listar({String? status, String? busca});
  Future<OrdemServico> detalhe(int id);
  Future<OrdemServico> criar(Map<String, dynamic> dados);
  Future<OrdemServico> transicionar(int id, String status, {String? nota});
  Future<Foto> enviarFoto(int id, String path);
}

class BancadaApi implements BancadaRepository {
  BancadaApi({required this.baseUrl, this.token, http.Client? client})
    : _client = client ?? http.Client();

  final String baseUrl;
  @override
  String? token;
  final http.Client _client;

  @override
  bool get isDemo => false;

  @override
  Map<String, String> get imageHeaders =>
      token == null ? {} : {'Authorization': 'Bearer $token'};

  Uri _uri(String path, [Map<String, String>? query]) =>
      Uri.parse('$baseUrl/api/v1$path').replace(queryParameters: query);

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    if (token != null) 'Authorization': 'Bearer $token',
  };

  dynamic _decode(http.Response r) {
    dynamic body;
    try {
      body = jsonDecode(r.body);
    } catch (_) {
      body = null;
    }
    if (r.statusCode >= 200 && r.statusCode < 300) {
      return body;
    }
    var message = 'Erro ${r.statusCode}';
    if (body is Map && body['message'] is String) {
      message = body['message'] as String;
    }
    if (body is Map && body['errors'] is Map) {
      final errors = (body['errors'] as Map).values;
      if (errors.isNotEmpty &&
          errors.first is List &&
          (errors.first as List).isNotEmpty) {
        message = (errors.first as List).first.toString();
      }
    }
    throw ApiException(message, statusCode: r.statusCode);
  }

  Future<dynamic> _get(String path, [Map<String, String>? query]) async {
    try {
      return _decode(
        await _client
            .get(_uri(path, query), headers: _headers)
            .timeout(const Duration(seconds: 20)),
      );
    } on SocketException {
      throw ApiException('Sem conexão com o servidor.');
    }
  }

  Future<dynamic> _post(String path, [Map<String, dynamic>? data]) async {
    try {
      return _decode(
        await _client
            .post(_uri(path), headers: _headers, body: jsonEncode(data ?? {}))
            .timeout(const Duration(seconds: 20)),
      );
    } on SocketException {
      throw ApiException('Sem conexão com o servidor.');
    }
  }

  @override
  Future<Usuario> login(String email, String password) async {
    final body = await _post('/login', {
      'email': email,
      'password': password,
      'device_name': 'Bancada Android',
    }) as Map<String, dynamic>;
    token = body['token'] as String?;
    return Usuario.fromJson(body['user'] as Map<String, dynamic>);
  }

  @override
  Future<Usuario> me() async {
    final body = await _get('/me') as Map<String, dynamic>;
    return Usuario.fromJson(body['user'] as Map<String, dynamic>);
  }

  @override
  Future<void> logout() async {
    try {
      await _post('/logout');
    } catch (_) {
      // Token já inválido no servidor: a sessão local encerra do mesmo jeito.
    }
    token = null;
  }

  @override
  Future<List<OrdemServico>> listar({String? status, String? busca}) async {
    final body = await _get('/os', {
      'status': ?status,
      if (busca != null && busca.isNotEmpty) 'q': busca,
    }) as Map<String, dynamic>;
    return (body['data'] as List)
        .map((e) => OrdemServico.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  @override
  Future<OrdemServico> detalhe(int id) async {
    final body = await _get('/os/$id') as Map<String, dynamic>;
    return OrdemServico.fromJson(body['data'] as Map<String, dynamic>);
  }

  @override
  Future<OrdemServico> criar(Map<String, dynamic> dados) async {
    final body = await _post('/os', dados) as Map<String, dynamic>;
    return OrdemServico.fromJson(body['data'] as Map<String, dynamic>);
  }

  @override
  Future<OrdemServico> transicionar(
    int id,
    String status, {
    String? nota,
  }) async {
    final body = await _post('/os/$id/status', {
      'status': status,
      if (nota != null && nota.isNotEmpty) 'nota': nota,
      if (status == 'cancelado' && nota != null) 'motivo': nota,
    }) as Map<String, dynamic>;
    return OrdemServico.fromJson(body['data'] as Map<String, dynamic>);
  }

  @override
  Future<Foto> enviarFoto(int id, String path) async {
    final request = http.MultipartRequest('POST', _uri('/os/$id/fotos'))
      ..headers.addAll({
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      })
      ..files.add(await http.MultipartFile.fromPath('foto', path));
    final response = await http.Response.fromStream(
      await _client.send(request).timeout(const Duration(seconds: 60)),
    );
    final body = _decode(response) as Map<String, dynamic>;
    return Foto.fromJson(body['data'] as Map<String, dynamic>);
  }
}

/// Demonstração offline com OS fictícias ("Assistência Horizonte").
/// Nada aqui é dado real; serve para mostrar o fluxo sem servidor.
class DemoRepository implements BancadaRepository {
  final List<OrdemServico> _ordens = _fixture();
  int _proximaFoto = 100;

  @override
  bool get isDemo => true;
  @override
  String? get token => 'demo';
  @override
  Map<String, String> get imageHeaders => {};

  static List<OrdemServico> _fixture() {
    OrdemServico os(
      int id,
      String status,
      String cliente,
      String aparelho,
      String defeito, {
      String prioridade = 'normal',
      String? diagnostico,
    }) {
      return OrdemServico(
        id: id,
        numero: 'OS-${id.toString().padLeft(4, '0')}',
        status: status,
        prioridade: prioridade,
        defeito: defeito,
        clienteNome: cliente,
        clienteWhatsapp: '1199999000$id',
        aparelho: aparelho,
        tecnico: 'Técnico Exemplo',
        diagnostico: diagnostico,
        criadaEm: DateTime.now().subtract(Duration(days: id)),
        eventos: [
          Evento(
            paraStatus: status,
            nota: 'OS de demonstração.',
            em: DateTime.now(),
          ),
        ],
      );
    }

    return [
      os(
        1,
        'recebido',
        'Ana Souza',
        'Celular Samsung A54',
        'Não liga depois da queda',
      ),
      os(
        2,
        'em_diagnostico',
        'Bruno Lima',
        'Notebook Lenovo IdeaPad',
        'Desliga sozinho em 10 minutos',
        prioridade: 'urgente',
      ),
      os(
        3,
        'aguardando_aprovacao',
        'Carla Mendes',
        'Celular Apple iPhone 12',
        'Tela trincada, touch falhando',
        diagnostico: 'Módulo de tela condenado; placa íntegra.',
      ),
      os(
        4,
        'em_conserto',
        'Diego Rocha',
        'Console Sony PS5',
        'HDMI sem sinal',
        diagnostico: 'Conector HDMI com solda fria.',
      ),
      os(
        5,
        'pronto',
        'Elisa Costa',
        'Tablet Samsung Tab S8',
        'Não carrega',
        diagnostico: 'Conector de carga substituído e testado.',
      ),
    ];
  }

  @override
  Future<Usuario> login(String email, String password) async => me();

  @override
  Future<Usuario> me() async => const Usuario(
    nome: 'Dono Exemplo',
    email: 'dono@bancada.local',
    papel: 'dono',
    lojaNome: 'Assistência Horizonte (demonstração)',
  );

  @override
  Future<void> logout() async {}

  @override
  Future<List<OrdemServico>> listar({String? status, String? busca}) async {
    await Future<void>.delayed(const Duration(milliseconds: 250));
    return _ordens
        .where(
          (o) =>
              (status == null || o.status == status) &&
              (busca == null ||
                  busca.isEmpty ||
                  '${o.clienteNome} ${o.aparelho} ${o.defeito} ${o.numero}'
                      .toLowerCase()
                      .contains(busca.toLowerCase())),
        )
        .toList();
  }

  @override
  Future<OrdemServico> detalhe(int id) async =>
      _ordens.firstWhere((o) => o.id == id);

  @override
  Future<OrdemServico> criar(Map<String, dynamic> dados) async {
    final id = _ordens.length + 1;
    final nova = OrdemServico(
      id: id,
      numero: 'OS-${id.toString().padLeft(4, '0')}',
      status: 'recebido',
      prioridade: dados['prioridade'] as String? ?? 'normal',
      defeito: dados['defeito_relatado'] as String? ?? '',
      clienteNome: dados['cliente_nome'] as String?,
      clienteWhatsapp: dados['cliente_whatsapp'] as String?,
      aparelho: [
        dados['tipo'],
        dados['marca'],
        dados['modelo'],
      ].where((e) => e != null && '$e'.isNotEmpty).join(' '),
      observacoes: dados['observacoes_internas'] as String?,
      criadaEm: DateTime.now(),
      eventos: [
        Evento(
          paraStatus: 'recebido',
          nota: 'OS aberta pelo app.',
          em: DateTime.now(),
        ),
      ],
    );
    _ordens.insert(0, nova);
    return nova;
  }

  @override
  Future<OrdemServico> transicionar(
    int id,
    String status, {
    String? nota,
  }) async {
    final i = _ordens.indexWhere((o) => o.id == id);
    final atual = _ordens[i];
    if (!(transicoesPadrao[atual.status] ?? []).contains(status)) {
      throw ApiException(
        'Transição não permitida a partir de ${atual.status}.',
      );
    }
    final nova = atual.copyWith(
      status: status,
      eventos: [
        Evento(paraStatus: status, nota: nota, em: DateTime.now()),
        ...atual.eventos,
      ],
    );
    _ordens[i] = nova;
    return nova;
  }

  @override
  Future<Foto> enviarFoto(int id, String path) async {
    final i = _ordens.indexWhere((o) => o.id == id);
    final foto = Foto(
      id: _proximaFoto++,
      localPath: path,
      nome: path.split('/').last,
    );
    _ordens[i] = _ordens[i].copyWith(fotos: [..._ordens[i].fotos, foto]);
    return foto;
  }
}

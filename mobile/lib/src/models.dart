class Etapa {
  const Etapa({
    required this.status,
    required this.numero,
    required this.transicoes,
  });
  final String status;
  final String numero;
  final List<String> transicoes;

  factory Etapa.fromJson(Map<String, dynamic> j) => Etapa(
    status: j['status'] as String,
    numero: j['numero'] as String? ?? 'XX',
    transicoes: (j['transicoes'] as List? ?? []).cast<String>(),
  );
}

/// As 7 estações da ficha, na ordem do trilho.
const etapasTrilho = [
  'recebido',
  'em_diagnostico',
  'aguardando_aprovacao',
  'aprovado',
  'em_conserto',
  'pronto',
  'entregue',
];

const transicoesPadrao = <String, List<String>>{
  'recebido': ['em_diagnostico', 'cancelado'],
  'em_diagnostico': ['aguardando_aprovacao', 'cancelado'],
  'aguardando_aprovacao': ['aprovado', 'recusado', 'cancelado'],
  'aprovado': ['em_conserto', 'cancelado'],
  'em_conserto': ['pronto', 'cancelado'],
  'pronto': ['cancelado'],
  'recusado': ['pronto', 'cancelado'],
  'entregue': [],
  'cancelado': [],
};

class Foto {
  const Foto({required this.id, this.url, this.localPath, this.nome});
  final int id;
  final String? url;
  final String? localPath;
  final String? nome;

  factory Foto.fromJson(Map<String, dynamic> j) => Foto(
    id: j['id'] as int,
    url: j['url'] as String?,
    nome: j['nome_original'] as String?,
  );
}

class Evento {
  const Evento({required this.paraStatus, this.nota, this.usuario, this.em});
  final String paraStatus;
  final String? nota;
  final String? usuario;
  final DateTime? em;

  factory Evento.fromJson(Map<String, dynamic> j) => Evento(
    paraStatus: j['para_status'] as String,
    nota: j['nota'] as String?,
    usuario: j['usuario'] as String?,
    em: DateTime.tryParse(j['em'] as String? ?? ''),
  );
}

class OrdemServico {
  const OrdemServico({
    required this.id,
    required this.numero,
    required this.status,
    required this.prioridade,
    required this.defeito,
    this.clienteNome,
    this.clienteWhatsapp,
    this.aparelho,
    this.tecnico,
    this.fotosCount = 0,
    this.atrasada = false,
    this.diagnostico,
    this.observacoes,
    this.mensagemCliente,
    this.fotos = const [],
    this.eventos = const [],
    this.criadaEm,
  });
  final int id;
  final String numero;
  final String status;
  final String prioridade;
  final String defeito;
  final String? clienteNome;
  final String? clienteWhatsapp;
  final String? aparelho;
  final String? tecnico;
  final int fotosCount;
  final bool atrasada;
  final String? diagnostico;
  final String? observacoes;
  final String? mensagemCliente;
  final List<Foto> fotos;
  final List<Evento> eventos;
  final DateTime? criadaEm;

  bool get urgente => prioridade == 'urgente';
  int get indiceTrilho => etapasTrilho.indexOf(status);

  OrdemServico copyWith({
    String? status,
    List<Foto>? fotos,
    List<Evento>? eventos,
  }) {
    return OrdemServico(
      id: id,
      numero: numero,
      status: status ?? this.status,
      prioridade: prioridade,
      defeito: defeito,
      clienteNome: clienteNome,
      clienteWhatsapp: clienteWhatsapp,
      aparelho: aparelho,
      tecnico: tecnico,
      fotosCount: fotos?.length ?? fotosCount,
      atrasada: atrasada,
      diagnostico: diagnostico,
      observacoes: observacoes,
      mensagemCliente: mensagemCliente,
      fotos: fotos ?? this.fotos,
      eventos: eventos ?? this.eventos,
      criadaEm: criadaEm,
    );
  }

  factory OrdemServico.fromJson(Map<String, dynamic> j) {
    final cliente = j['cliente'] as Map<String, dynamic>?;
    final aparelho = j['aparelho'] as Map<String, dynamic>?;
    return OrdemServico(
      id: j['id'] as int,
      numero: j['numero'] as String,
      status: j['status'] as String,
      prioridade: j['prioridade'] as String? ?? 'normal',
      defeito: j['defeito_relatado'] as String? ?? '',
      clienteNome: cliente?['nome'] as String?,
      clienteWhatsapp: cliente?['whatsapp'] as String?,
      aparelho: aparelho?['descricao'] as String?,
      tecnico: j['tecnico'] as String?,
      fotosCount: j['fotos_count'] as int? ?? 0,
      atrasada: j['atrasada'] as bool? ?? false,
      diagnostico: j['diagnostico_tecnico'] as String?,
      observacoes: j['observacoes_internas'] as String?,
      mensagemCliente: j['mensagem_ao_cliente'] as String?,
      fotos: ((j['fotos'] as List?) ?? [])
          .map((e) => Foto.fromJson(e as Map<String, dynamic>))
          .toList(),
      eventos: ((j['eventos'] as List?) ?? [])
          .map((e) => Evento.fromJson(e as Map<String, dynamic>))
          .toList(),
      criadaEm: DateTime.tryParse(j['criada_em'] as String? ?? ''),
    );
  }
}

class Usuario {
  const Usuario({
    required this.nome,
    required this.email,
    required this.papel,
    this.lojaNome,
  });
  final String nome;
  final String email;
  final String papel;
  final String? lojaNome;

  factory Usuario.fromJson(Map<String, dynamic> j) => Usuario(
    nome: j['name'] as String? ?? '',
    email: j['email'] as String? ?? '',
    papel: j['papel'] as String? ?? '',
    lojaNome: (j['loja'] as Map<String, dynamic>?)?['nome'] as String?,
  );
}

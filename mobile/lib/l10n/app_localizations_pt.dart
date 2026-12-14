// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Portuguese (`pt`).
class AppLocalizationsPt extends AppLocalizations {
  AppLocalizationsPt([String locale = 'pt']) : super(locale);

  @override
  String get appTitle => 'Bancada';

  @override
  String get loginTitle => 'Ordens de serviço, da entrada à entrega';

  @override
  String get email => 'E-mail';

  @override
  String get password => 'Senha';

  @override
  String get server => 'URL do servidor';

  @override
  String get signIn => 'Entrar';

  @override
  String get demo => 'Explorar a demonstração';

  @override
  String get demoHint => 'OS fictícias, sem precisar de servidor.';

  @override
  String get orders => 'Ordens de serviço';

  @override
  String get search => 'Buscar cliente, aparelho ou defeito';

  @override
  String get all => 'Todas';

  @override
  String get emptyTitle => 'Nenhuma OS aqui';

  @override
  String get emptyBody =>
      'Quando um aparelho entrar, a ficha dele aparece nesta bancada.';

  @override
  String get newOrder => 'Nova OS';

  @override
  String get logout => 'Sair';

  @override
  String get demoBadge => 'Demonstração';

  @override
  String get customer => 'Cliente';

  @override
  String get whatsapp => 'WhatsApp';

  @override
  String get deviceType => 'Tipo de aparelho';

  @override
  String get brand => 'Marca';

  @override
  String get model => 'Modelo';

  @override
  String get defect => 'Defeito relatado';

  @override
  String get priority => 'Prioridade';

  @override
  String get normal => 'Normal';

  @override
  String get urgent => 'Urgente';

  @override
  String get notes => 'Observações internas';

  @override
  String get create => 'Abrir OS';

  @override
  String get required => 'Campo obrigatório';

  @override
  String get advance => 'Avançar para';

  @override
  String get cancelOrder => 'Cancelar OS';

  @override
  String get cancelReason => 'Motivo do cancelamento';

  @override
  String get confirm => 'Confirmar';

  @override
  String get back => 'Voltar';

  @override
  String get photos => 'Fotos';

  @override
  String get addPhoto => 'Adicionar foto';

  @override
  String get camera => 'Câmera';

  @override
  String get gallery => 'Galeria';

  @override
  String get whatsappMessage => 'Mensagem de WhatsApp';

  @override
  String get copied => 'Mensagem copiada. Cole no WhatsApp.';

  @override
  String get history => 'Histórico';

  @override
  String get diagnosis => 'Diagnóstico';

  @override
  String get internalNotes => 'Observações internas';

  @override
  String get late => 'Atrasada';

  @override
  String photosCount(String count) {
    return '$count foto(s)';
  }

  @override
  String get stageRecebido => 'Recebido';

  @override
  String get stageEmDiagnostico => 'Em diagnóstico';

  @override
  String get stageAguardando => 'Aguardando aprovação';

  @override
  String get stageAprovado => 'Aprovado';

  @override
  String get stageEmConserto => 'Em conserto';

  @override
  String get stagePronto => 'Pronto';

  @override
  String get stageEntregue => 'Entregue';

  @override
  String get stageRecusado => 'Recusado';

  @override
  String get stageCancelado => 'Cancelado';

  @override
  String waTemplate(String name, String device, String stage, String number) {
    return 'Olá, $name! Seu aparelho ($device) está na etapa: $stage. Ordem $number. Qualquer dúvida, responda por aqui.';
  }

  @override
  String get errorGeneric => 'Algo deu errado. Tente de novo.';

  @override
  String get retry => 'Tentar de novo';

  @override
  String get language => 'Idioma';
}

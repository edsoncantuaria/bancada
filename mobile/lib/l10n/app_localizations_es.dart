// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Spanish Castilian (`es`).
class AppLocalizationsEs extends AppLocalizations {
  AppLocalizationsEs([String locale = 'es']) : super(locale);

  @override
  String get appTitle => 'Bancada';

  @override
  String get loginTitle => 'Órdenes de servicio, de la entrada a la entrega';

  @override
  String get email => 'Correo';

  @override
  String get password => 'Contraseña';

  @override
  String get server => 'URL del servidor';

  @override
  String get signIn => 'Entrar';

  @override
  String get demo => 'Explorar la demostración';

  @override
  String get demoHint => 'Órdenes ficticias, sin servidor.';

  @override
  String get orders => 'Órdenes de servicio';

  @override
  String get search => 'Buscar cliente, equipo o defecto';

  @override
  String get all => 'Todas';

  @override
  String get emptyTitle => 'Sin órdenes aquí';

  @override
  String get emptyBody =>
      'Cuando entre un equipo, su ficha aparecerá en este banco.';

  @override
  String get newOrder => 'Nueva orden';

  @override
  String get logout => 'Salir';

  @override
  String get demoBadge => 'Demostración';

  @override
  String get customer => 'Cliente';

  @override
  String get whatsapp => 'WhatsApp';

  @override
  String get deviceType => 'Tipo de equipo';

  @override
  String get brand => 'Marca';

  @override
  String get model => 'Modelo';

  @override
  String get defect => 'Defecto reportado';

  @override
  String get priority => 'Prioridad';

  @override
  String get normal => 'Normal';

  @override
  String get urgent => 'Urgente';

  @override
  String get notes => 'Notas internas';

  @override
  String get create => 'Abrir orden';

  @override
  String get required => 'Campo obligatorio';

  @override
  String get advance => 'Avanzar a';

  @override
  String get cancelOrder => 'Cancelar orden';

  @override
  String get cancelReason => 'Motivo de cancelación';

  @override
  String get confirm => 'Confirmar';

  @override
  String get back => 'Volver';

  @override
  String get photos => 'Fotos';

  @override
  String get addPhoto => 'Añadir foto';

  @override
  String get camera => 'Cámara';

  @override
  String get gallery => 'Galería';

  @override
  String get whatsappMessage => 'Mensaje de WhatsApp';

  @override
  String get copied => 'Mensaje copiado. Pégalo en WhatsApp.';

  @override
  String get history => 'Historial';

  @override
  String get diagnosis => 'Diagnóstico';

  @override
  String get internalNotes => 'Notas internas';

  @override
  String get late => 'Atrasada';

  @override
  String photosCount(String count) {
    return '$count foto(s)';
  }

  @override
  String get stageRecebido => 'Recibido';

  @override
  String get stageEmDiagnostico => 'En diagnóstico';

  @override
  String get stageAguardando => 'Esperando aprobación';

  @override
  String get stageAprovado => 'Aprobado';

  @override
  String get stageEmConserto => 'En reparación';

  @override
  String get stagePronto => 'Listo';

  @override
  String get stageEntregue => 'Entregado';

  @override
  String get stageRecusado => 'Rechazado';

  @override
  String get stageCancelado => 'Cancelado';

  @override
  String waTemplate(String name, String device, String stage, String number) {
    return '¡Hola, $name! Tu equipo ($device) está en la etapa: $stage. Orden $number. Cualquier duda, responde por aquí.';
  }

  @override
  String get errorGeneric => 'Algo salió mal. Inténtalo de nuevo.';

  @override
  String get retry => 'Reintentar';

  @override
  String get language => 'Idioma';
}

// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Bancada';

  @override
  String get loginTitle => 'Service orders, from check-in to pickup';

  @override
  String get email => 'Email';

  @override
  String get password => 'Password';

  @override
  String get server => 'Server URL';

  @override
  String get signIn => 'Sign in';

  @override
  String get demo => 'Explore the demo';

  @override
  String get demoHint => 'Fictional orders, no server needed.';

  @override
  String get orders => 'Service orders';

  @override
  String get search => 'Search customer, device or defect';

  @override
  String get all => 'All';

  @override
  String get emptyTitle => 'No orders here';

  @override
  String get emptyBody =>
      'When a device checks in, its ticket shows up on this bench.';

  @override
  String get newOrder => 'New order';

  @override
  String get logout => 'Sign out';

  @override
  String get demoBadge => 'Demo';

  @override
  String get customer => 'Customer';

  @override
  String get whatsapp => 'WhatsApp';

  @override
  String get deviceType => 'Device type';

  @override
  String get brand => 'Brand';

  @override
  String get model => 'Model';

  @override
  String get defect => 'Reported defect';

  @override
  String get priority => 'Priority';

  @override
  String get normal => 'Normal';

  @override
  String get urgent => 'Urgent';

  @override
  String get notes => 'Internal notes';

  @override
  String get create => 'Open order';

  @override
  String get required => 'Required field';

  @override
  String get advance => 'Move to';

  @override
  String get cancelOrder => 'Cancel order';

  @override
  String get cancelReason => 'Cancellation reason';

  @override
  String get confirm => 'Confirm';

  @override
  String get back => 'Back';

  @override
  String get photos => 'Photos';

  @override
  String get addPhoto => 'Add photo';

  @override
  String get camera => 'Camera';

  @override
  String get gallery => 'Gallery';

  @override
  String get whatsappMessage => 'WhatsApp message';

  @override
  String get copied => 'Message copied. Paste it in WhatsApp.';

  @override
  String get history => 'History';

  @override
  String get diagnosis => 'Diagnosis';

  @override
  String get internalNotes => 'Internal notes';

  @override
  String get late => 'Late';

  @override
  String photosCount(String count) {
    return '$count photo(s)';
  }

  @override
  String get stageRecebido => 'Checked in';

  @override
  String get stageEmDiagnostico => 'Diagnosing';

  @override
  String get stageAguardando => 'Awaiting approval';

  @override
  String get stageAprovado => 'Approved';

  @override
  String get stageEmConserto => 'In repair';

  @override
  String get stagePronto => 'Ready';

  @override
  String get stageEntregue => 'Delivered';

  @override
  String get stageRecusado => 'Declined';

  @override
  String get stageCancelado => 'Cancelled';

  @override
  String waTemplate(String name, String device, String stage, String number) {
    return 'Hi $name! Your device ($device) is now at stage: $stage. Order $number. Any questions, just reply here.';
  }

  @override
  String get errorGeneric => 'Something went wrong. Try again.';

  @override
  String get retry => 'Retry';

  @override
  String get language => 'Language';
}

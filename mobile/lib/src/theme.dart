import 'package:flutter/material.dart';

/// Identidade da Bancada: tapete antiestático, ficha de papel quente,
/// vermelho-ferramenta na ação e cobre na presilha.
abstract final class BancadaCor {
  static const tapete = Color(0xFF1E3631);
  static const tapeteProfundo = Color(0xFF152824);
  static const tapeteSuperficie = Color(0xFF27443E);
  static const papel = Color(0xFFF6F3EE);
  static const ficha = Color(0xFFFFFFFF);
  static const tinta = Color(0xFF1B1A18);
  static const tintaSecundaria = Color(0xFF59544E);
  static const acao = Color(0xFFB42318);
  static const acaoEscura = Color(0xFF8A1A12);
  static const cobre = Color(0xFFC88442);
  static const linha = Color(0xFFE3DDD2);
}

ThemeData bancadaTheme() {
  final scheme = ColorScheme.fromSeed(
    seedColor: BancadaCor.tapete,
    primary: BancadaCor.acao,
    surface: BancadaCor.papel,
  );
  return ThemeData(
    useMaterial3: true,
    fontFamily: 'Roboto',
    colorScheme: scheme,
    scaffoldBackgroundColor: BancadaCor.papel,
    appBarTheme: const AppBarTheme(
      backgroundColor: BancadaCor.tapete,
      foregroundColor: BancadaCor.papel,
      elevation: 0,
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: BancadaCor.acao,
        foregroundColor: Colors.white,
        minimumSize: const Size.fromHeight(52),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(4)),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: BancadaCor.ficha,
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(4),
        borderSide: const BorderSide(color: BancadaCor.linha),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(4),
        borderSide: const BorderSide(color: BancadaCor.linha),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(4),
        borderSide: const BorderSide(color: BancadaCor.cobre, width: 2),
      ),
    ),
    chipTheme: ChipThemeData(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(4)),
      side: const BorderSide(color: BancadaCor.linha),
    ),
  );
}

/// Ficha de papel com furo de presilha em cobre e picote na lateral.
class Ficha extends StatelessWidget {
  const Ficha({super.key, required this.child, this.onTap});
  final Widget child;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: BancadaCor.ficha,
      borderRadius: BorderRadius.circular(4),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(4),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(4),
            border: Border.all(color: BancadaCor.linha),
          ),
          child: IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SizedBox(
                  width: 22,
                  child: Column(
                    children: [
                      const SizedBox(height: 14),
                      Container(
                        width: 10,
                        height: 10,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: BancadaCor.cobre,
                            width: 2.5,
                          ),
                        ),
                      ),
                      Expanded(
                        child: CustomPaint(
                          painter: _PicotePainter(),
                          size: const Size(22, double.infinity),
                        ),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(4, 14, 16, 14),
                    child: child,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _PicotePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = BancadaCor.linha
      ..strokeWidth = 1.6;
    for (double y = 8; y < size.height; y += 10) {
      canvas.drawLine(
        Offset(size.width - 1, y),
        Offset(size.width - 1, y + 5),
        paint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// Selo numerado da estação (01–07).
class SeloEtapa extends StatelessWidget {
  const SeloEtapa({
    super.key,
    required this.numero,
    required this.ativo,
    required this.feito,
  });
  final String numero;
  final bool ativo;
  final bool feito;

  @override
  Widget build(BuildContext context) {
    final cor = ativo
        ? BancadaCor.acao
        : (feito ? BancadaCor.tapete : BancadaCor.linha);
    return AnimatedContainer(
      duration: const Duration(milliseconds: 350),
      curve: Curves.easeOutCubic,
      width: 34,
      height: 34,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: ativo
            ? BancadaCor.acao
            : (feito ? BancadaCor.tapete : BancadaCor.ficha),
        border: Border.all(color: cor, width: 2),
      ),
      child: Text(
        numero,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w800,
          color: (ativo || feito) ? Colors.white : BancadaCor.tintaSecundaria,
          fontFeatures: const [FontFeature.tabularFigures()],
        ),
      ),
    );
  }
}

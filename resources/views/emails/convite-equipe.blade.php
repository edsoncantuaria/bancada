<!doctype html>
<html lang="pt-BR">
<body style="font-family: Inter, -apple-system, sans-serif; background: #F6F3EE; color: #1B1A18; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E3DED6; border-top: 4px solid #B42318; border-radius: 4px; padding: 24px;">
        <p style="font-family: monospace; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: #5B6470; margin: 0 0 6px;">Bancada · Convite de equipe</p>
        <h1 style="font-size: 20px; margin: 0 0 12px; color: #1B1A18;">Convite para a Bancada</h1>
        <p style="margin: 0 0 10px;">Olá, {{ $convite->nome }}.</p>
        <p style="margin: 0 0 18px;">Você foi convidado para entrar na equipe da <strong>{{ $convite->loja->nome }}</strong> como <strong>{{ $convite->papel }}</strong>.</p>
        <p style="margin: 0 0 18px;"><a href="{{ $url }}" style="display: inline-block; background: #B42318; color: #FFFFFF; text-decoration: none; padding: 10px 18px; border-radius: 4px; font-weight: 600;">Aceitar convite</a></p>
        <p style="font-size: 12px; color: #6B6560; margin: 0;">Este link de uso único expira em {{ $convite->expira_em->format('d/m/Y H:i') }}.</p>
    </div>
</body>
</html>

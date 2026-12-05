<!doctype html>
<html lang="pt-BR">
<body style="font-family: sans-serif; color: #121B17;">
    <h1 style="font-size:18px;">Convite para a Bancada</h1>
    <p>Olá, {{ $convite->nome }}.</p>
    <p>Você foi convidado para entrar na equipe da <strong>{{ $convite->loja->nome }}</strong> como <strong>{{ $convite->papel }}</strong>.</p>
    <p><a href="{{ $url }}">Aceitar convite</a></p>
    <p>Este link expira em {{ $convite->expira_em->format('d/m/Y H:i') }}.</p>
</body>
</html>

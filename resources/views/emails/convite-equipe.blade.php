<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<body style="font-family: 'Hanken Grotesk', Arial, sans-serif; background: #F0F1F5; color: #18203F; padding: 24px; margin: 0;">
    <div style="max-width: 520px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E6E8EF; border-radius: 12px; overflow: hidden;">
        <div style="background: #18203F; color: #FFFFFF; padding: 16px 24px; font-family: 'Zilla Slab', Georgia, serif; font-weight: 700; font-size: 18px;">{{ $convite->loja->nome }}</div>
        <div style="padding: 24px;">
            <h1 style="font-family: 'Zilla Slab', Georgia, serif; font-size: 22px; margin: 0 0 12px;">{{ __('Team invitation') }}</h1>
            <p style="margin: 0 0 10px;">{{ __('Hello, :name.', ['name' => $convite->nome]) }}</p>
            <p style="margin: 0 0 18px;">{{ __('You were invited to the team of :shop as :role.', ['shop' => $convite->loja->nome, 'role' => __($convite->papel === 'tecnico' ? 'Technician' : 'Front desk')]) }}</p>
            <p style="margin: 0 0 18px;"><a href="{{ $url }}" style="display: inline-block; background: #F5C842; color: #18203F; text-decoration: none; padding: 12px 20px; border-radius: 8px; border: 1px solid #C9A01E; font-weight: 600;">{{ __('Accept invitation') }}</a></p>
            <p style="font-size: 12px; color: #4C5370; margin: 0;">{{ __('This single-use link expires on :date.', ['date' => $convite->expira_em->format('d/m/Y H:i')]) }}</p>
        </div>
        <p style="padding: 0 24px 16px; font-size: 12px; color: #4C5370; margin: 0;">Bancada</p>
    </div>
</body>
</html>

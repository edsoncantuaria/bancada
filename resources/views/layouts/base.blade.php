<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#18203F">
    @php $descricao = $description ?? __('Service orders for repair shops: from intake to handover with warranty.'); @endphp
    <meta name="description" content="{{ $descricao }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    @if(! empty($semIndice))
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $title ?? config('app.name') }}">
        <meta property="og:description" content="{{ $descricao }}">
        <meta property="og:image" content="{{ url('/og.png') }}">
        <meta property="og:locale" content="{{ ['en' => 'en_US', 'pt_BR' => 'pt_BR', 'es' => 'es_ES'][app()->getLocale()] ?? 'en_US' }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — '.__('Service orders for repair shops') }}</title>
    <script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
        document.documentElement.classList.add('js');
        try { var t = localStorage.getItem('bancada-theme'); if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t); } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body-class')" data-t-required="{{ __('Fill in this field.') }}" data-t-invalid="{{ __('Check this field.') }}" data-t-confirm="{{ __('Confirm') }}" data-t-cancel="{{ __('Cancel') }}" data-t-continue="{{ __('Do you want to continue?') }}">
    <a class="skip-link" href="#conteudo">{{ __('Skip to content') }}</a>

    @yield('pagina')

    <div class="toasts" aria-live="polite">
        @foreach(['status' => 'ok', 'aviso' => 'falha'] as $chave => $tipo)
            @if(session($chave))
                <div class="toast toast-{{ $tipo }}" role="status" data-toast @if($tipo === 'ok') data-toast-auto @endif>
                    <p>{{ session($chave) }}</p>
                    <button type="button" class="btn-icone" data-toast-close aria-label="{{ __('Dismiss notice') }}"><x-icon name="dismiss" /></button>
                </div>
            @endif
        @endforeach
    </div>

    <div x-data class="overlay modal-overlay confirm-overlay" x-cloak x-show="$store.confirm.open" style="display:none"
         x-transition:enter="ov-enter" x-transition:enter-start="ov-from" x-transition:enter-end="ov-to"
         x-transition:leave="ov-leave" x-transition:leave-start="ov-to" x-transition:leave-end="ov-from"
         @keydown.escape.window="if ($store.confirm.open) $store.confirm.close()">
        <div class="overlay-backdrop" @click="$store.confirm.close()"></div>
        <div class="overlay-panel modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message" data-focus-trap tabindex="-1">
            <div class="modal-head"><h2 id="confirm-title" x-text="$store.confirm.title"></h2></div>
            <div class="modal-body"><p id="confirm-message" x-text="$store.confirm.message"></p></div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-confirm-cancel @click="$store.confirm.close()" x-text="$store.confirm.cancelLabel"></button>
                <button type="button" class="btn" :class="$store.confirm.danger ? 'btn-danger' : ''" data-confirm-accept @click="$store.confirm.accept()" x-text="$store.confirm.confirmLabel"></button>
            </div>
        </div>
    </div>
</body>
</html>

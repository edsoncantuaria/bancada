<!doctype html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#E8EDEA">
    <meta name="description" content="{{ $description ?? 'Bancada: ordens de serviço para assistência técnica. Da entrada à entrega.' }}">
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    <meta property="og:description" content="{{ $description ?? 'Ordens de serviço para assistência técnica. Da entrada à entrega.' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ url('/og.png') }}">
    <meta property="og:locale" content="pt_BR">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — Ordens de serviço para assistência técnica' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
@endphp
<body x-data>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    <header class="topbar no-print">
        <div class="topbar-inner">
            <a href="{{ $user ? route('painel') : route('home') }}" class="brand" aria-label="Bancada, página inicial">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="5" y="4" width="22" height="28" rx="2" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5"/>
                        <circle cx="25.5" cy="7.5" r="1.8" fill="none" stroke="var(--copper)" stroke-width="1.2"/>
                        <path d="M10 12h8M10 16h12M10 20h10" stroke="var(--ink)" stroke-width="1.2" stroke-linecap="round"/>
                        <path d="M10 26h16" stroke="var(--picote)" stroke-width="1" stroke-dasharray="1.5 1.5"/>
                        <path d="M24 23l2 2 3-4" stroke="var(--copper)" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="brand-name">Bancada</span>
            </a>

            <nav class="topbar-nav" aria-label="Principal">
                @auth
                    <a class="nav-link" href="{{ route('painel') }}" @if(request()->routeIs('painel')) aria-current="page" @endif>Painel</a>
                    <a class="nav-link" href="{{ route('os.index') }}" @if(request()->routeIs('os.*')) aria-current="page" @endif>Ordens</a>
                    <a class="nav-link" href="{{ route('clientes.index') }}" @if(request()->routeIs('clientes.*')) aria-current="page" @endif>Clientes</a>
                    @if($user->ehDono())
                        <a class="nav-link" href="{{ route('equipe.index') }}" @if(request()->routeIs('equipe.*') || request()->routeIs('convites.*')) aria-current="page" @endif>Equipe</a>
                        <a class="nav-link" href="{{ route('relatorios.index') }}" @if(request()->routeIs('relatorios.*')) aria-current="page" @endif>Relatórios</a>
                        <a class="nav-link" href="{{ route('configuracoes.edit') }}" @if(request()->routeIs('configuracoes.*')) aria-current="page" @endif>Configurações</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Sair</button>
                    </form>
                @else
                    @unless(request()->routeIs('login'))
                        <a class="btn btn-secondary btn-sm" href="{{ route('login') }}">Entrar</a>
                    @endunless
                    @unless(request()->routeIs('register'))
                        <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Criar conta</a>
                    @endunless
                @endauth
            </nav>
        </div>
    </header>

    <main id="conteudo" tabindex="-1">
        @if (session('status'))
            <div class="container-page" style="margin-top:16px;">
                <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
            </div>
        @endif
        @if (isset($errors) && $errors->any() && !isset($hideGlobalErrors))
            <div class="container-page" style="margin-top:16px;">
                <div class="alert alert-error" role="alert" aria-live="assertive">
                    <p style="font-weight:500; margin:0 0 4px;">Revise os campos abaixo.</p>
                    <ul style="padding-left:18px; margin:0; list-style:disc;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="site-footer no-print">
        <div class="container-page" style="display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap;">
            <p style="margin:0;">Bancada — ordens de serviço para assistência técnica.</p>
            <p style="margin:0;">Sem nota fiscal, sem cobrança online, sem ERP.</p>
        </div>
    </footer>

    <div x-data x-cloak x-show="$store.confirm.open" @keydown.escape.window="if ($store.confirm.open) $store.confirm.close()" class="modal-backdrop" style="display:none;" :style="$store.confirm.open ? 'display:flex' : 'display:none'">
        <div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message"
             @click.outside="if ($store.confirm.open) $store.confirm.close()"
             @keydown.tab.prevent="
                const focusable = [...$el.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex=\'-1\'])')].filter(el => !el.disabled && el.offsetParent !== null);
                if (focusable.length === 0) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if ($event.shiftKey) {
                    if (document.activeElement === first || document.activeElement === $el) { last.focus(); }
                    else { const idx = focusable.indexOf(document.activeElement); focusable[idx > 0 ? idx - 1 : focusable.length - 1].focus(); }
                } else {
                    if (document.activeElement === last) { first.focus(); }
                    else { const idx = focusable.indexOf(document.activeElement); focusable[idx >= 0 && idx < focusable.length - 1 ? idx + 1 : 0].focus(); }
                }
             ">
            <h2 id="confirm-title" x-text="$store.confirm.title"></h2>
            <p id="confirm-message" x-text="$store.confirm.message"></p>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-confirm-cancel @click="$store.confirm.close()" x-text="$store.confirm.cancelLabel"></button>
                <button type="button" class="btn btn-primary" data-confirm-accept @click="$store.confirm.accept()" x-text="$store.confirm.confirmLabel"></button>
            </div>
        </div>
    </div>
</body>
</html>

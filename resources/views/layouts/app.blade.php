<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1E3631">
    <meta name="description" content="{{ $description ?? 'Bancada: a ficha de cada aparelho, do balcão à entrega com garantia.' }}">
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
    $usarAppShell = $user !== null && $user->loja_id !== null && empty($publicLayout);
    $ehLanding = !empty($landingLayout);
    $lojaAtual = $usarAppShell ? $user->loja : null;
    $mainClass = trim('app-main main-enter '.($wideMain ?? false ? 'wide' : ''));
@endphp
<body x-data @if($ehLanding) class="is-landing" @endif>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    @if($usarAppShell)
        <header class="mob-top no-print">
            <a href="{{ route('painel') }}" class="brand" aria-label="Bancada, painel">
                <svg class="brand-mark" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="24" height="24" rx="3" stroke="currentColor" stroke-width="2"/>
                    <rect x="2" y="2" width="3" height="24" rx="1" fill="var(--accent)"/>
                    <circle cx="15" cy="9" r="2.2" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M11 16h9M11 20h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="square"/>
                </svg>
                <span>Bancada</span>
            </a>
            <div style="display:flex;gap:8px;align-items:center">
                <button type="button" class="theme-btn" data-toggle-theme aria-pressed="false">
                    <span class="sr-only">Tema: </span><span data-theme-label>Escuro</span>
                </button>
                @can('create', \App\Models\OrdemServico::class)
                    <a href="{{ route('os.create') }}" class="btn btn-sm">+ Nova OS</a>
                @endcan
            </div>
        </header>

        <div class="app-shell">
            <aside class="sidebar no-print" aria-label="Menu da oficina">
                <div class="sidebar-head">
                    <a href="{{ route('painel') }}" class="brand" aria-label="Bancada, painel">
                        <svg class="brand-mark" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                            <rect x="2" y="2" width="24" height="24" rx="3" stroke="currentColor" stroke-width="2"/>
                            <rect x="2" y="2" width="3" height="24" rx="1" fill="var(--accent)"/>
                            <circle cx="15" cy="9" r="2.2" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M11 16h9M11 20h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="square"/>
                        </svg>
                        <span>Bancada</span>
                    </a>
                    @if($lojaAtual)
                        <div class="loja-chip">
                            <strong>{{ $lojaAtual->nome }}</strong>
                            @if($lojaAtual->uf)<span>{{ $lojaAtual->uf }}</span>@endif
                        </div>
                    @endif
                </div>

                <nav class="sidebar-nav" aria-label="Principal">
                    <a href="{{ route('painel') }}" class="nav-item" @if(request()->routeIs('painel')) aria-current="page" @endif>Painel</a>
                    <a href="{{ route('os.index') }}" class="nav-item" @if(request()->routeIs('os.index') || request()->routeIs('os.show')) aria-current="page" @endif>
                        Quadro
                        @if(isset($sidebarOsCount) && $sidebarOsCount > 0)
                            <span class="nav-badge">{{ $sidebarOsCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('clientes.index') }}" class="nav-item" @if(request()->routeIs('clientes.*')) aria-current="page" @endif>Clientes</a>
                    <a href="{{ route('pecas.index') }}" class="nav-item" @if(request()->routeIs('pecas.*')) aria-current="page" @endif>
                        Peças
                        @if(isset($sidebarPecasAlertaCount) && $sidebarPecasAlertaCount > 0)
                            <span class="nav-badge">{{ $sidebarPecasAlertaCount }}</span>
                        @endif
                    </a>

                    @if($user->ehDono())
                        <div class="nav-sep" role="separator"></div>
                        <a href="{{ route('relatorios.index') }}" class="nav-item" @if(request()->routeIs('relatorios.*')) aria-current="page" @endif>Relatórios</a>
                        <a href="{{ route('equipe.index') }}" class="nav-item" @if(request()->routeIs('equipe.*') || request()->routeIs('convites.*')) aria-current="page" @endif>Equipe</a>
                        <a href="{{ route('configuracoes.edit') }}" class="nav-item" @if(request()->routeIs('configuracoes.*')) aria-current="page" @endif>Configurações</a>
                    @endif
                </nav>

                <div class="sidebar-foot">
                    <div class="foot-row">
                        <button type="button" class="theme-btn" data-toggle-theme aria-pressed="false" style="flex:1">
                            Tema: <span data-theme-label>Escuro</span>
                        </button>
                    </div>
                    <div class="foot-row">
                        <div class="user-meta">
                            <b>{{ $user->name }}</b>
                            {{ $user->email }}
                        </div>
                        <form method="POST" action="{{ route('logout') }}" style="display:inline">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">Sair</button>
                        </form>
                    </div>
                </div>
            </aside>

            <main id="conteudo" class="{{ $mainClass }}" tabindex="-1">
                @if (session('status'))
                    <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
                @endif
                @if (session('aviso'))
                    <div class="alert alert-error" role="status" aria-live="polite"><strong>Atenção:</strong> {{ session('aviso') }}</div>
                @endif
                @if (isset($errors) && $errors->any() && !isset($hideGlobalErrors))
                    <div class="alert alert-error" role="alert" aria-live="assertive">
                        <p style="font-weight:600; margin:0 0 4px;">Revise os campos abaixo.</p>
                        <ul style="padding-left:18px; margin:0; list-style:disc;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>

        <nav class="mob-bottom no-print" aria-label="Menu rápido mobile">
            <a href="{{ route('painel') }}" @if(request()->routeIs('painel')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                <span>Painel</span>
            </a>
            <a href="{{ route('os.index') }}" @if(request()->routeIs('os.index') || request()->routeIs('os.show')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="5" height="16"/><rect x="10" y="4" width="5" height="11"/><rect x="17" y="4" width="4" height="14"/></svg>
                <span>Quadro</span>
            </a>
            <a href="{{ route('os.create') }}" @if(request()->routeIs('os.create')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                <span>Nova OS</span>
            </a>
            <a href="{{ route('pecas.index') }}" @if(request()->routeIs('pecas.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 2L3 7v10l9 5 9-5V7l-9-5z"/><path d="M3 7l9 5 9-5M12 12v10"/></svg>
                <span>Peças</span>
            </a>
            <button type="button" id="btn-mob-mais" aria-expanded="false" aria-controls="mob-drawer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <span>Mais</span>
            </button>
        </nav>

        <div id="mob-drawer" class="mob-drawer no-print" hidden>
            <div class="mob-drawer-grid">
                <a href="{{ route('clientes.index') }}" @if(request()->routeIs('clientes.*')) class="ativo" @endif>Clientes</a>
                @if($user->ehDono())
                    <a href="{{ route('relatorios.index') }}" @if(request()->routeIs('relatorios.*')) class="ativo" @endif>Relatórios</a>
                    <a href="{{ route('equipe.index') }}" @if(request()->routeIs('equipe.*')) class="ativo" @endif>Equipe</a>
                    <a href="{{ route('configuracoes.edit') }}" @if(request()->routeIs('configuracoes.*')) class="ativo" @endif>Configurações</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit">Sair</button>
                </form>
            </div>
        </div>
    @else
        <header class="pub-header topbar no-print {{ $ehLanding ? 'is-mat' : '' }}">
            <div class="pub-header-in topbar-inner">
                <a href="{{ $user ? route('painel') : route('home') }}" class="brand">
                    <svg class="brand-mark" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                        <rect x="2" y="2" width="24" height="24" rx="3" stroke="currentColor" stroke-width="2"/>
                        <rect x="2" y="2" width="3" height="24" rx="1" fill="var(--copper)"/>
                        <circle cx="15" cy="9" r="2.2" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M11 16h9M11 20h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="square"/>
                    </svg>
                    <span>{{ $publicBrand ?? 'Bancada' }}</span>
                </a>

                <nav class="pub-nav topbar-nav" aria-label="Principal">
                    @auth
                        <a href="{{ route('painel') }}" class="btn btn-sec btn-sm">Painel</a>
                        <form method="POST" action="{{ route('logout') }}" style="display:inline">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">Sair</button>
                        </form>
                    @else
                        @unless(request()->routeIs('login') || !empty($hideAuthNav))
                            <a href="{{ route('login') }}" class="btn {{ $ehLanding ? 'lp-btn-ghost' : 'btn-sec' }} btn-sm">Entrar</a>
                        @endunless
                        @unless(request()->routeIs('register') || !empty($hideAuthNav))
                            <a href="{{ route('register') }}" class="btn {{ $ehLanding ? 'lp-btn-primary' : '' }} btn-sm">{{ $ehLanding ? 'Abrir a bancada' : 'Criar conta' }}</a>
                        @endunless
                    @endauth
                    <button type="button" class="theme-btn {{ $ehLanding ? 'is-mat' : '' }}" data-toggle-theme aria-pressed="false">
                        <span class="sr-only">Tema: </span><span data-theme-label>Escuro</span>
                    </button>
                </nav>
            </div>
        </header>

        <main id="conteudo" tabindex="-1">
            @if (session('status'))
                <div class="wrap" style="margin-top:16px;">
                    <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
                </div>
            @endif
            @if (isset($errors) && $errors->any() && !isset($hideGlobalErrors))
                <div class="wrap" style="margin-top:16px;">
                    <div class="alert alert-error" role="alert" aria-live="assertive">
                        <p style="font-weight:600; margin:0 0 4px;">Revise os campos abaixo.</p>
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

        <footer class="pub-footer site-footer no-print {{ $ehLanding ? 'is-mat' : '' }}">
            <div class="wrap" style="display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                <p>Bancada — a ficha de cada aparelho, da entrada à entrega com garantia.</p>
                <p>Sem nota fiscal, sem cobrança online, sem ERP.</p>
            </div>
        </footer>
    @endif

    <div id="toast" class="toast" aria-live="polite"></div>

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
                <button type="button" class="btn btn-sec" data-confirm-cancel @click="$store.confirm.close()" x-text="$store.confirm.cancelLabel"></button>
                <button type="button" class="btn" data-confirm-accept @click="$store.confirm.accept()" x-text="$store.confirm.confirmLabel"></button>
            </div>
        </div>
    </div>
</body>
</html>

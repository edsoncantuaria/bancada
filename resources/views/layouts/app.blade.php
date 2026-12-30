@extends('layouts.base')

@section('body-class', 'app')

@section('pagina')
    @php
        $user = auth()->user();
        $loja = $user->loja;
        $podeAbrir = $user->can('create', \App\Models\OrdemServico::class);
    @endphp
    <header class="topbar no-print">
        <button type="button" class="btn-icone topbar-menu" data-overlay-open="drawer" aria-label="{{ __('Open menu') }}"><x-icon name="navigation" /></button>
        <a href="{{ route('painel') }}" class="topbar-marca">
            <x-marca />
        </a>
        <span class="topbar-loja">{{ $loja->nome }}</span>
        <form class="topbar-busca" role="search" method="GET" action="{{ route('os.index') }}">
            <label class="sr-only" for="busca-global">{{ __('Search service orders') }}</label>
            <x-icon name="search" />
            <input id="busca-global" type="search" name="q" value="{{ request()->routeIs('os.index') ? request('q') : '' }}" placeholder="{{ __('Search service orders') }}">
        </form>
        @if($podeAbrir)
            <a href="{{ route('os.create') }}" class="btn topbar-nova"><x-icon name="add" /><span>{{ __('New service order') }}</span></a>
        @endif
        <div class="menu" data-menu>
            <button type="button" class="avatar" data-menu-btn aria-expanded="false" aria-controls="menu-conta" aria-label="{{ __('Account menu') }}">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</button>
            <div class="menu-painel" id="menu-conta" data-menu-panel hidden>
                <div class="menu-quem">
                    <strong>{{ $user->name }}</strong>
                    <span>{{ $user->email }}</span>
                </div>
                @if($user->ehDono())
                    <a href="{{ route('configuracoes.edit') }}" class="menu-item"><x-icon name="settings" />{{ __('Shop settings') }}</a>
                @endif
                <div class="menu-linha">
                    <span><x-icon name="globe" />{{ __('Language') }}</span>
                    <x-idioma />
                </div>
                <button type="button" class="menu-item" data-toggle-theme aria-pressed="false">
                    <x-icon name="weather-moon" class="icon so-claro" /><x-icon name="weather-sunny" class="icon so-escuro" />
                    <span>{{ __('Theme') }}: <span data-theme-label data-light="{{ __('Light') }}" data-dark="{{ __('Dark') }}"></span></span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="menu-item"><x-icon name="sign-out" />{{ __('Sign out') }}</button>
                </form>
            </div>
        </div>
    </header>

    <div class="shell">
        <nav class="sidenav no-print" aria-label="{{ __('Main') }}">
            @include('layouts._nav')
        </nav>
        <main id="conteudo" class="main" tabindex="-1">
            <div class="main-in {{ ($wideMain ?? false) ? 'main-wide' : '' }}">
                @include('layouts._erros')
                @yield('content')
            </div>
        </main>
    </div>

    <div id="drawer" class="overlay drawer-overlay no-print" data-overlay hidden>
        <div class="overlay-backdrop" data-overlay-close></div>
        <div class="overlay-panel drawer" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}" tabindex="-1">
            <div class="drawer-head">
                <x-marca />
                <button type="button" class="btn-icone" data-overlay-close aria-label="{{ __('Close') }}"><x-icon name="dismiss" /></button>
            </div>
            <form class="topbar-busca drawer-busca" role="search" method="GET" action="{{ route('os.index') }}">
                <label class="sr-only" for="busca-drawer">{{ __('Search service orders') }}</label>
                <x-icon name="search" />
                <input id="busca-drawer" type="search" name="q" placeholder="{{ __('Search service orders') }}">
            </form>
            <nav class="drawer-nav" aria-label="{{ __('Main') }}">
                @include('layouts._nav')
            </nav>
        </div>
    </div>
@endsection

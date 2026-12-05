<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <a href="#conteudo" class="skip-link">Pular para o conteúdo</a>
    <header>
        <div>
            <a href="{{ auth()->check() ? route('painel') : route('home') }}"><strong>{{ config('app.name') }}</strong></a>
            @auth
                <nav>
                    <a href="{{ route('painel') }}">Painel</a>
                    <a href="{{ route('os.index') }}">OS</a>
                    <a href="{{ route('clientes.index') }}">Clientes</a>
                    @if(auth()->user()->ehDono())
                        <a href="{{ route('equipe.index') }}">Equipe</a>
                        <a href="{{ route('relatorios.index') }}">Relatórios</a>
                        <a href="{{ route('configuracoes.edit') }}">Configurações</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" style="display:inline">
                        @csrf
                        <button type="submit">Sair</button>
                    </form>
                </nav>
            @else
                <nav>
                    <a href="{{ route('login') }}">Entrar</a>
                    <a href="{{ route('register') }}">Criar conta</a>
                </nav>
            @endauth
        </div>
    </header>

    <main id="conteudo" tabindex="-1">
        @if (session('status'))
            <div role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>
</body>
</html>

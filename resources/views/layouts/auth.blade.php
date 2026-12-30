@extends('layouts.base')

@section('body-class', 'acesso')

@section('pagina')
    <div class="acesso-grid">
        <aside class="acesso-lado">
            <a href="{{ route('home') }}"><x-marca /></a>
            <p class="acesso-frase">{{ __('From intake to handover, one record per device.') }}</p>
        </aside>
        <main id="conteudo" class="acesso-main" tabindex="-1">
            <x-idioma />
            <div class="acesso-form">
                @include('layouts._erros')
                @yield('content')
            </div>
        </main>
    </div>
@endsection

@extends('layouts.base')

@section('body-class', 'publico')

{{-- Faixa com a oficina emissora; a marca do sistema fica só no rodapé. --}}
@section('pagina')
    <header class="faixa">
        <div class="faixa-in">
            @if(! empty($emissor))
                <span class="faixa-emissor">{{ $emissor }}</span>
            @else
                <a href="{{ route('home') }}"><x-marca /></a>
            @endif
            <x-idioma />
        </div>
    </header>
    <main id="conteudo" class="coluna" tabindex="-1">
        @include('layouts._erros')
        @yield('content')
    </main>
    <footer class="rodape-mini"><x-marca /></footer>
@endsection

@php use App\Http\Middleware\SetLocale; @endphp
<nav {{ $attributes->merge(['class' => 'idioma']) }} aria-label="{{ __('Language') }}">
    @foreach(SetLocale::LOCALES as $codigo => $sigla)
        <a href="{{ route('idioma', $codigo) }}" lang="{{ str_replace('_', '-', $codigo) }}" @if(app()->getLocale() === $codigo) aria-current="true" @endif>{{ $sigla }}</a>
    @endforeach
</nav>

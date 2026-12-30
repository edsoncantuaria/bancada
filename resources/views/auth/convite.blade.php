@extends('layouts.publico', ['emissor' => $convite->loja->nome, 'title' => __('Accept invitation'), 'semIndice' => true])

@section('content')
<section class="painel">
    <h1>{{ __('Accept invitation') }}</h1>
    <p class="muted">{{ __('You were invited to the team of :shop as :role.', ['shop' => $convite->loja->nome, 'role' => __($convite->papel === 'tecnico' ? 'Technician' : 'Front desk')]) }}</p>
    <p>{{ __('E-mail') }}: <strong>{{ $convite->email }}</strong></p>
    <form method="POST" action="{{ $action }}">
        @csrf
        <div class="campo">
            <label for="password">{{ __('Choose your password') }}</label>
            <input id="password" name="password" type="password" class="input" required minlength="10" autocomplete="new-password">
            <p class="field-hint">{{ __('At least 10 characters.') }}</p>
        </div>
        <div class="campo">
            <label for="password_confirmation">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-block">{{ __('Accept invitation') }}</button>
    </form>
</section>
@endsection

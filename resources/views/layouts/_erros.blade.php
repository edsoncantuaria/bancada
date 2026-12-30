@if (isset($errors) && $errors->any())
    <div class="alert alert-error" role="alert">
        <p class="alert-titulo">{{ __('Check the fields below.') }}</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

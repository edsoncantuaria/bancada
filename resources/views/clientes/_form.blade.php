<div class="modal-body">
    <div class="campo">
        <label for="{{ $p }}-nome">{{ __('Full name') }}</label>
        <input id="{{ $p }}-nome" name="nome" type="text" class="input" required value="{{ old('nome', $cliente?->nome) }}">
    </div>
    <div class="grid-2">
        <div class="campo">
            <label for="{{ $p }}-wpp">WhatsApp</label>
            <input id="{{ $p }}-wpp" name="whatsapp" type="tel" class="input mono" data-mask="phone" placeholder="(11) 91234-5678" value="{{ old('whatsapp', \App\Support\Formato::telefone($cliente?->whatsapp)) }}">
        </div>
        <div class="campo">
            <label for="{{ $p }}-cpf">{{ __('CPF or CNPJ (optional)') }}</label>
            <input id="{{ $p }}-cpf" name="cpf_cnpj" type="text" class="input mono" data-mask="doc" value="{{ old('cpf_cnpj', $cliente?->cpf_cnpj) }}">
        </div>
    </div>
    <div class="campo">
        <label for="{{ $p }}-email">{{ __('E-mail (optional)') }}</label>
        <input id="{{ $p }}-email" name="email" type="email" class="input" value="{{ old('email', $cliente?->email) }}">
    </div>
</div>

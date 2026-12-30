@props(['nome' => 'Bancada'])
<span {{ $attributes->merge(['class' => 'marca']) }}>
    <svg class="marca-etiqueta" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M7.4 2h9.2L21 7.6v12.6a1.8 1.8 0 0 1-1.8 1.8H4.8A1.8 1.8 0 0 1 3 20.200V7.6z" fill="#F5C842"/>
        <circle cx="12" cy="8" r="2.4" fill="#18203F"/>
        <path d="M7.5 14h9M7.5 17.500h6" stroke="#18203F" stroke-width="1.6" stroke-linecap="round"/>
    </svg>
    <span class="marca-nome">{{ $nome }}</span>
</span>

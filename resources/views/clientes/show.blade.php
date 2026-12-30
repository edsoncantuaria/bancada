@extends('layouts.app', ['title' => $cliente->nome])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\Moeda;
    $wa = $cliente->whatsappSomenteDigitos();
    $aba = request('tab') === 'details' ? 'details' : 'orders';
@endphp

<div class="page-head">
    <div>
        <p class="trilha"><a href="{{ route('clientes.index') }}">{{ __('Customers') }}</a></p>
        <h1>{{ $cliente->nome }}</h1>
        <p class="page-lead mono">{{ $cliente->whatsapp ? \App\Support\Formato::telefone($cliente->whatsapp) : __('No WhatsApp') }}</p>
    </div>
    <div class="head-actions">
        @if($wa)<a href="https://wa.me/55{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sec">WhatsApp</a>@endif
        @can('update', $cliente)
            <button type="button" class="btn btn-sec" data-overlay-open="modal-cliente"><x-icon name="edit" />{{ __('Edit customer') }}</button>
        @endcan
    </div>
</div>

<div data-tabs data-url-param="tab">
    <div class="abas" role="tablist" aria-label="{{ __('Customer sections') }}">
        <button type="button" role="tab" id="aba-orders" aria-controls="painel-orders" data-tab="orders" aria-selected="{{ $aba === 'orders' ? 'true' : 'false' }}">{{ __('Service orders') }}</button>
        <button type="button" role="tab" id="aba-details" aria-controls="painel-details" data-tab="details" aria-selected="{{ $aba === 'details' ? 'true' : 'false' }}">{{ __('Devices and details') }}</button>
    </div>

    <div id="painel-orders" role="tabpanel" aria-labelledby="aba-orders" data-panel="orders" class="aba-painel {{ $aba === 'orders' ? 'is-active' : '' }}">
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Device') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Opened') }}</th><th class="num">{{ __('Quote') }}</th></tr></thead>
                <tbody>
                    @forelse($cliente->ordensServico as $os)
                        @php $orc = $os->ultimaVersaoOrcamento(); @endphp
                        <tr>
                            <td class="mono"><a href="{{ route('os.show', $os) }}"><strong>{{ $os->numeroFormatado() }}</strong></a></td>
                            <td>{{ $os->aparelho->descricaoCurta() ?: __('Device') }}</td>
                            <td><span class="selo st-{{ $os->status }}">{{ __(StatusOS::labelCurta($os->status)) }}</span></td>
                            <td class="mono">{{ $os->created_at->format('d/m/Y') }}</td>
                            <td class="num mono">{{ $orc ? Moeda::formatar($orc->total_centavos) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="vazio">{{ __('No service orders for this customer.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="painel-details" role="tabpanel" aria-labelledby="aba-details" data-panel="details" class="aba-painel stack {{ $aba === 'details' ? 'is-active' : '' }}">
        <section class="painel" aria-labelledby="sec-dados">
            <h2 id="sec-dados">{{ __('Details') }}</h2>
            <dl class="fatos fatos-grid">
                <div><dt>{{ __('E-mail') }}</dt><dd>{{ $cliente->email ?: '—' }}</dd></div>
                <div><dt>CPF / CNPJ</dt><dd class="mono">{{ $cliente->cpf_cnpj ?: '—' }}</dd></div>
            </dl>
        </section>
        <section class="painel" aria-labelledby="sec-historico">
            <div class="painel-topo">
                <h2 id="sec-historico">{{ __('History by device (IMEI / serial)') }}</h2>
                <span class="mono muted">{{ __(':devices device(s) · :orders order(s)', ['devices' => $aparelhosAgrupados->count(), 'orders' => $cliente->ordensServico->count()]) }}</span>
            </div>
            @forelse($aparelhosAgrupados as $ap)
                <article class="aparelho">
                    <h3>{{ trim($ap['marca'].' '.$ap['modelo']) ?: $ap['tipo'] }} <span class="muted">({{ $ap['tipo'] }}@if($ap['cor']) · {{ $ap['cor'] }}@endif)</span></h3>
                    <p class="mono muted">{{ $ap['serie_imei'] ? __('IMEI/serial :serial', ['serial' => $ap['serie_imei']]) : __('No serial number') }}</p>
                    <ul class="timeline">
                        @foreach($ap['ordens'] as $idx => $os)
                            <li class="{{ $idx === 0 ? 'atual' : '' }}">
                                <div class="tl-head"><a href="{{ route('os.show', $os) }}" class="mono">{{ $os->numeroFormatado() }}</a> · {{ __(StatusOS::labelCurta($os->status)) }}</div>
                                <div class="tl-meta mono">{{ $os->created_at->format('d/m/Y') }}</div>
                                <div class="tl-nota">{{ $os->defeito_relatado }}</div>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @empty
                <p class="muted">{{ __('No devices registered yet.') }}</p>
            @endforelse
        </section>
    </div>
</div>

@can('update', $cliente)
    <x-modal id="modal-cliente" :title="__('Edit customer')">
        <form method="POST" action="{{ route('clientes.update', $cliente) }}" class="modal-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="modal-cliente">
            @include('clientes._form', ['p' => 'ec', 'cliente' => $cliente])
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn">{{ __('Save changes') }}</button>
            </div>
        </form>
    </x-modal>
@endcan
@endsection

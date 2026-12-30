@extends('layouts.app', ['title' => __('Parts')])

@section('content')
@php
    use App\Domain\Pagamento\Moeda;
    $podeCriar = auth()->user()->can('create', \App\Models\Peca::class);
    $primeira = $todasPecas->first();
@endphp
<div class="page-head">
    <h1>{{ __('Parts stock') }}</h1>
    @if($podeCriar)
        <div class="head-actions">
            @if($primeira)
                <button type="button" class="btn btn-sec" data-overlay-open="modal-entrada">{{ __('Record entry') }}</button>
            @endif
            <button type="button" class="btn" data-overlay-open="modal-nova-peca"><x-icon name="add" />{{ __('New part') }}</button>
        </div>
    @endif
</div>

<div data-tabs>
    <div class="abas" role="tablist" aria-label="{{ __('Parts sections') }}">
        <button type="button" role="tab" id="aba-stock" aria-controls="painel-stock" data-tab="stock" aria-selected="true">{{ __('Stock') }}</button>
        <button type="button" role="tab" id="aba-moves" aria-controls="painel-moves" data-tab="moves" aria-selected="false">{{ __('Movements') }}</button>
    </div>

    <div id="painel-stock" role="tabpanel" aria-labelledby="aba-stock" data-panel="stock" class="aba-painel is-active">
        <div class="filtros-bar">
            <div class="seg" role="group" aria-label="{{ __('Filter parts') }}">
                <a href="{{ route('pecas.index') }}" @if($filtro !== 'alerta') aria-current="true" @endif>{{ __('All parts (:count)', ['count' => $totalItens]) }}</a>
                <a href="{{ route('pecas.index', ['filtro' => 'alerta']) }}" @if($filtro === 'alerta') aria-current="true" @endif>{{ __('Below minimum only (:count)', ['count' => $totalAlerta]) }}</a>
            </div>
            @if($totalZeradas > 0)<span class="selo st-alerta">{{ __(':count out of stock', ['count' => $totalZeradas]) }}</span>@endif
        </div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Part') }}</th><th class="num">{{ __('Stock / Min.') }}</th><th>{{ __('State') }}</th><th class="num">{{ __('Sale price') }}</th>@if($podeCriar)<th>{{ __('Actions') }}</th>@endif</tr></thead>
                <tbody>
                    @forelse($pecas as $peca)
                        @php $res = $reservasPorPeca->get($peca->id, collect())->first(); @endphp
                        <tr>
                            <td class="mono"><strong>{{ $peca->sku }}</strong></td>
                            <td>
                                <strong>{{ $peca->nome }}</strong>
                                <span class="muted bloco">{{ $peca->categoria ?: __('Part') }}@if($res && $res->ordemServico) · {{ __('Reserved for') }} <a href="{{ route('os.show', $res->ordemServico) }}" class="mono">{{ $res->ordemServico->numeroFormatado() }}</a>@endif</span>
                            </td>
                            <td class="num mono"><strong>{{ $peca->saldo }}</strong> / {{ $peca->minimo }}</td>
                            <td>
                                @if($peca->semEstoque())<span class="selo st-atrasado">{{ __('Out of stock') }}</span>
                                @elseif($peca->emAlerta())<span class="selo st-alerta">{{ __('Below minimum') }}</span>
                                @else<span class="selo st-pronto">{{ __('In stock') }}</span>@endif
                            </td>
                            <td class="num mono">{{ Moeda::formatar($peca->venda_centavos) }}</td>
                            @if($podeCriar)
                                <td class="acoes-linha">
                                    <button type="button" class="btn btn-sec btn-sm" data-overlay-open="modal-entrada" data-pick="entrada-peca" data-value="{{ route('pecas.entrada', $peca) }}">{{ __('Entry') }}</button>
                                    <button type="button" class="btn btn-sec btn-sm" data-overlay-open="modal-ajuste" data-pick="ajuste-peca" data-value="{{ route('pecas.ajuste', $peca) }}">{{ __('Adjust') }}</button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="vazio">{{ $filtro === 'alerta' ? __('No part below minimum.') : __('No parts registered yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="painel-moves" role="tabpanel" aria-labelledby="aba-moves" data-panel="moves" class="aba-painel stack">
        <section class="painel" aria-labelledby="sec-mov">
            <h2 id="sec-mov">{{ __('Latest movements') }}</h2>
            @if($movimentacoes->isNotEmpty())
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Part') }}</th><th>{{ __('Type') }}</th><th class="num">{{ __('Qty') }}</th><th>{{ __('Source') }}</th></tr></thead>
                        <tbody>
                            @foreach($movimentacoes as $mov)
                                <tr>
                                    <td class="mono">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $mov->peca->nome ?? '—' }}</td>
                                    <td>{{ $mov->tipoLabel() }}</td>
                                    <td class="num mono">{{ $mov->quantidade > 0 ? '+'.$mov->quantidade : ($mov->quantidade === 0 ? '—' : $mov->quantidade) }}</td>
                                    <td class="mono muted">{{ $mov->referencia ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('No movements recorded yet.') }}</p>
            @endif
        </section>
        <section class="painel" aria-labelledby="sec-usadas">
            <h2 id="sec-usadas">{{ __('Most used parts (30 days)') }}</h2>
            @php $maxUso = max(1, (int) ($maisUsadas->max('total_usado') ?? 1)); @endphp
            @forelse($maisUsadas as $item)
                <div class="bar-row">
                    <div class="bar-meta"><span>{{ $item->nome }}</span><span class="mono">{{ __(':count units', ['count' => $item->total_usado]) }}</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width:{{ round(($item->total_usado / $maxUso) * 100) }}%"></div></div>
                </div>
            @empty
                <p class="muted">{{ __('No automatic stock deductions in the last 30 days.') }}</p>
            @endforelse
        </section>
    </div>
</div>

@if($podeCriar)
    @if($primeira)
        @foreach([['entrada', __('Record part entry'), __('Confirm entry')], ['ajuste', __('Adjust stock'), __('Confirm adjustment')]] as [$tipo, $titulo, $confirmar])
            @php
                $opcoes = [];
                foreach ($todasPecas as $p) { $opcoes[route('pecas.'.$tipo, $p)] = $p->sku.' — '.$p->nome.' ('.$p->saldo.')'; }
            @endphp
            <x-modal :id="'modal-'.$tipo" :title="$titulo">
                <form method="POST" action="{{ route('pecas.'.$tipo, $primeira) }}" class="modal-form">
                    @csrf
                    <div class="modal-body">
                        <div class="campo">
                            <span class="rotulo">{{ __('Part') }}</span>
                            <x-combobox name="" :id="$tipo.'-peca'" :label="__('Part')" :options="$opcoes" :value="route('pecas.'.$tipo, $primeira)" :search="true" input-attrs="data-action-select" />
                        </div>
                        @if($tipo === 'entrada')
                            <div class="campo">
                                <label for="ent-qtd">{{ __('Quantity received') }}</label>
                                <input id="ent-qtd" name="quantidade" class="input mono" type="number" min="1" value="1" required>
                            </div>
                            <div class="campo">
                                <label for="ent-ref">{{ __('Invoice / Supplier (optional)') }}</label>
                                <input id="ent-ref" name="referencia" class="input" type="text" maxlength="160">
                            </div>
                        @else
                            <div class="campo">
                                <label for="aj-qtd">{{ __('Quantity (negative removes stock)') }}</label>
                                <input id="aj-qtd" name="quantidade" class="input mono" type="number" required>
                            </div>
                            <div class="campo">
                                <label for="aj-motivo">{{ __('Reason') }}</label>
                                <input id="aj-motivo" name="motivo" class="input" type="text" required minlength="3" maxlength="160">
                            </div>
                        @endif
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                        <button type="submit" class="btn">{{ $confirmar }}</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @endif

    <x-modal id="modal-nova-peca" :title="__('New part')">
        <form method="POST" action="{{ route('pecas.store') }}" class="modal-form">
            @csrf
            <input type="hidden" name="_modal" value="modal-nova-peca">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="campo"><label for="np-sku">{{ __('Code (SKU)') }}</label><input id="np-sku" name="sku" class="input mono" required maxlength="40" value="{{ old('sku') }}" placeholder="PEC-009"></div>
                    <div class="campo"><label for="np-cat">{{ __('Category') }}</label><input id="np-cat" name="categoria" class="input" maxlength="60" value="{{ old('categoria') }}"></div>
                </div>
                <div class="campo"><label for="np-nome">{{ __('Part name') }}</label><input id="np-nome" name="nome" class="input" required maxlength="160" value="{{ old('nome') }}"></div>
                <div class="grid-2">
                    <div class="campo"><label for="np-saldo">{{ __('Opening stock') }}</label><input id="np-saldo" name="saldo" class="input mono" type="number" min="0" value="{{ old('saldo', 0) }}" required></div>
                    <div class="campo"><label for="np-minimo">{{ __('Minimum stock') }}</label><input id="np-minimo" name="minimo" class="input mono" type="number" min="0" value="{{ old('minimo', 1) }}" required></div>
                    <div class="campo"><label for="np-custo">{{ __('Cost (R$)') }}</label><input id="np-custo" name="custo" class="input mono" data-mask="money" value="{{ old('custo') }}"></div>
                    <div class="campo"><label for="np-venda">{{ __('Sale price (R$)') }}</label><input id="np-venda" name="venda" class="input mono" data-mask="money" required value="{{ old('venda') }}"></div>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn">{{ __('Save part') }}</button>
            </div>
        </form>
    </x-modal>
@endif
@endsection

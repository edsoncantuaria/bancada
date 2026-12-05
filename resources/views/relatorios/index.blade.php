@extends('layouts.app')
@section('content')
<div>
    <h1>Relatórios</h1>
    <p><a href="{{ route('relatorios.csv') }}">Exportar CSV</a></p>

    <section>
        <h2>OS por etapa</h2>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Etapa</th><th>Quantidade</th></tr></thead>
            <tbody>
                @foreach($porEtapa as $linha)
                    <tr><td>{{ $linha['label'] }}</td><td>{{ $linha['total'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    </section>

    <section>
        <h2>Resumo financeiro</h2>
        <ul>
            <li>Receita do mês: R$ {{ number_format($receitaMes / 100, 2, ',', '.') }}</li>
            <li>Receita do ano: R$ {{ number_format($receitaAno / 100, 2, ',', '.') }}</li>
            <li>Ticket médio (entregues): R$ {{ number_format($ticketMedio / 100, 2, ',', '.') }}</li>
            <li>Taxa de aprovação de orçamento: {{ $taxaAprovacao }}%</li>
        </ul>
    </section>

    <section>
        <h2>Tempo médio na bancada por técnico</h2>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Técnico</th><th>OS entregues</th><th>Média (dias)</th></tr></thead>
            <tbody>
                @forelse($tempoPorTecnico as $linha)
                    <tr><td>{{ $linha['nome'] }}</td><td>{{ $linha['quantidade'] }}</td><td>{{ $linha['media_dias'] }}</td></tr>
                @empty
                    <tr><td colspan="3">Sem dados ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section>
        <h2>Peças e serviços mais usados</h2>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Tipo</th><th>Descrição</th><th>Quantidade</th></tr></thead>
            <tbody>
                @forelse($itensMaisUsados as $item)
                    <tr><td>{{ $item->tipo === 'peca' ? 'Peça' : 'Serviço' }}</td><td>{{ $item->descricao }}</td><td>{{ $item->quantidade_total }}</td></tr>
                @empty
                    <tr><td colspan="3">Sem dados ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection

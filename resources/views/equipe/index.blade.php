@extends('layouts.app')
@section('content')
<div>
    <h1>Equipe</h1>

    <h2>Convidar pessoa</h2>
    <form method="POST" action="{{ route('convites.store') }}">
        @csrf
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" required>
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" required>
        <label for="papel">Papel</label>
        <select id="papel" name="papel">
            <option value="atendente">Atendente</option>
            <option value="tecnico">Técnico</option>
        </select>
        <button type="submit">Enviar convite</button>
    </form>

    <h2>Membros</h2>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Status</th><th>Ação</th></tr></thead>
        <tbody>
            @foreach($membros as $membro)
                <tr>
                    <td>{{ $membro->name }}</td>
                    <td>{{ $membro->email }}</td>
                    <td>{{ $membro->papel }}</td>
                    <td>{{ $membro->ativo ? 'Ativo' : 'Desativado' }}</td>
                    <td>
                        @if(! $membro->ehDono() && $membro->ativo)
                            <form method="POST" action="{{ route('equipe.destroy', $membro) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Desativar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <h2>Convites pendentes</h2>
    <ul>
        @forelse($convites as $convite)
            <li>{{ $convite->nome }} ({{ $convite->email }}) — {{ $convite->papel }} — expira em {{ $convite->expira_em->format('d/m/Y H:i') }}</li>
        @empty
            <li>Nenhum convite pendente.</li>
        @endforelse
    </ul>
</div>
@endsection

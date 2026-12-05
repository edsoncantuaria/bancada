@extends('layouts.app')
@section('content')
<div class="container-page">
    <div class="page-header">
        <div>
            <p class="eyebrow">Gestão</p>
            <h1 class="page-title">Equipe</h1>
        </div>
    </div>

    <div class="stack">
        <section class="ficha ficha-pad" aria-labelledby="sec-convite">
            <h2 id="sec-convite" class="section-title">Convidar pessoa</h2>
            <form method="POST" action="{{ route('convites.store') }}" class="stack">
                @csrf
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
                    <div class="field" style="margin:0;">
                        <label for="nome">Nome</label>
                        <input id="nome" name="nome" type="text" required value="{{ old('nome') }}">
                    </div>
                    <div class="field" style="margin:0;">
                        <label for="email">E-mail</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}">
                    </div>
                    <div class="field" style="margin:0;">
                        <label for="papel">Papel</label>
                        <select id="papel" name="papel">
                            <option value="atendente" @selected(old('papel')==='atendente')>Atendente</option>
                            <option value="tecnico" @selected(old('papel')==='tecnico')>Técnico</option>
                        </select>
                    </div>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Enviar convite</button>
                </div>
            </form>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-membros">
            <h2 id="sec-membros" class="section-title">Membros</h2>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Status</th><th>Ação</th></tr></thead>
                    <tbody>
                        @forelse($membros as $membro)
                            <tr>
                                <td>{{ $membro->name }}</td>
                                <td>{{ $membro->email }}</td>
                                <td>{{ $membro->papel }}</td>
                                <td>{{ $membro->ativo ? 'Ativo' : 'Desativado' }}</td>
                                <td>
                                    @if(! $membro->ehDono() && $membro->ativo)
                                        <form method="POST" action="{{ route('equipe.destroy', $membro) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Desativar membro" data-confirm-message="Desativar {{ $membro->name }}? Essa pessoa perderá o acesso." data-confirm-label="Desativar">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Desativar</button>
                                        </form>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Nenhum membro encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-pendentes">
            <h2 id="sec-pendentes" class="section-title">Convites pendentes</h2>
            @if($convites->isEmpty())
                <p class="muted" style="margin:0;">Nenhum convite pendente.</p>
            @else
                <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px;">
                    @foreach($convites as $convite)
                        <li style="padding:10px 0; border-bottom:1px solid var(--hairline);">
                            <strong>{{ $convite->nome }}</strong> <span class="muted">({{ $convite->email }})</span>
                            — {{ $convite->papel }}
                            — expira em <span class="mono">{{ $convite->expira_em->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection

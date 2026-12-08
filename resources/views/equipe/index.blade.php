@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Gestão de acesso</div>
        <h1>Equipe</h1>
        <p class="page-lead">Dono, atendente e técnicos da oficina com convites por link de uso único.</p>
    </div>
</div>

<div class="stack">
    <section class="ficha" aria-labelledby="sec-convite">
        <div class="sec-title">
            <h2 id="sec-convite">Convidar pessoa</h2>
        </div>
        <form method="POST" action="{{ route('convites.store') }}" class="stack">
            @csrf
            <div class="grid-3">
                <div class="campo" style="margin:0">
                    <label for="nome">Nome</label>
                    <input id="nome" name="nome" type="text" class="input" required value="{{ old('nome') }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" class="input" required value="{{ old('email') }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="papel">Papel</label>
                    <select id="papel" name="papel" class="select">
                        <option value="atendente" @selected(old('papel')==='atendente')>Atendente</option>
                        <option value="tecnico" @selected(old('papel')==='tecnico')>Técnico</option>
                    </select>
                </div>
            </div>
            <div>
                <button type="submit" class="btn">Enviar convite</button>
            </div>
        </form>
    </section>

    <div class="grid-os">
        <section class="ficha" aria-labelledby="sec-membros">
            <div class="sec-title">
                <h2 id="sec-membros">Membros</h2>
            </div>
            <div class="table-wrap" style="border:none">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Nome / E-mail</th>
                            <th>Papel</th>
                            <th>Situação</th>
                            <th class="num">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($membros as $membro)
                            <tr>
                                <td>
                                    <strong>{{ $membro->name }}</strong>
                                    <div class="mono muted" style="font-size:12px">{{ $membro->email }}</div>
                                </td>
                                <td>
                                    <span class="selo {{ $membro->ehDono() ? 'st-pronto' : 'st-aberto' }}">
                                        {{ strtoupper($membro->papel) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="selo {{ $membro->ativo ? 'st-aberto' : 'st-cancelado' }}">
                                        {{ $membro->ativo ? 'Ativo' : 'Desativado' }}
                                    </span>
                                </td>
                                <td class="num">
                                    @if(! $membro->ehDono() && $membro->ativo)
                                        <form method="POST" action="{{ route('equipe.destroy', $membro) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Desativar membro" data-confirm-message="Desativar {{ $membro->name }}? Essa pessoa perderá o acesso." data-confirm-label="Desativar">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Desativar</button>
                                        </form>
                                    @else
                                        <span class="mono muted" style="font-size:12px">{{ $membro->ehDono() ? 'Titular' : '—' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted" style="text-align:center">Nenhum membro encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="stack">
            <section class="ficha" aria-labelledby="sec-pendentes">
                <div class="sec-title">
                    <h2 id="sec-pendentes">Convites pendentes</h2>
                </div>
                @if($convites->isEmpty())
                    <p class="muted" style="font-size:14px">Nenhum convite pendente.</p>
                @else
                    <div class="kv-list">
                        @foreach($convites as $convite)
                            <div class="kv">
                                <span>
                                    <strong>{{ $convite->nome }}</strong>
                                    <span class="mono muted" style="display:block;font-size:12px">{{ $convite->email }}</span>
                                </span>
                                <span style="text-align:right">
                                    <span class="selo st-aguardando_aprovacao">{{ strtoupper($convite->papel) }}</span>
                                    <span class="mono muted" style="display:block;font-size:11.5px;margin-top:4px">Expira {{ $convite->expira_em->format('d/m H:i') }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="ficha" aria-labelledby="sec-matriz">
                <div class="sec-title">
                    <h2 id="sec-matriz">Quem vê o quê</h2>
                </div>
                <div class="kv-list">
                    <div class="kv"><span class="k">Atendente</span><span class="v">Abre OS, fotos, entrega</span></div>
                    <div class="kv"><span class="k">Técnico</span><span class="v">Diagnóstico, orçamento, laudo</span></div>
                    <div class="kv"><span class="k">Dono</span><span class="v">Tudo + relatórios, equipe e loja</span></div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

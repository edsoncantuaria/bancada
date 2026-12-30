@extends('layouts.app', ['title' => __('Team')])

@section('content')
@php $papeis = ['dono' => __('Owner'), 'atendente' => __('Front desk'), 'tecnico' => __('Technician')]; @endphp
<div class="page-head">
    <h1>{{ __('Team') }}</h1>
    <div class="head-actions">
        <button type="button" class="btn" data-overlay-open="modal-convite"><x-icon name="person-add" />{{ __('Invite member') }}</button>
    </div>
</div>

<section class="painel" aria-labelledby="sec-membros">
    <h2 id="sec-membros">{{ __('Members') }}</h2>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Name / E-mail') }}</th><th>{{ __('Role') }}</th><th>{{ __('State') }}</th><th>{{ __('Action') }}</th></tr></thead>
            <tbody>
                @foreach($membros as $membro)
                    <tr>
                        <td><strong>{{ $membro->name }}</strong><span class="mono muted bloco">{{ $membro->email }}</span></td>
                        <td>{{ $papeis[$membro->papel] ?? $membro->papel }}</td>
                        <td><span class="selo {{ $membro->ativo ? 'st-pronto' : 'st-cancelado' }}">{{ $membro->ativo ? __('Active') : __('Deactivated') }}</span></td>
                        <td>
                            @if(! $membro->ehDono() && $membro->ativo)
                                <form method="POST" action="{{ route('equipe.destroy', $membro) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="{{ __('Deactivate member') }}" data-confirm-message="{{ __('Deactivate :name? This person loses access.', ['name' => $membro->name]) }}" data-confirm-label="{{ __('Deactivate') }}" data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('Deactivate') }}</button>
                                </form>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="painel" aria-labelledby="sec-pendentes">
    <h2 id="sec-pendentes">{{ __('Pending invitations') }}</h2>
    @forelse($convites as $convite)
        <div class="convite">
            <div>
                <strong>{{ $convite->nome }}</strong>
                <span class="mono muted bloco">{{ $convite->email }}</span>
            </div>
            <div>
                <span class="muted bloco">{{ $papeis[$convite->papel] ?? $convite->papel }} · {{ __('Expires :date', ['date' => $convite->expira_em->format('d/m H:i')]) }}</span>
                @if($convite->link() && $convite->expira_em->isFuture())
                    <button type="button" class="btn btn-sec btn-sm" data-copiar="{{ $convite->link() }}" data-t-copied="{{ __('Link copied.') }}"><x-icon name="copy" />{{ __('Copy link') }}</button>
                @endif
            </div>
        </div>
    @empty
        <p class="muted">{{ __('No pending invitations.') }}</p>
    @endforelse
</section>

<x-modal id="modal-convite" :title="__('Invite member')">
    <form method="POST" action="{{ route('convites.store') }}" class="modal-form">
        @csrf
        <input type="hidden" name="_modal" value="modal-convite">
        <div class="modal-body">
            <div class="campo">
                <label for="nome">{{ __('Name') }}</label>
                <input id="nome" name="nome" type="text" class="input" required value="{{ old('nome') }}">
            </div>
            <div class="campo">
                <label for="email">{{ __('E-mail') }}</label>
                <input id="email" name="email" type="email" class="input" required value="{{ old('email') }}">
            </div>
            <div class="campo">
                <span class="rotulo">{{ __('Role') }}</span>
                <x-combobox name="papel" id="papel" :label="__('Role')" :options="['atendente' => __('Front desk'), 'tecnico' => __('Technician')]" :value="old('papel', 'atendente')" />
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
            <button type="submit" class="btn">{{ __('Send invitation') }}</button>
        </div>
    </form>
</x-modal>
@endsection

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipeController extends Controller
{
    public function index(Request $request): View
    {
        $loja = $request->user()->loja;
        $this->authorize('gerenciarEquipe', $loja);

        $membros = User::query()->where('loja_id', $loja->id)->orderBy('name')->get();
        $convites = $loja->convites()->whereNull('aceito_em')->latest()->get();

        return view('equipe.index', [
            'loja' => $loja,
            'membros' => $membros,
            'convites' => $convites,
        ]);
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        $loja = $request->user()->loja;
        $this->authorize('gerenciarEquipe', $loja);

        abort_unless((int) $usuario->loja_id === (int) $loja->id, 404);

        if ($usuario->ehDono()) {
            return back()->withErrors(['equipe' => __('The owner cannot be removed.')]);
        }

        $usuario->update(['ativo' => false]);

        return back()->with('status', __('Member deactivated.'));
    }
}

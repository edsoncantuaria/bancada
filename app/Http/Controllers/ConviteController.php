<?php

namespace App\Http\Controllers;

use App\Mail\ConviteEquipeMail;
use App\Models\Convite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ConviteController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $loja = $request->user()->loja;
        $this->authorize('gerenciarEquipe', $loja);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'papel' => ['required', Rule::in([User::PAPEL_ATENDENTE, User::PAPEL_TECNICO])],
        ]);

        $email = strtolower($validated['email']);

        $jaMembro = User::query()->where('loja_id', $loja->id)->where('email', $email)->exists();
        if ($jaMembro) {
            return back()->withErrors(['email' => 'Esta pessoa já faz parte da equipe.'])->withInput();
        }

        $convite = Convite::query()->create([
            'loja_id' => $loja->id,
            'nome' => $validated['nome'],
            'email' => $email,
            'papel' => $validated['papel'],
            'token' => Str::random(48),
            'expira_em' => now()->addDays(3),
            'convidado_por' => $request->user()->id,
        ]);

        $convite->load('loja');
        Mail::to($convite->email)->send(new ConviteEquipeMail($convite));

        return back()->with('status', 'Convite enviado para '.$convite->email.'.');
    }

    public function show(string $token): View|RedirectResponse
    {
        $convite = Convite::query()->where('token', $token)->with('loja')->firstOrFail();

        if ($convite->aceito_em !== null) {
            return redirect()->route('login')->with('status', 'Este convite já foi usado. Entre com sua senha.');
        }

        if ($convite->expira_em->isPast()) {
            return view('auth.convite-expirado', ['convite' => $convite]);
        }

        return view('auth.convite', ['convite' => $convite]);
    }

    public function aceitar(Request $request, string $token): RedirectResponse
    {
        $convite = Convite::query()->where('token', $token)->firstOrFail();

        if ($convite->aceito_em !== null || $convite->expira_em->isPast()) {
            return redirect()->route('login')->withErrors(['email' => 'Este convite não é mais válido.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::query()->where('email', $convite->email)->first();
        if ($user) {
            if ($user->loja_id !== null && (int) $user->loja_id !== (int) $convite->loja_id) {
                return back()->withErrors(['email' => 'Este e-mail já está vinculado a outra loja.']);
            }
            $user->update([
                'loja_id' => $convite->loja_id,
                'name' => $convite->nome,
                'papel' => $convite->papel,
                'ativo' => true,
                'password' => Hash::make($validated['password']),
            ]);
        } else {
            $user = User::query()->create([
                'loja_id' => $convite->loja_id,
                'name' => $convite->nome,
                'email' => $convite->email,
                'papel' => $convite->papel,
                'ativo' => true,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
            ]);
        }

        $convite->update(['aceito_em' => now()]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('painel')->with('status', 'Convite aceito. Bem-vindo à equipe.');
    }
}

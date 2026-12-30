<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AbrePorLink;
use App\Mail\ConviteEquipeMail;
use App\Models\Convite;
use App\Models\User;
use App\Services\AcessoPublico;
use App\Support\LinkAssinado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ConviteController extends Controller
{
    use AbrePorLink;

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
            return back()->withErrors(['email' => __('This person is already on the team.')])->withInput();
        }

        $token = LinkAssinado::gerar(LinkAssinado::CONVITE);
        $convite = Convite::query()->create([
            'loja_id' => $loja->id,
            'nome' => $validated['nome'],
            'email' => $email,
            'papel' => $validated['papel'],
            'token' => LinkAssinado::hash($token),
            'token_cifrado' => $token,
            'expira_em' => now()->addDays(3),
            'convidado_por' => $request->user()->id,
        ]);

        $convite->load('loja');
        Mail::to($convite->email)->locale(app()->getLocale())->send(new ConviteEquipeMail($convite));

        return back()->with('status', __('Invitation sent to :email.', ['email' => $convite->email]));
    }

    public function show(string $token, AcessoPublico $acesso): Response|RedirectResponse
    {
        $convite = $this->localizar($token);
        if ($convite === null) {
            return $this->indisponivel(null, 404);
        }
        if ($convite->aceito_em !== null) {
            return redirect()->route('login')->with('status', __('This invitation was already used. Sign in with your password.'));
        }
        if ($convite->expira_em->isPast()) {
            return $this->indisponivel($convite->loja, 410);
        }
        if (! $acesso->confirmado($token)) {
            return $this->pedirConfirmacao($convite->loja, __('Team invitation'), $convite->expira_em->format('d/m/Y H:i'),
                'email', $this->url('convite.confirmar', $token));
        }

        return response()->view('auth.convite', ['convite' => $convite, 'action' => $this->url('convite.aceitar', $token)]);
    }

    public function confirmar(Request $request, string $token, AcessoPublico $acesso): Response|RedirectResponse
    {
        $convite = $this->localizar($token);
        if ($convite === null) {
            return $this->indisponivel(null, 404);
        }
        if ($convite->aceito_em !== null || $convite->expira_em->isPast()) {
            return $this->indisponivel($convite->loja, 410);
        }

        return $this->conferirIdentidade($request, $acesso, $convite->loja, $token, $convite->email, $this->url('convite.show', $token));
    }

    public function aceitar(Request $request, string $token, AcessoPublico $acesso): Response|RedirectResponse
    {
        $convite = $this->localizar($token);
        if ($convite === null) {
            return $this->indisponivel(null, 404);
        }
        if ($convite->aceito_em !== null || $convite->expira_em->isPast()) {
            return redirect()->route('login')->withErrors(['email' => __('This invitation is no longer valid.')]);
        }
        $volta = $this->url('convite.show', $token);
        if (! $acesso->confirmado($token)) {
            return redirect($volta)->withErrors(['codigo' => __('Confirm your identity again to continue.')]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::query()->where('email', $convite->email)->first();
        if ($user) {
            if ($user->loja_id !== null && (int) $user->loja_id !== (int) $convite->loja_id) {
                return redirect($volta)->withErrors(['email' => __('This e-mail already belongs to another shop.')]);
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

        return redirect()->route('painel')->with('status', __('Invitation accepted. Welcome to the team.'));
    }

    private function localizar(string $token): ?Convite
    {
        if (! LinkAssinado::valido(LinkAssinado::CONVITE, $token)) {
            return null;
        }

        return Convite::query()->where('token', LinkAssinado::hash($token))->with('loja')->first();
    }

    private function url(string $rota, string $token): string
    {
        return route($rota, ['token' => $token, 'lang' => app()->getLocale()]);
    }
}

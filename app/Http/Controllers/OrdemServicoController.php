<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\Moeda;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Peca;
use App\Models\User;
use App\Rules\Telefone;
use App\Services\AcessoPublico;
use App\Services\NumeroOSService;
use App\Services\PagamentoService;
use App\Services\TransicaoOSService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrdemServicoController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrdemServico::class);
        $user = $request->user();

        $status = (string) $request->query('status', '');
        $busca = trim((string) $request->query('q', ''));
        $tecnicoId = $request->query('tecnico');
        $prioridade = (string) $request->query('prioridade', '');

        $ordens = OrdemServico::query()
            ->where('loja_id', $user->loja_id)
            ->with(['cliente', 'aparelho', 'tecnico', 'versoesOrcamento'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($prioridade === 'urgente', fn ($q) => $q->where('prioridade', 'urgente'))
            ->when($prioridade === 'normal', fn ($q) => $q->where('prioridade', 'normal'))
            ->when($prioridade === 'atrasada', fn ($q) => $q->whereNotNull('prazo_estimado')
                ->whereDate('prazo_estimado', '<', now()->toDateString())
                ->whereNotIn('status', [StatusOS::ENTREGUE, StatusOS::CANCELADO, StatusOS::RECUSADO]))
            ->when($tecnicoId, fn ($q) => $q->where('tecnico_id', $tecnicoId))
            ->when($busca !== '', function ($q) use ($busca): void {
                $q->where(function ($qq) use ($busca): void {
                    $qq->where('numero', 'like', '%'.ltrim($busca, 'OS-os0').'%')
                        ->orWhere('defeito_relatado', 'like', "%{$busca}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nome', 'like', "%{$busca}%"))
                        ->orWhereHas('aparelho', function ($a) use ($busca): void {
                            $a->where('modelo', 'like', "%{$busca}%")
                                ->orWhere('marca', 'like', "%{$busca}%")
                                ->orWhere('serie_imei', 'like', "%{$busca}%");
                        });
                });
            })
            ->latest()
            ->get();

        $mostrarEncerradas = $request->boolean('encerradas');
        $colunas = StatusOS::colunasQuadro();
        if ($mostrarEncerradas) {
            $colunas[] = StatusOS::RECUSADO;
            $colunas[] = StatusOS::CANCELADO;
        }

        $tecnicos = User::query()
            ->where('loja_id', $user->loja_id)
            ->where('ativo', true)
            ->orderBy('name')
            ->get();

        return view('os.index', [
            'ordens' => $ordens,
            'ordensPorStatus' => $ordens->groupBy('status'),
            'colunas' => $colunas,
            'mostrarEncerradas' => $mostrarEncerradas,
            'tecnicos' => $tecnicos,
            'visao' => $request->query('view') === 'list' ? 'list' : 'board',
            'filtros' => [
                'status' => $status,
                'q' => $busca,
                'tecnico' => $tecnicoId,
                'prioridade' => $prioridade,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', OrdemServico::class);
        $user = $request->user();

        return view('os.create', [
            'clientes' => Cliente::query()->where('loja_id', $user->loja_id)->orderBy('nome')->get(),
            'tecnicos' => User::query()->where('loja_id', $user->loja_id)->where('ativo', true)->orderBy('name')->get(),
            'checklistOpcoes' => OrdemServico::CHECKLIST_ENTRADA_OPCOES,
        ]);
    }

    public function store(Request $request, NumeroOSService $numeroOS): RedirectResponse
    {
        $this->authorize('create', OrdemServico::class);
        $user = $request->user();

        $this->normalizarDataBr($request, ['prazo_estimado']);

        $validated = $request->validate([
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')->where('loja_id', $user->loja_id)],
            'cliente_nome' => ['required_without:cliente_id', 'nullable', 'string', 'max:120'],
            'cliente_whatsapp' => ['nullable', 'string', 'max:20', new Telefone],
            'cliente_email' => ['nullable', 'email', 'max:255'],
            'tipo' => ['required', 'string', 'max:60'],
            'marca' => ['nullable', 'string', 'max:80'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'serie_imei' => ['nullable', 'string', 'max:120'],
            'cor' => ['nullable', 'string', 'max:40'],
            'acessorios' => ['nullable', 'string', 'max:500'],
            'defeito_relatado' => ['required', 'string', 'max:3000'],
            'checklist_estado' => ['nullable', 'array'],
            'checklist_estado.*' => ['boolean'],
            'informou_senha' => ['nullable', 'boolean'],
            'prioridade' => ['required', Rule::in(['normal', 'urgente'])],
            'tecnico_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('loja_id', $user->loja_id)],
            'prazo_estimado' => ['nullable', 'date'],
            'observacoes_internas' => ['nullable', 'string', 'max:3000'],
            'mensagem_ao_cliente' => ['nullable', 'string', 'max:1000'],
            'garantia_dias' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'fotos' => ['nullable', 'array', 'max:'.(int) config('bancada.foto_max_por_os')],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('bancada.foto_max_kb')],
        ]);

        $clienteId = $validated['cliente_id'] ?? null;
        if ($clienteId) {
            $cliente = Cliente::query()->where('loja_id', $user->loja_id)->findOrFail($clienteId);
        } else {
            $cliente = Cliente::query()->create([
                'loja_id' => $user->loja_id,
                'nome' => $validated['cliente_nome'],
                'whatsapp' => preg_replace('/\D/', '', (string) ($validated['cliente_whatsapp'] ?? '')) ?: null,
                'email' => $validated['cliente_email'] ?? null,
            ]);
        }

        $tecnicoId = $validated['tecnico_id'] ?? null;
        if ($tecnicoId) {
            User::query()->where('loja_id', $user->loja_id)->where('ativo', true)->findOrFail($tecnicoId);
        }

        $os = $numeroOS->reservar((int) $user->loja_id, function (int $numero) use ($user, $cliente, $validated, $tecnicoId): OrdemServico {
            return DB::transaction(function () use ($user, $cliente, $validated, $tecnicoId, $numero): OrdemServico {
                $os = OrdemServico::query()->create([
                    'loja_id' => $user->loja_id,
                    'cliente_id' => $cliente->id,
                    'tecnico_id' => $tecnicoId,
                    'numero' => $numero,
                    'status' => StatusOS::RECEBIDO,
                    'prioridade' => $validated['prioridade'],
                    'defeito_relatado' => $validated['defeito_relatado'],
                    'checklist_estado' => $this->normalizarChecklist($validated['checklist_estado'] ?? []),
                    'informou_senha' => (bool) ($validated['informou_senha'] ?? false),
                    'prazo_estimado' => $validated['prazo_estimado'] ?? null,
                    'observacoes_internas' => $validated['observacoes_internas'] ?? null,
                    'mensagem_ao_cliente' => $validated['mensagem_ao_cliente'] ?? null,
                    'garantia_dias' => $validated['garantia_dias'] ?? null,
                ]);

                $os->aparelho()->create([
                    'tipo' => $validated['tipo'],
                    'marca' => $validated['marca'] ?? null,
                    'modelo' => $validated['modelo'] ?? null,
                    'serie_imei' => $validated['serie_imei'] ?? null,
                    'cor' => $validated['cor'] ?? null,
                    'acessorios' => $validated['acessorios'] ?? null,
                ]);

                $os->eventos()->create([
                    'usuario_id' => $user->id,
                    'de_status' => null,
                    'para_status' => StatusOS::RECEBIDO,
                    'nota' => __('Order opened.'),
                ]);

                return $os;
            });
        });

        foreach ($request->file('fotos', []) as $foto) {
            $this->armazenarFoto($os, $foto);
        }

        return redirect()->route('os.show', $os)->with('status', __('Order :number created.', ['number' => $os->numeroFormatado()]));
    }

    public function show(Request $request, OrdemServico $ordemServico, AcessoPublico $acesso): View
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'tecnico', 'fotos', 'eventos.usuario', 'versoesOrcamento.itens.peca', 'pagamentos.parcela', 'pagamentos.criador', 'pagamentos.canceladoPor', 'parcelas.alocacoes.pagamento']);

        $user = $request->user();
        $tecnicos = User::query()->where('loja_id', $user->loja_id)->where('ativo', true)->orderBy('name')->get();
        $pecas = Peca::query()->where('loja_id', $user->loja_id)->orderBy('nome')->get();

        // A entrega tem formulário próprio (recebe o restante e exige saldo zero).
        $ocultas = [StatusOS::ENTREGUE];
        if ($ordemServico->status === StatusOS::AGUARDANDO_APROVACAO && Gate::denies('decidirOrcamento', $ordemServico)) {
            array_push($ocultas, StatusOS::APROVADO, StatusOS::RECUSADO);
        }

        return view('os.show', [
            'os' => $ordemServico,
            'tecnicos' => $tecnicos,
            'pecas' => $pecas,
            'transicoes' => array_values(array_diff(StatusOS::transicoes()[$ordemServico->status] ?? [], $ocultas)),
            'checklistOpcoes' => OrdemServico::CHECKLIST_ENTRADA_OPCOES,
            'desafio' => $acesso->desafio($ordemServico),
            'checklistSaidaOpcoes' => OrdemServico::CHECKLIST_SAIDA_OPCOES,
            'formasPagamento' => Pagamento::FORMAS,
        ]);
    }

    public function atualizar(Request $request, OrdemServico $ordemServico): RedirectResponse
    {
        $this->authorize('update', $ordemServico);

        if (! $ordemServico->podeEditarDados()) {
            throw ValidationException::withMessages(['os' => __('An order can only be edited while received, in diagnosis or awaiting approval.')]);
        }

        $user = $request->user();
        $this->normalizarDataBr($request, ['prazo_estimado']);
        $validated = $request->validate([
            'defeito_relatado' => ['required', 'string', 'max:3000'],
            'prazo_estimado' => ['nullable', 'date'],
            'prioridade' => ['required', Rule::in(['normal', 'urgente'])],
            'tecnico_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('loja_id', $user->loja_id)->where('ativo', true)],
            'tipo' => ['required', 'string', 'max:60'],
            'marca' => ['nullable', 'string', 'max:80'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'serie_imei' => ['nullable', 'string', 'max:120'],
            'acessorios' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($ordemServico, $validated, $user): void {
            $ordemServico->update([
                'defeito_relatado' => $validated['defeito_relatado'],
                'prazo_estimado' => $validated['prazo_estimado'] ?? null,
                'prioridade' => $validated['prioridade'],
                'tecnico_id' => $validated['tecnico_id'] ?? null,
            ]);
            $ordemServico->aparelho()->update([
                'tipo' => $validated['tipo'],
                'marca' => $validated['marca'] ?? null,
                'modelo' => $validated['modelo'] ?? null,
                'serie_imei' => $validated['serie_imei'] ?? null,
                'acessorios' => $validated['acessorios'] ?? null,
            ]);
            $ordemServico->eventos()->create([
                'usuario_id' => $user->id,
                'de_status' => $ordemServico->status,
                'para_status' => $ordemServico->status,
                'nota' => __('Order details edited (issue, device, due date or technician).'),
            ]);
        });

        return redirect()->route('os.show', $ordemServico)->with('status', __('Order details updated.'));
    }

    public function salvarDiagnostico(Request $request, OrdemServico $ordemServico): RedirectResponse
    {
        $this->authorize('diagnosticar', $ordemServico);

        if (! $ordemServico->podeEditarDados()) {
            throw ValidationException::withMessages(['diagnostico_tecnico' => __('The diagnosis can only be recorded before the quote is sent.')]);
        }

        $validated = $request->validate([
            'diagnostico_tecnico' => ['required', 'string', 'min:5', 'max:3000'],
        ], [
            'diagnostico_tecnico.required' => __('Describe what was found.'),
        ]);

        $diagnostico = trim($validated['diagnostico_tecnico']);
        $primeira = blank($ordemServico->diagnostico_tecnico);
        $ordemServico->update(['diagnostico_tecnico' => $diagnostico]);
        $ordemServico->eventos()->create([
            'usuario_id' => $request->user()->id,
            'de_status' => $ordemServico->status,
            'para_status' => $ordemServico->status,
            'nota' => ($primeira ? __('Diagnosis recorded:') : __('Diagnosis updated:')).' '.mb_strimwidth($diagnostico, 0, 220, '…'),
        ]);

        return redirect()->route('os.show', $ordemServico)->with('tab', 'quote')->with('status', __('Diagnosis saved.'));
    }

    public function salvarLaudo(Request $request, OrdemServico $ordemServico): RedirectResponse
    {
        $this->authorize('transicionar', $ordemServico);

        $validated = $request->validate([
            'checklist_saida' => ['nullable', 'array'],
            'checklist_saida.*' => ['boolean'],
            'laudo_tecnico' => ['nullable', 'string', 'max:3000'],
            'observacoes_internas' => ['nullable', 'string', 'max:3000'],
            'mensagem_ao_cliente' => ['nullable', 'string', 'max:1000'],
        ]);

        $dados = [
            'observacoes_internas' => $validated['observacoes_internas'] ?? $ordemServico->observacoes_internas,
            'mensagem_ao_cliente' => $validated['mensagem_ao_cliente'] ?? $ordemServico->mensagem_ao_cliente,
        ];

        // Depois de Pronto o checklist e o laudo são o registro do que foi conferido.
        if ($ordemServico->laudoTravado()) {
            if (isset($validated['checklist_saida']) || (isset($validated['laudo_tecnico']) && $validated['laudo_tecnico'] !== $ordemServico->laudo_tecnico)) {
                throw ValidationException::withMessages(['checklist_saida' => __('The exit checklist and report cannot change once the order is ready.')]);
            }
        } else {
            $checklistSaida = [];
            foreach (array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES) as $chave) {
                $checklistSaida[$chave] = (bool) ($validated['checklist_saida'][$chave] ?? false);
            }
            $dados['checklist_saida'] = $checklistSaida;
            $dados['laudo_tecnico'] = $validated['laudo_tecnico'] ?? $ordemServico->laudo_tecnico;
        }

        $ordemServico->update($dados);

        return redirect()->route('os.show', $ordemServico)->with('tab', 'quote')->with('status', __('Report and exit checklist saved.'));
    }

    public function transicionar(Request $request, OrdemServico $ordemServico, TransicaoOSService $transicao): RedirectResponse
    {
        $this->authorize('transicionar', $ordemServico);

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'nota' => ['nullable', 'string', 'max:1000'],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);

        $para = $validated['status'];

        // A entrega tem rota própria (permissão, recebimento do saldo e garantia).
        if ($para === StatusOS::ENTREGUE) {
            throw ValidationException::withMessages(['status' => __('Use "Record handover" to deliver the order.')]);
        }
        $nota = $para === StatusOS::CANCELADO
            ? ($validated['motivo'] ?? $validated['nota'] ?? null)
            : ($validated['nota'] ?? null);

        $transicao->transicionar($ordemServico, $para, $request->user(), $nota);

        $redirect = $request->input('origem') === 'quadro'
            ? redirect()->route('os.index')->with('movida', $ordemServico->id)
            : redirect()->route('os.show', $ordemServico);
        $redirect->with('status', __('Status updated.'));
        $avisos = $transicao->ultimosAvisosEstoque();

        return $avisos === [] ? $redirect : $redirect->with('aviso', implode(' ', $avisos));
    }

    public function entregar(Request $request, OrdemServico $ordemServico, TransicaoOSService $transicao, PagamentoService $pagamentos): RedirectResponse
    {
        $this->authorize('entregar', $ordemServico);

        $validated = $request->validate([
            'forma_pagamento' => ['nullable', Rule::in(array_keys(Pagamento::FORMAS))],
            'valor_recebido' => ['nullable', 'string', 'max:20'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($ordemServico, $transicao, $pagamentos, $request, $validated): void {
            $os = OrdemServico::query()->lockForUpdate()->findOrFail($ordemServico->id);
            $saldo = $os->saldoRestanteCentavos();

            if ($saldo > 0) {
                if (empty($validated['forma_pagamento'])) {
                    throw ValidationException::withMessages(['forma_pagamento' => __('Choose how the balance was paid.')]);
                }
                $informado = blank($validated['valor_recebido'] ?? null) ? $saldo : Moeda::paraCentavos((string) $validated['valor_recebido']);
                if ($informado !== $saldo) {
                    throw ValidationException::withMessages([
                        'valor_recebido' => __('Handover requires a paid order: :amount left. To take only part of it, use "Record payment" under Payments.', ['amount' => Moeda::formatar($saldo)]),
                    ]);
                }
                $pagamentos->registrarPagamento(
                    $os,
                    $saldo,
                    $validated['forma_pagamento'],
                    now(),
                    $request->user(),
                    $validated['observacao'] ?? null,
                );
                $os->refresh();
            }

            $transicao->transicionar($os, StatusOS::ENTREGUE, $request->user(), __('Device handed over to the customer.'), [
                'forma_pagamento' => $os->pagamentos()->whereNull('cancelado_em')->latest('id')->value('forma'),
                'valor_recebido_centavos' => $os->totalPagoCentavos(),
                'garantia_dias' => $os->garantia_dias ?? $os->loja->garantia_padrao_dias,
            ]);
        });

        return redirect()->route('os.show', $ordemServico)->with('status', __('Handover recorded.'));
    }

    public function reabrirGarantia(Request $request, OrdemServico $ordemServico, NumeroOSService $numeroOS): RedirectResponse
    {
        $this->authorize('view', $ordemServico);
        $this->authorize('create', OrdemServico::class);

        if ($ordemServico->status !== StatusOS::ENTREGUE) {
            throw ValidationException::withMessages(['os' => __('Only a delivered order can be reopened under warranty.')]);
        }

        $user = $request->user();

        $nova = $numeroOS->reservar((int) $user->loja_id, function (int $numero) use ($user, $ordemServico): OrdemServico {
            return DB::transaction(function () use ($user, $ordemServico, $numero): OrdemServico {
                $nova = $ordemServico->replicate([
                    'numero', 'token_acompanhamento', 'token_acompanhamento_cifrado', 'token_acompanhamento_expira_em', 'pin_confirmacao', 'checklist_saida', 'laudo_tecnico', 'status', 'entregue_em', 'motivo_cancelamento', 'forma_pagamento', 'valor_recebido_centavos', 'plano_pagamento', 'plano_parcelas', 'diagnostico_tecnico', 'created_at', 'updated_at',
                ]);
                $nova->loja_id = $user->loja_id;
                $nova->cliente_id = $ordemServico->cliente_id;
                $nova->numero = $numero;
                $nova->status = StatusOS::RECEBIDO;
                $nova->os_original_id = $ordemServico->id;
                $nova->defeito_relatado = __('Warranty reopening of :number.', ['number' => $ordemServico->numeroFormatado()]).' '.$ordemServico->defeito_relatado;
                $nova->entregue_em = null;
                $nova->forma_pagamento = null;
                $nova->valor_recebido_centavos = null;
                $nova->motivo_cancelamento = null;
                $nova->save();

                $aparelho = $ordemServico->aparelho;
                if ($aparelho) {
                    $nova->aparelho()->create($aparelho->only(['tipo', 'marca', 'modelo', 'serie_imei', 'cor', 'acessorios']));
                }

                $nova->eventos()->create([
                    'usuario_id' => $user->id,
                    'de_status' => null,
                    'para_status' => StatusOS::RECEBIDO,
                    'nota' => __('Warranty reopening of :number.', ['number' => $ordemServico->numeroFormatado()]),
                ]);

                return $nova;
            });
        });

        return redirect()->route('os.show', $nova)->with('status', __('Warranty order opened as :number.', ['number' => $nova->numeroFormatado()]));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    private function normalizarChecklist(array $input): array
    {
        $normalizado = [];
        foreach (array_keys(OrdemServico::CHECKLIST_ENTRADA_OPCOES) as $chave) {
            $normalizado[$chave] = (bool) ($input[$chave] ?? false);
        }

        return $normalizado;
    }

    public function renovarLink(Request $request, OrdemServico $ordemServico): RedirectResponse
    {
        $this->authorize('renovarLink', $ordemServico);

        $ordemServico->emitirLinkAcompanhamento();
        $ordemServico->save();

        return redirect()->route('os.show', $ordemServico)->with('status', __('New tracking link issued. The previous one no longer opens.'));
    }

    private function armazenarFoto(OrdemServico $os, UploadedFile $foto): void
    {
        $mime = $foto->getMimeType();
        $permitidos = ['image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($mime, $permitidos, true)) {
            throw ValidationException::withMessages(['fotos' => __('Invalid photo format.')]);
        }

        // Validação por assinatura.
        $conteudo = (string) file_get_contents($foto->getRealPath());
        $assinatura = substr($conteudo, 0, 12);
        $valida = str_starts_with($assinatura, "\xFF\xD8\xFF") // jpeg
            || str_starts_with($assinatura, "\x89PNG\r\n\x1a\n") // png
            || (str_starts_with($assinatura, 'RIFF') && substr($conteudo, 8, 4) === 'WEBP');
        if (! $valida) {
            throw ValidationException::withMessages(['fotos' => __('The uploaded file is not a valid image.')]);
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $nome = (string) Str::uuid().'.'.$ext;
        $caminho = $foto->storeAs("os/{$os->loja_id}/{$os->id}", $nome, 'local');

        $os->fotos()->create([
            'caminho' => $caminho,
            'nome_original' => $foto->getClientOriginalName(),
            'mime_type' => $mime,
            'tamanho_bytes' => $foto->getSize() ?: strlen($conteudo),
        ]);
    }

    /** Aceita dd/mm/aaaa (campo próprio) e Y-m-d (API/testes). */
    private function normalizarDataBr(Request $request, array $campos): void
    {
        foreach ($campos as $campo) {
            $valor = $request->input($campo);
            if (is_string($valor) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim($valor), $m)) {
                $request->merge([$campo => "{$m[3]}-{$m[2]}-{$m[1]}"]);
            }
        }
    }
}

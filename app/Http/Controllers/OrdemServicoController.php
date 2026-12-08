<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\Peca;
use App\Models\User;
use App\Services\NumeroOSService;
use App\Services\TransicaoOSService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
            'checklistOpcoes' => $this->checklistOpcoes(),
        ]);
    }

    public function store(Request $request, NumeroOSService $numeroOS): RedirectResponse
    {
        $this->authorize('create', OrdemServico::class);
        $user = $request->user();

        $validated = $request->validate([
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')->where('loja_id', $user->loja_id)],
            'cliente_nome' => ['required_without:cliente_id', 'nullable', 'string', 'max:120'],
            'cliente_whatsapp' => ['nullable', 'string', 'max:20'],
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
                    'nota' => 'OS aberta.',
                ]);

                return $os;
            });
        });

        foreach ($request->file('fotos', []) as $foto) {
            $this->armazenarFoto($os, $foto);
        }

        return redirect()->route('os.show', $os)->with('status', "OS {$os->numeroFormatado()} criada.");
    }

    public function show(Request $request, OrdemServico $ordemServico): View
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'tecnico', 'fotos', 'eventos.usuario', 'versoesOrcamento.itens.peca', 'pagamentos']);

        $user = $request->user();
        $tecnicos = User::query()->where('loja_id', $user->loja_id)->where('ativo', true)->orderBy('name')->get();
        $pecas = Peca::query()->where('loja_id', $user->loja_id)->orderBy('nome')->get();

        return view('os.show', [
            'os' => $ordemServico,
            'tecnicos' => $tecnicos,
            'pecas' => $pecas,
            'transicoes' => StatusOS::transicoes()[$ordemServico->status] ?? [],
            'checklistOpcoes' => $this->checklistOpcoes(),
            'checklistSaidaOpcoes' => OrdemServico::CHECKLIST_SAIDA_OPCOES,
        ]);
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

        $checklistSaida = [];
        foreach (array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES) as $chave) {
            $checklistSaida[$chave] = (bool) ($validated['checklist_saida'][$chave] ?? false);
        }

        $ordemServico->update([
            'checklist_saida' => $checklistSaida,
            'laudo_tecnico' => $validated['laudo_tecnico'] ?? $ordemServico->laudo_tecnico,
            'observacoes_internas' => $validated['observacoes_internas'] ?? $ordemServico->observacoes_internas,
            'mensagem_ao_cliente' => $validated['mensagem_ao_cliente'] ?? $ordemServico->mensagem_ao_cliente,
        ]);

        return redirect()->route('os.show', $ordemServico)->with('status', 'Laudo e checklist de saída salvos.');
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
        $nota = $para === StatusOS::CANCELADO
            ? ($validated['motivo'] ?? $validated['nota'] ?? null)
            : ($validated['nota'] ?? null);

        $transicao->transicionar($ordemServico, $para, $request->user(), $nota);

        return redirect()->route('os.show', $ordemServico)->with('status', 'Status atualizado.');
    }

    public function entregar(Request $request, OrdemServico $ordemServico, TransicaoOSService $transicao): RedirectResponse
    {
        $this->authorize('entregar', $ordemServico);

        $validated = $request->validate([
            'forma_pagamento' => ['required', 'string', 'max:30'],
            'valor_recebido' => ['required', 'string', 'max:20'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);

        $centavos = $this->parseMoedaCentavos($validated['valor_recebido']);
        if ($centavos === null || $centavos < 0) {
            throw ValidationException::withMessages(['valor_recebido' => 'Informe um valor válido.']);
        }

        DB::transaction(function () use ($ordemServico, $transicao, $request, $validated, $centavos): void {
            $ordemServico->pagamentos()->create([
                'forma' => $validated['forma_pagamento'],
                'valor_centavos' => $centavos,
                'recebido_em' => now()->toDateString(),
                'observacao' => $validated['observacao'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $transicao->transicionar($ordemServico, StatusOS::ENTREGUE, $request->user(), 'Aparelho entregue ao cliente.', [
                'forma_pagamento' => $validated['forma_pagamento'],
                'valor_recebido_centavos' => $centavos,
                'garantia_dias' => $ordemServico->garantia_dias ?? $ordemServico->loja->garantia_padrao_dias,
            ]);
        });

        return redirect()->route('os.show', $ordemServico)->with('status', 'Entrega registrada.');
    }

    public function reabrirGarantia(Request $request, OrdemServico $ordemServico, NumeroOSService $numeroOS): RedirectResponse
    {
        $this->authorize('create', OrdemServico::class);

        if ($ordemServico->status !== StatusOS::ENTREGUE) {
            throw ValidationException::withMessages(['os' => 'Só é possível reabrir por garantia uma OS entregue.']);
        }

        $user = $request->user();

        $nova = $numeroOS->reservar((int) $user->loja_id, function (int $numero) use ($user, $ordemServico): OrdemServico {
            return DB::transaction(function () use ($user, $ordemServico, $numero): OrdemServico {
                $nova = $ordemServico->replicate([
                    'numero', 'token_acompanhamento', 'checklist_saida', 'laudo_tecnico', 'status', 'entregue_em', 'motivo_cancelamento', 'forma_pagamento', 'valor_recebido_centavos', 'created_at', 'updated_at',
                ]);
                $nova->loja_id = $user->loja_id;
                $nova->cliente_id = $ordemServico->cliente_id;
                $nova->numero = $numero;
                $nova->status = StatusOS::RECEBIDO;
                $nova->os_original_id = $ordemServico->id;
                $nova->defeito_relatado = 'Reabertura por garantia da '.$ordemServico->numeroFormatado().'. '.$ordemServico->defeito_relatado;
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
                    'nota' => 'Reabertura por garantia da '.$ordemServico->numeroFormatado().'.',
                ]);

                return $nova;
            });
        });

        return redirect()->route('os.show', $nova)->with('status', "Garantia aberta como {$nova->numeroFormatado()}.");
    }

    /**
     * @return array<string, string>
     */
    private function checklistOpcoes(): array
    {
        return [
            'tela_trincada' => 'Tela trincada',
            'riscos' => 'Riscos na carcaça',
            'oxidacao' => 'Sinais de oxidação/líquido',
            'nao_liga' => 'Não liga',
            'lacre_violado' => 'Lacre violado',
            'sem_bateria' => 'Sem bateria',
            'sem_carregador' => 'Sem carregador',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    private function normalizarChecklist(array $input): array
    {
        $normalizado = [];
        foreach (array_keys($this->checklistOpcoes()) as $chave) {
            $normalizado[$chave] = (bool) ($input[$chave] ?? false);
        }

        return $normalizado;
    }

    private function armazenarFoto(OrdemServico $os, UploadedFile $foto): void
    {
        $mime = $foto->getMimeType();
        $permitidos = ['image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($mime, $permitidos, true)) {
            throw ValidationException::withMessages(['fotos' => 'Formato de foto inválido.']);
        }

        // Validação por assinatura.
        $conteudo = (string) file_get_contents($foto->getRealPath());
        $assinatura = substr($conteudo, 0, 12);
        $valida = str_starts_with($assinatura, "\xFF\xD8\xFF") // jpeg
            || str_starts_with($assinatura, "\x89PNG\r\n\x1a\n") // png
            || (str_starts_with($assinatura, 'RIFF') && substr($conteudo, 8, 4) === 'WEBP');
        if (! $valida) {
            throw ValidationException::withMessages(['fotos' => 'O arquivo enviado não é uma imagem válida.']);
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

    private function parseMoedaCentavos(string $valor): ?int
    {
        $limpo = trim(str_replace(['R$', ' '], '', $valor));
        if ($limpo === '') {
            return null;
        }
        // aceita 1.234,56 ou 1234.56 ou 1234,56
        if (preg_match('/^\d{1,3}(\.\d{3})*,\d{2}$/', $limpo) === 1) {
            $limpo = str_replace(['.', ','], ['', '.'], $limpo);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $limpo) === 1) {
            $limpo = str_replace(',', '.', $limpo);
        } elseif (preg_match('/^\d+(\.\d{1,2})?$/', $limpo) !== 1) {
            return null;
        }

        return (int) round(((float) $limpo) * 100);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Domain\OS\StatusOS;
use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\FotoOS;
use App\Models\OrdemServico;
use App\Services\NumeroOSService;
use App\Services\TransicaoOSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * API do app móvel: mesmas regras, policies e travas da web.
 * A entrega continua fora daqui (exige recebimento do saldo, como na ficha).
 */
class OrdemServicoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OrdemServico::class);
        $user = $request->user();
        abort_if($user->loja_id === null, 403, __('This user has no shop.'));

        $status = (string) $request->query('status', '');
        $busca = trim((string) $request->query('q', ''));

        $ordens = OrdemServico::query()
            ->where('loja_id', $user->loja_id)
            ->with(['cliente', 'aparelho', 'tecnico'])
            ->withCount('fotos')
            ->when($status !== '' && in_array($status, StatusOS::todos(), true), fn ($q) => $q->where('status', $status))
            ->when($busca !== '', function ($q) use ($busca): void {
                $q->where(function ($qq) use ($busca): void {
                    $qq->where('defeito_relatado', 'like', "%{$busca}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nome', 'like', "%{$busca}%"))
                        ->orWhereHas('aparelho', fn ($a) => $a->where('modelo', 'like', "%{$busca}%")->orWhere('marca', 'like', "%{$busca}%"));
                });
            })
            ->latest()
            ->limit(100)
            ->get();

        return response()->json([
            'data' => $ordens->map(fn (OrdemServico $os) => self::resumo($os))->all(),
            'etapas' => self::etapas(),
        ]);
    }

    public function show(Request $request, OrdemServico $ordemServico): JsonResponse
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'tecnico', 'fotos', 'eventos.usuario']);

        return response()->json(['data' => self::detalhe($ordemServico, $request), 'etapas' => self::etapas()]);
    }

    public function store(Request $request, NumeroOSService $numeroOS): JsonResponse
    {
        $this->authorize('create', OrdemServico::class);
        $user = $request->user();
        abort_if($user->loja_id === null, 403, __('This user has no shop.'));

        $validated = $request->validate([
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')->where('loja_id', $user->loja_id)],
            'cliente_nome' => ['required_without:cliente_id', 'nullable', 'string', 'max:120'],
            'cliente_whatsapp' => ['nullable', 'string', 'max:20'],
            'tipo' => ['required', 'string', 'max:60'],
            'marca' => ['nullable', 'string', 'max:80'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'defeito_relatado' => ['required', 'string', 'max:3000'],
            'prioridade' => ['nullable', Rule::in(['normal', 'urgente'])],
            'observacoes_internas' => ['nullable', 'string', 'max:3000'],
        ]);

        $cliente = isset($validated['cliente_id'])
            ? Cliente::query()->where('loja_id', $user->loja_id)->findOrFail($validated['cliente_id'])
            : Cliente::query()->create([
                'loja_id' => $user->loja_id,
                'nome' => $validated['cliente_nome'],
                'whatsapp' => preg_replace('/\D/', '', (string) ($validated['cliente_whatsapp'] ?? '')) ?: null,
            ]);

        $os = $numeroOS->reservar((int) $user->loja_id, function (int $numero) use ($user, $cliente, $validated): OrdemServico {
            return DB::transaction(function () use ($user, $cliente, $validated, $numero): OrdemServico {
                $os = OrdemServico::query()->create([
                    'loja_id' => $user->loja_id,
                    'cliente_id' => $cliente->id,
                    'numero' => $numero,
                    'status' => StatusOS::RECEBIDO,
                    'prioridade' => $validated['prioridade'] ?? 'normal',
                    'defeito_relatado' => $validated['defeito_relatado'],
                    'observacoes_internas' => $validated['observacoes_internas'] ?? null,
                ]);
                $os->aparelho()->create([
                    'tipo' => $validated['tipo'],
                    'marca' => $validated['marca'] ?? null,
                    'modelo' => $validated['modelo'] ?? null,
                ]);
                $os->eventos()->create([
                    'usuario_id' => $user->id,
                    'de_status' => null,
                    'para_status' => StatusOS::RECEBIDO,
                    'nota' => __('Order opened from the app.'),
                ]);

                return $os;
            });
        });

        $os->load(['cliente', 'aparelho', 'tecnico', 'fotos', 'eventos.usuario']);

        return response()->json(['data' => self::detalhe($os, $request), 'etapas' => self::etapas()], 201);
    }

    public function transicionar(Request $request, OrdemServico $ordemServico, TransicaoOSService $transicao): JsonResponse
    {
        $this->authorize('transicionar', $ordemServico);
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(StatusOS::todos())],
            'nota' => ['nullable', 'string', 'max:1000'],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);
        $para = $validated['status'];
        if ($para === StatusOS::ENTREGUE) {
            throw ValidationException::withMessages(['status' => __('Handover is recorded on the web, together with the balance.')]);
        }
        $nota = $para === StatusOS::CANCELADO ? ($validated['motivo'] ?? $validated['nota'] ?? null) : ($validated['nota'] ?? null);
        $transicao->transicionar($ordemServico, $para, $request->user(), $nota);
        $ordemServico->load(['cliente', 'aparelho', 'tecnico', 'fotos', 'eventos.usuario']);

        return response()->json([
            'data' => self::detalhe($ordemServico, $request),
            'etapas' => self::etapas(),
            'avisos' => $transicao->ultimosAvisosEstoque(),
        ]);
    }

    public function fotoStore(Request $request, OrdemServico $ordemServico): JsonResponse
    {
        $this->authorize('update', $ordemServico);
        $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('bancada.foto_max_kb')],
        ]);
        $max = (int) config('bancada.foto_max_por_os');
        if ($ordemServico->fotos()->count() >= $max) {
            throw ValidationException::withMessages(['foto' => __('This order already has the maximum of :max photos.', ['max' => $max])]);
        }
        $foto = $request->file('foto');
        $conteudo = (string) file_get_contents($foto->getRealPath());
        $assinatura = substr($conteudo, 0, 12);
        $valida = str_starts_with($assinatura, "\xFF\xD8\xFF")
            || str_starts_with($assinatura, "\x89PNG\r\n\x1a\n")
            || (str_starts_with($assinatura, 'RIFF') && substr($conteudo, 8, 4) === 'WEBP');
        if (! $valida) {
            throw ValidationException::withMessages(['foto' => __('The uploaded file is not a valid image.')]);
        }
        $mime = $foto->getMimeType();
        $ext = match ($mime) {
            'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg'
        };
        $caminho = $foto->storeAs("os/{$ordemServico->loja_id}/{$ordemServico->id}", Str::uuid().'.'.$ext, 'local');
        $registro = $ordemServico->fotos()->create([
            'caminho' => $caminho,
            'nome_original' => $foto->getClientOriginalName(),
            'mime_type' => $mime,
            'tamanho_bytes' => $foto->getSize() ?: strlen($conteudo),
        ]);

        return response()->json(['data' => self::foto($registro, $request)], 201);
    }

    public function fotoShow(Request $request, FotoOS $foto): BinaryFileResponse
    {
        $foto->loadMissing('ordemServico');
        $this->authorize('view', $foto->ordemServico);
        abort_unless(Storage::disk('local')->exists($foto->caminho), 404);

        return response()->file(Storage::disk('local')->path($foto->caminho), ['Content-Type' => $foto->mime_type]);
    }

    /** @return list<array<string, mixed>> */
    public static function etapas(): array
    {
        return collect(StatusOS::todos())->map(fn (string $s) => [
            'status' => $s,
            'numero' => StatusOS::numero($s),
            'label' => __(StatusOS::label($s)),
            'label_curta' => __(StatusOS::labelCurta($s)),
            'descricao' => __(StatusOS::descricaoPublica($s)),
            'transicoes' => array_values(array_diff(StatusOS::transicoes()[$s] ?? [], [StatusOS::ENTREGUE])),
        ])->all();
    }

    /** @return array<string, mixed> */
    public static function resumo(OrdemServico $os): array
    {
        return [
            'id' => $os->id,
            'numero' => $os->numeroFormatado(),
            'status' => $os->status,
            'status_label' => __($os->statusLabel()),
            'prioridade' => $os->prioridade,
            'defeito_relatado' => $os->defeito_relatado,
            'cliente' => $os->cliente === null ? null : [
                'id' => $os->cliente->id, 'nome' => $os->cliente->nome, 'whatsapp' => $os->cliente->whatsapp,
            ],
            'aparelho' => $os->aparelho === null ? null : [
                'tipo' => $os->aparelho->tipo, 'marca' => $os->aparelho->marca, 'modelo' => $os->aparelho->modelo,
                'descricao' => $os->aparelho->descricaoCurta(),
            ],
            'tecnico' => $os->tecnico?->name,
            'fotos_count' => $os->fotos_count ?? $os->fotos->count(),
            'prazo_estimado' => $os->prazo_estimado?->toDateString(),
            'atrasada' => $os->estaAtrasada(),
            'criada_em' => $os->created_at?->toIso8601String(),
            'atualizada_em' => $os->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public static function detalhe(OrdemServico $os, Request $request): array
    {
        return array_merge(self::resumo($os), [
            'diagnostico_tecnico' => $os->diagnostico_tecnico,
            'observacoes_internas' => $os->observacoes_internas,
            'mensagem_ao_cliente' => $os->mensagem_ao_cliente,
            'laudo_tecnico' => $os->laudo_tecnico,
            'fotos' => $os->fotos->map(fn (FotoOS $f) => self::foto($f, $request))->all(),
            'eventos' => $os->eventos
                ->reject(fn ($e) => $e->ehFinanceiro() && ! $request->user()->can('receber', $os))
                ->sortByDesc('id')->map(fn ($e) => [
                    'id' => $e->id,
                    'de_status' => $e->de_status,
                    'para_status' => $e->para_status,
                    'para_label' => __(StatusOS::label($e->para_status)),
                    'nota' => $e->nota,
                    'usuario' => $e->usuario?->name,
                    'em' => $e->created_at?->toIso8601String(),
                ])->values()->all(),
        ]);
    }

    /** @return array<string, mixed> */
    public static function foto(FotoOS $foto, Request $request): array
    {
        return [
            'id' => $foto->id,
            'nome_original' => $foto->nome_original,
            'mime_type' => $foto->mime_type,
            'tamanho_bytes' => $foto->tamanho_bytes,
            'url' => url("/api/v1/fotos/{$foto->id}"),
            'criada_em' => $foto->created_at?->toIso8601String(),
        ];
    }
}

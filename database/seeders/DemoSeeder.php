<?php

namespace Database\Seeders;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\CalculadoraParcelas;
use App\Models\Aparelho;
use App\Models\Cliente;
use App\Models\EventoOS;
use App\Models\ItemOrcamento;
use App\Models\Loja;
use App\Models\MovimentacaoPeca;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Parcela;
use App\Models\Peca;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Support\LinkAssinado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $loja = Loja::query()->updateOrCreate(
            ['nome' => 'Oficina Exemplo'],
            [
                'cnpj_cpf' => null,
                'telefone_whatsapp' => '11988880000',
                'endereco' => 'Rua das Oficinas, 100 - São Paulo/SP',
                'municipio' => 'São Paulo',
                'uf' => 'SP',
                'termo_entrada_padrao' => 'Autorizo a avaliação técnica do aparelho descrito acima. Estou ciente de que o orçamento será informado antes do conserto.',
                'garantia_padrao_dias' => 90,
                'validade_orcamento_dias' => 7,
            ]
        );

        $dono = User::query()->updateOrCreate(
            ['email' => 'dono@bancada.local'],
            [
                'loja_id' => $loja->id,
                'name' => 'Dono Exemplo',
                'papel' => User::PAPEL_DONO,
                'ativo' => true,
                'password' => Hash::make('senha-demo-1234'),
                'email_verified_at' => now(),
            ]
        );

        $tecnico = User::query()->updateOrCreate(
            ['email' => 'tecnico@bancada.local'],
            [
                'loja_id' => $loja->id,
                'name' => 'Técnico Exemplo',
                'papel' => User::PAPEL_TECNICO,
                'ativo' => true,
                'password' => Hash::make('senha-demo-1234'),
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'atendente@bancada.local'],
            [
                'loja_id' => $loja->id,
                'name' => 'Atendente Exemplo',
                'papel' => User::PAPEL_ATENDENTE,
                'ativo' => true,
                'password' => Hash::make('senha-demo-1234'),
                'email_verified_at' => now(),
            ]
        );

        $clientes = collect([
            ['nome' => 'Ana Souza', 'whatsapp' => '11999990001'],
            ['nome' => 'Bruno Lima', 'whatsapp' => '11999990002'],
            ['nome' => 'Carla Mendes', 'whatsapp' => '11999990003'],
            ['nome' => 'Diego Rocha', 'whatsapp' => '11999990004'],
            ['nome' => 'Elisa Costa', 'whatsapp' => '11999990005'],
            ['nome' => 'Fábio Nunes', 'whatsapp' => '11999990006'],
        ])->map(fn (array $c) => Cliente::query()->updateOrCreate(
            ['loja_id' => $loja->id, 'nome' => $c['nome']],
            ['whatsapp' => $c['whatsapp']]
        ));

        // Estoque de peças demo (inclui peças abaixo do mínimo e 1 zerada)
        $pecasSeed = [
            ['PEC-001', 'Módulo OLED Samsung Galaxy A54', 'Tela', 2, 3, 21000, 32000],
            ['PEC-002', 'Bateria Apple iPhone 12', 'Bateria', 5, 3, 9200, 17000],
            ['PEC-003', 'Kit barras LED TV LG 50UN7310', 'Backlight', 1, 2, 11500, 21000],
            ['PEC-004', 'Conector USB-C Moto G84', 'Conector', 9, 5, 1600, 5000],
            ['PEC-005', 'Tela LCD Xiaomi Redmi Note 12', 'Tela', 4, 3, 12800, 21000],
            ['PEC-006', 'Pasta térmica prata 4g', 'Insumo', 0, 2, 2200, 4500],
            ['PEC-007', 'Bateria Samsung Galaxy S21', 'Bateria', 3, 2, 8800, 15000],
            ['PEC-008', 'Leitor óptico Sony PS4', 'Drive', 2, 2, 11000, 18500],
        ];
        $pecasMap = [];
        foreach ($pecasSeed as [$sku, $nome, $cat, $saldo, $min, $custo, $venda]) {
            $pecasMap[$sku] = Peca::query()->updateOrCreate(
                ['loja_id' => $loja->id, 'sku' => $sku],
                [
                    'nome' => $nome,
                    'categoria' => $cat,
                    'saldo' => $saldo,
                    'minimo' => $min,
                    'custo_centavos' => $custo,
                    'venda_centavos' => $venda,
                ]
            );
        }

        $checklistSaidaCompleto = array_fill_keys(array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES), true);
        $checklistSaidaParcial = [
            'liga_normal' => true,
            'tela_touch' => true,
            'carga_ok' => true,
            'audio_mic' => false,
            'sensores_camera' => false,
            'limpeza_lacre' => false,
        ];

        $defs = [
            [StatusOS::RECEBIDO, 'Celular', 'Samsung', 'Galaxy A54', 'Tela não acende', '358421098412301', 'PEC-001', null],
            [StatusOS::RECEBIDO, 'Notebook', 'Lenovo', 'Ideapad 3', 'Não liga', 'PF3X982K', null, null],
            [StatusOS::EM_DIAGNOSTICO, 'Celular', 'Apple', 'iPhone 12', 'Bateria descarrega rápido', '356789104523819', 'PEC-002', null],
            [StatusOS::AGUARDANDO_APROVACAO, 'TV', 'LG', '50UN7310', 'Sem imagem', '104AZRW99120', 'PEC-003', 'Kit de barras LED queimado; fonte estabilizada.'],
            [StatusOS::APROVADO, 'Celular', 'Motorola', 'Moto G84', 'Conector de carga com defeito', '359104822104912', 'PEC-004', 'Conector USB-C oxidado, substituição aprovada.'],
            [StatusOS::EM_CONSERTO, 'Notebook', 'Dell', 'Inspiron 15', 'Superaquecendo', 'BR-DL98123', 'PEC-006', 'Cooler obstruído e pasta térmica ressecada.'],
            [StatusOS::PRONTO, 'Celular', 'Xiaomi', 'Redmi Note 12', 'Troca de tela', '864219053104822', 'PEC-005', 'Display substituído e todos os 6 testes finais aprovados.'],
            [StatusOS::ENTREGUE, 'Console', 'Sony', 'PlayStation 4', 'Não lê disco', 'MC918402194', 'PEC-008', 'Unidade óptica substituída e calibrada.'],
            [StatusOS::ENTREGUE, 'Celular', 'Samsung', 'Galaxy A54', 'Limpeza de conector USB-C', '358421098412301', null, 'Limpeza ultrassônica do conector realizada com sucesso.'],
            [StatusOS::RECUSADO, 'Tablet', 'Samsung', 'Tab A8', 'Não carrega', 'R9WT401928', null, 'Placa-mãe com curto; cliente recusou reparo.'],
            [StatusOS::CANCELADO, 'Celular', 'Apple', 'iPhone 11', 'Oxidação por líquido', '352819044120987', null, 'Cliente desistiu antes da desoxidação.'],
            [StatusOS::ENTREGUE, 'Notebook', 'Acer', 'Aspire 5', 'Formatação e limpeza', 'NXA7MAL002', null, 'Sistema reinstalado, drivers atualizados e cooler higienizado.'],
            [StatusOS::EM_CONSERTO, 'Celular', 'Motorola', 'Edge 40', 'Conector de carga solto', '359104822109988', 'PEC-004', null],
            [StatusOS::EM_CONSERTO, 'Celular', 'Samsung', 'Galaxy S21', 'Bateria descarrega em poucas horas', '356789104599210', 'PEC-007', null],
        ];

        foreach ($defs as $i => [$status, $tipo, $marca, $modelo, $defeito, $serieImei, $pecaSku, $laudo]) {
            $numero = $i + 1;
            // Ana Souza (índice 0) recebe OS-0001 e OS-0009 (mesmo IMEI para histórico agrupado)
            $clienteIdx = $i === 8 ? 0 : ($i % $clientes->count());
            $saidaCheck = in_array($status, [StatusOS::PRONTO, StatusOS::ENTREGUE], true)
                ? $checklistSaidaCompleto
                : ($status === StatusOS::EM_CONSERTO ? $checklistSaidaParcial : null);

            $os = OrdemServico::query()->updateOrCreate(
                ['loja_id' => $loja->id, 'numero' => $numero],
                [
                    'cliente_id' => $clientes[$clienteIdx]->id,
                    'tecnico_id' => $tecnico->id,
                    'status' => $status,
                    'prioridade' => $i === 0 ? 'urgente' : 'normal',
                    'defeito_relatado' => $defeito,
                    'checklist_estado' => ['tela_trincada' => $i === 6, 'riscos' => false, 'oxidacao' => $i === 10, 'nao_liga' => in_array($i, [1, 3], true)],
                    'checklist_saida' => $saidaCheck,
                    'informou_senha' => false,
                    'prazo_estimado' => in_array($status, [StatusOS::EM_CONSERTO, StatusOS::AGUARDANDO_APROVACAO], true) ? now()->subDay()->toDateString() : now()->addDays(2)->toDateString(),
                    'laudo_tecnico' => $laudo,
                    'mensagem_ao_cliente' => $status === StatusOS::PRONTO ? 'Aparelho pronto para retirada com garantia de 90 dias.' : null,
                    'garantia_dias' => 90,
                    'entregue_em' => $status === StatusOS::ENTREGUE ? ($i === 11 ? now()->subHours(2) : now()->subDays(5 - $i % 3)->subHours(2)) : null,
                    'forma_pagamento' => $status === StatusOS::ENTREGUE ? 'pix' : null,
                    'valor_recebido_centavos' => $status === StatusOS::ENTREGUE ? (15000 + $i * 2500) : null,
                    'motivo_cancelamento' => $status === StatusOS::CANCELADO ? 'Cliente desistiu do reparo.' : null,
                ]
            );

            $os->forceFill(['created_at' => now()->subDays(9 - $i % 4)])->saveQuietly();

            Aparelho::query()->updateOrCreate(
                ['ordem_servico_id' => $os->id],
                ['tipo' => $tipo, 'marca' => $marca, 'modelo' => $modelo, 'serie_imei' => $serieImei, 'cor' => 'Preto']
            );

            EventoOS::query()->firstOrCreate(
                ['ordem_servico_id' => $os->id, 'de_status' => null, 'para_status' => StatusOS::RECEBIDO],
                ['usuario_id' => $dono->id, 'nota' => 'OS aberta.']
            );

            if (in_array($status, [StatusOS::AGUARDANDO_APROVACAO, StatusOS::APROVADO, StatusOS::EM_CONSERTO, StatusOS::PRONTO, StatusOS::ENTREGUE, StatusOS::RECUSADO], true)) {
                $token = $status === StatusOS::AGUARDANDO_APROVACAO ? LinkAssinado::gerar(LinkAssinado::ORCAMENTO) : null;
                $versao = VersaoOrcamento::query()->updateOrCreate(
                    ['ordem_servico_id' => $os->id, 'numero_versao' => 1],
                    [
                        'status' => match ($status) {
                            StatusOS::AGUARDANDO_APROVACAO => VersaoOrcamento::STATUS_ENVIADO,
                            StatusOS::RECUSADO => VersaoOrcamento::STATUS_RECUSADO,
                            default => VersaoOrcamento::STATUS_APROVADO,
                        },
                        'subtotal_centavos' => 20000,
                        'desconto_tipo' => null,
                        'desconto_valor' => 0,
                        'total_centavos' => 20000,
                        'garantia_dias' => 90,
                        'token_publico' => $token !== null ? LinkAssinado::hash($token) : null,
                        'token_publico_cifrado' => $token,
                        'token_expira_em' => $status === StatusOS::AGUARDANDO_APROVACAO ? now()->addDays(7) : null,
                        'enviado_em' => now()->subDays(2),
                        'decidido_em' => in_array($status, [StatusOS::AGUARDANDO_APROVACAO], true) ? null : now()->subDay(),
                    ]
                );

                ItemOrcamento::query()->updateOrCreate(
                    ['versao_orcamento_id' => $versao->id, 'descricao' => 'Mão de obra'],
                    ['tipo' => 'servico', 'quantidade' => 1, 'valor_unitario_centavos' => 12000, 'custo_centavos' => null]
                );
                $pecaModel = $pecaSku !== null ? ($pecasMap[$pecaSku] ?? null) : null;
                ItemOrcamento::query()->updateOrCreate(
                    ['versao_orcamento_id' => $versao->id, 'descricao' => $pecaModel ? $pecaModel->nome : 'Peça de reposição'],
                    ['peca_id' => $pecaModel?->id, 'tipo' => 'peca', 'quantidade' => 1, 'valor_unitario_centavos' => 8000, 'custo_centavos' => 4000]
                );

                if ($pecaModel !== null && in_array($status, [StatusOS::PRONTO, StatusOS::ENTREGUE], true)) {
                    MovimentacaoPeca::query()->firstOrCreate(
                        ['loja_id' => $loja->id, 'peca_id' => $pecaModel->id, 'ordem_servico_id' => $os->id, 'tipo' => MovimentacaoPeca::TIPO_BAIXA_AUTOMATICA],
                        ['usuario_id' => $tecnico->id, 'quantidade' => -1, 'referencia' => $os->numeroFormatado().' (Pronto)']
                    );
                } elseif ($pecaModel !== null && in_array($status, [StatusOS::APROVADO, StatusOS::EM_CONSERTO], true)) {
                    MovimentacaoPeca::query()->firstOrCreate(
                        ['loja_id' => $loja->id, 'peca_id' => $pecaModel->id, 'ordem_servico_id' => $os->id, 'tipo' => MovimentacaoPeca::TIPO_RESERVA],
                        ['usuario_id' => $tecnico->id, 'quantidade' => 0, 'referencia' => $os->numeroFormatado().' (Reservada)']
                    );
                }
            }
        }

        // Movimentação inicial de fornecedor para histórico de peças
        MovimentacaoPeca::query()->firstOrCreate(
            ['loja_id' => $loja->id, 'peca_id' => $pecasMap['PEC-002']->id, 'tipo' => MovimentacaoPeca::TIPO_ENTRADA, 'referencia' => 'NF 4821 · Distribuidora Sul'],
            ['usuario_id' => $dono->id, 'quantidade' => 5]
        );

        // ── Demonstração do pagamento completo ─────────────────────────────
        // OSs entregues do demo ganham pagamento à vista coerente (recibo + data da entrega),
        // para o termo de entrega, recebido por forma e lista de pagamentos fecharem.
        $alocarRecibo = function () use ($loja): string {
            $seq = 1;
            while (Pagamento::query()->where('loja_id', $loja->id)->where('numero_recibo', 'REC-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT))->exists()) {
                $seq++;
            }

            return 'REC-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        };

        foreach ([[8, 'pix'], [9, 'pix'], [12, 'pix']] as [$numeroEntregue, $formaEntregue]) {
            $osEntregue = OrdemServico::query()->where('loja_id', $loja->id)->where('numero', $numeroEntregue)->firstOrFail();
            if ($osEntregue->status !== StatusOS::ENTREGUE || $osEntregue->totalAPagarCentavos() <= 0) {
                continue;
            }
            $reciboEntregue = $alocarRecibo();
            Pagamento::query()->updateOrCreate(
                ['ordem_servico_id' => $osEntregue->id, 'parcela_id' => null],
                [
                    'loja_id' => $loja->id,
                    'tipo' => Pagamento::TIPO_A_VISTA,
                    'numero_recibo' => $reciboEntregue,
                    'forma' => $formaEntregue,
                    'valor_centavos' => $osEntregue->totalAPagarCentavos(),
                    'recibo_total_centavos' => $osEntregue->totalAPagarCentavos(),
                    'recibo_pago_centavos' => $osEntregue->totalAPagarCentavos(),
                    'recibo_saldo_centavos' => 0,
                    'recebido_em' => $osEntregue->entregue_em?->toDateString() ?? now()->toDateString(),
                    'created_by' => $dono->id,
                ]
            );
            $osEntregue->update([
                'valor_recebido_centavos' => $osEntregue->totalAPagarCentavos(),
                'forma_pagamento' => $formaEntregue,
            ]);
            EventoOS::query()->firstOrCreate(
                ['ordem_servico_id' => $osEntregue->id, 'de_status' => StatusOS::ENTREGUE, 'para_status' => StatusOS::ENTREGUE, 'nota' => 'Pagamento '.$reciboEntregue.' registrado: R$ 200,00 via Pix · À vista.'],
                ['usuario_id' => $dono->id]
            );
        }

        // OS-0013: plano entrada 50% com a entrada paga e o restante pendente.
        // OS-0014: plano parcelado 3x com a primeira parcela VENCIDA (alimenta "A receber").
        $osPlano = OrdemServico::query()->where('loja_id', $loja->id)->where('numero', 13)->firstOrFail();
        $osVencida = OrdemServico::query()->where('loja_id', $loja->id)->where('numero', 14)->firstOrFail();

        $osPlano->update([
            'diagnostico_tecnico' => 'Conector de carga com pinos oxidados; placa íntegra. Substituição aprovada.',
            'prazo_estimado' => now()->addDays(3)->toDateString(),
            'plano_pagamento' => CalculadoraParcelas::PLANO_ENTRADA_50,
            'plano_parcelas' => 2,
            'valor_recebido_centavos' => 10000,
            'forma_pagamento' => 'pix',
        ]);
        $osVencida->update([
            'diagnostico_tecnico' => 'Bateria levemente estufada; substituição imediata recomendada.',
            'prazo_estimado' => now()->addDays(2)->toDateString(),
            'plano_pagamento' => CalculadoraParcelas::PLANO_PARCELADO,
            'plano_parcelas' => 3,
        ]);

        foreach ([
            [1, $osPlano, Parcela::TIPO_ENTRADA, 10000, now()->startOfDay(), Parcela::STATUS_PAGA, now()->startOfDay()],
            [2, $osPlano, Parcela::TIPO_RESTANTE, 10000, now()->addDays(7)->startOfDay(), Parcela::STATUS_PENDENTE, null],
        ] as [$numero, $os, $tipo, $valor, $vencimento, $status, $pagoEm]) {
            Parcela::query()->updateOrCreate(
                ['ordem_servico_id' => $os->id, 'numero' => $numero],
                [
                    'loja_id' => $loja->id,
                    'total_parcelas' => 2,
                    'tipo' => $tipo,
                    'valor_centavos' => $valor,
                    'vencimento' => $vencimento,
                    'status' => $status,
                    'pago_em' => $pagoEm,
                ]
            );
        }

        foreach ([
            [1, now()->subDays(10)->startOfDay(), 6666],
            [2, now()->addDays(20)->startOfDay(), 6666],
            [3, now()->addDays(50)->startOfDay(), 6668],
        ] as [$numero, $vencimento, $valor]) {
            Parcela::query()->updateOrCreate(
                ['ordem_servico_id' => $osVencida->id, 'numero' => $numero],
                [
                    'loja_id' => $loja->id,
                    'total_parcelas' => 3,
                    'tipo' => Parcela::TIPO_PARCELA,
                    'valor_centavos' => $valor,
                    'vencimento' => $vencimento,
                    'status' => Parcela::STATUS_PENDENTE,
                    'pago_em' => null,
                ]
            );
        }

        $parcelaEntrada = Parcela::query()->where('ordem_servico_id', $osPlano->id)->where('numero', 1)->firstOrFail();
        $reciboEntrada = $alocarRecibo();

        $pgEntrada = Pagamento::query()->updateOrCreate(
            ['ordem_servico_id' => $osPlano->id, 'parcela_id' => $parcelaEntrada->id],
            [
                'loja_id' => $loja->id,
                'tipo' => Pagamento::TIPO_ENTRADA,
                'numero_recibo' => $reciboEntrada,
                'forma' => 'pix',
                'valor_centavos' => 10000,
                'recibo_total_centavos' => 20000,
                'recibo_pago_centavos' => 10000,
                'recibo_saldo_centavos' => 10000,
                'rotulo_parcela' => '1/2',
                'recebido_em' => now()->startOfDay()->toDateString(),
                'created_by' => $dono->id,
            ]
        );

        $pgEntrada->alocacoes()->updateOrCreate(['parcela_id' => $parcelaEntrada->id], ['valor_centavos' => 10000]);

        EventoOS::query()->firstOrCreate(
            ['ordem_servico_id' => $osPlano->id, 'de_status' => StatusOS::EM_CONSERTO, 'para_status' => StatusOS::EM_CONSERTO, 'nota' => 'Plano de pagamento definido: Entrada 50% + restante na entrega (R$ 200,00).'],
            ['usuario_id' => $dono->id]
        );
        EventoOS::query()->firstOrCreate(
            ['ordem_servico_id' => $osPlano->id, 'de_status' => StatusOS::EM_CONSERTO, 'para_status' => StatusOS::EM_CONSERTO, 'nota' => 'Pagamento '.$pgEntrada->numeroReciboFormatado().' registrado: R$ 100,00 via Pix · Entrada (50%) (parcela 1/2).'],
            ['usuario_id' => $dono->id]
        );
        EventoOS::query()->firstOrCreate(
            ['ordem_servico_id' => $osVencida->id, 'de_status' => StatusOS::EM_CONSERTO, 'para_status' => StatusOS::EM_CONSERTO, 'nota' => 'Plano de pagamento definido: Parcelado em 3x sem juros (R$ 200,00).'],
            ['usuario_id' => $dono->id]
        );
    }
}

<?php

namespace Database\Seeders;

use App\Domain\OS\StatusOS;
use App\Models\Aparelho;
use App\Models\Cliente;
use App\Models\EventoOS;
use App\Models\ItemOrcamento;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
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

        $defs = [
            [StatusOS::RECEBIDO, 'Celular', 'Samsung', 'Galaxy A54', 'Tela não acende'],
            [StatusOS::RECEBIDO, 'Notebook', 'Lenovo', 'Ideapad 3', 'Não liga'],
            [StatusOS::EM_DIAGNOSTICO, 'Celular', 'Apple', 'iPhone 12', 'Bateria descarrega rápido'],
            [StatusOS::AGUARDANDO_APROVACAO, 'TV', 'LG', '50UN7310', 'Sem imagem'],
            [StatusOS::APROVADO, 'Celular', 'Motorola', 'Moto G84', 'Conector de carga com defeito'],
            [StatusOS::EM_CONSERTO, 'Notebook', 'Dell', 'Inspiron 15', 'Superaquecendo'],
            [StatusOS::PRONTO, 'Celular', 'Xiaomi', 'Redmi Note 12', 'Troca de tela'],
            [StatusOS::ENTREGUE, 'Console', 'Sony', 'PlayStation 4', 'Não lê disco'],
            [StatusOS::ENTREGUE, 'Celular', 'Samsung', 'Galaxy S21', 'Troca de bateria'],
            [StatusOS::RECUSADO, 'Tablet', 'Samsung', 'Tab A8', 'Não carrega'],
            [StatusOS::CANCELADO, 'Celular', 'Apple', 'iPhone 11', 'Oxidação por líquido'],
            [StatusOS::ENTREGUE, 'Notebook', 'Acer', 'Aspire 5', 'Formatação e limpeza'],
        ];

        foreach ($defs as $i => [$status, $tipo, $marca, $modelo, $defeito]) {
            $numero = $i + 1;
            $os = OrdemServico::query()->updateOrCreate(
                ['loja_id' => $loja->id, 'numero' => $numero],
                [
                    'cliente_id' => $clientes[$i % $clientes->count()]->id,
                    'tecnico_id' => $tecnico->id,
                    'status' => $status,
                    'prioridade' => $i === 0 ? 'urgente' : 'normal',
                    'defeito_relatado' => $defeito,
                    'checklist_estado' => ['tela_trincada' => $i === 6, 'riscos' => false, 'oxidacao' => $i === 10, 'nao_liga' => in_array($i, [1, 3], true)],
                    'informou_senha' => false,
                    'garantia_dias' => 90,
                    'entregue_em' => $status === StatusOS::ENTREGUE ? now()->subDays(5 - $i % 3)->subHours(2) : null,
                    'forma_pagamento' => $status === StatusOS::ENTREGUE ? 'pix' : null,
                    'valor_recebido_centavos' => $status === StatusOS::ENTREGUE ? (15000 + $i * 2500) : null,
                    'motivo_cancelamento' => $status === StatusOS::CANCELADO ? 'Cliente desistiu do reparo.' : null,
                ]
            );

            // Datas coerentes: a OS entra antes de ser entregue (senão o tempo médio na bancada fica negativo).
            $os->forceFill(['created_at' => now()->subDays(9 - $i % 4)])->saveQuietly();

            Aparelho::query()->updateOrCreate(
                ['ordem_servico_id' => $os->id],
                ['tipo' => $tipo, 'marca' => $marca, 'modelo' => $modelo, 'cor' => 'Preto']
            );

            EventoOS::query()->firstOrCreate(
                ['ordem_servico_id' => $os->id, 'de_status' => null, 'para_status' => StatusOS::RECEBIDO],
                ['usuario_id' => $dono->id, 'nota' => 'OS aberta.']
            );

            // Cria orçamento para OS que já passaram por orçamento.
            if (in_array($status, [StatusOS::AGUARDANDO_APROVACAO, StatusOS::APROVADO, StatusOS::EM_CONSERTO, StatusOS::PRONTO, StatusOS::ENTREGUE, StatusOS::RECUSADO], true)) {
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
                        'token_publico' => $status === StatusOS::AGUARDANDO_APROVACAO ? 'demo-token-'.$os->id : null,
                        'token_expira_em' => $status === StatusOS::AGUARDANDO_APROVACAO ? now()->addDays(7) : null,
                        'enviado_em' => now()->subDays(2),
                        'decidido_em' => in_array($status, [StatusOS::AGUARDANDO_APROVACAO], true) ? null : now()->subDay(),
                    ]
                );

                ItemOrcamento::query()->updateOrCreate(
                    ['versao_orcamento_id' => $versao->id, 'descricao' => 'Mão de obra'],
                    ['tipo' => 'servico', 'quantidade' => 1, 'valor_unitario_centavos' => 12000, 'custo_centavos' => null]
                );
                ItemOrcamento::query()->updateOrCreate(
                    ['versao_orcamento_id' => $versao->id, 'descricao' => 'Peça de reposição'],
                    ['tipo' => 'peca', 'quantidade' => 1, 'valor_unitario_centavos' => 8000, 'custo_centavos' => 4000]
                );
            }
        }
    }
}

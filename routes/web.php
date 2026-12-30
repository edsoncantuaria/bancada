<?php

use App\Http\Controllers\AcompanhamentoPublicoController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CnpjController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\ConviteController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\FotoOSController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OrcamentoController;
use App\Http\Controllers\OrcamentoPublicoController;
use App\Http\Controllers\OrdemServicoController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PecaController;
use App\Http\Controllers\RelatorioController;
use App\Http\Middleware\PaginaPrivada;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/language/{locale}', function (string $locale) {
    abort_unless(isset(SetLocale::LOCALES[$locale]), 404);

    return redirect()->back()->withCookie(cookie()->forever(SetLocale::COOKIE, $locale));
})->name('idioma');

Route::middleware(PaginaPrivada::class)->group(function (): void {
    Route::get('/orcamento/{token}', [OrcamentoPublicoController::class, 'show'])->name('orcamento.publico');
    Route::post('/orcamento/{token}/confirmar', [OrcamentoPublicoController::class, 'confirmar'])->name('orcamento.publico.confirmar');
    Route::post('/orcamento/{token}', [OrcamentoPublicoController::class, 'decidir'])
        ->middleware('throttle:aprovacao-publica')
        ->name('orcamento.publico.decidir');
    Route::get('/acompanhar/{token}', [AcompanhamentoPublicoController::class, 'show'])->name('acompanhamento.publico');
    Route::post('/acompanhar/{token}/confirmar', [AcompanhamentoPublicoController::class, 'confirmar'])->name('acompanhamento.publico.confirmar');

    Route::middleware('guest')->group(function (): void {
        Route::get('/convite/{token}', [ConviteController::class, 'show'])->name('convite.show');
        Route::post('/convite/{token}/confirmar', [ConviteController::class, 'confirmar'])->name('convite.confirmar');
        Route::post('/convite/{token}', [ConviteController::class, 'aceitar'])
            ->middleware('throttle:register')
            ->name('convite.aceitar');
    });
});

Route::middleware('guest')->group(function (): void {
    Route::get('/cadastro', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/cadastro', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('/entrar', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/entrar', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('/esqueci-senha', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/esqueci-senha', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/redefinir-senha/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/redefinir-senha', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/sair', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/primeiros-passos', [OnboardingController::class, 'create'])->name('onboarding');
    Route::post('/primeiros-passos', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::middleware('loja')->group(function (): void {
        Route::get('/consulta/cnpj/{cnpj}', [CnpjController::class, 'show'])->middleware('throttle:cnpj')->name('cnpj.show');

        Route::get('/painel', PainelController::class)->name('painel');

        Route::get('/os', [OrdemServicoController::class, 'index'])->name('os.index');
        Route::get('/os/nova', [OrdemServicoController::class, 'create'])->name('os.create');
        Route::post('/os', [OrdemServicoController::class, 'store'])->name('os.store');
        Route::get('/os/{ordemServico}', [OrdemServicoController::class, 'show'])->name('os.show');
        Route::post('/os/{ordemServico}/status', [OrdemServicoController::class, 'transicionar'])->name('os.transicionar');
        Route::post('/os/{ordemServico}/laudo', [OrdemServicoController::class, 'salvarLaudo'])->name('os.laudo.salvar');
        Route::post('/os/{ordemServico}/acompanhamento/renovar', [OrdemServicoController::class, 'renovarLink'])->name('os.acompanhamento.renovar');
        Route::post('/os/{ordemServico}/entregar', [OrdemServicoController::class, 'entregar'])->name('os.entregar');
        Route::put('/os/{ordemServico}', [OrdemServicoController::class, 'atualizar'])->name('os.atualizar');
        Route::post('/os/{ordemServico}/diagnostico', [OrdemServicoController::class, 'salvarDiagnostico'])->name('os.diagnostico.salvar');

        Route::post('/os/{ordemServico}/pagamentos/plano', [PagamentoController::class, 'definirPlano'])->name('os.pagamentos.plano');
        Route::post('/os/{ordemServico}/pagamentos', [PagamentoController::class, 'store'])->name('os.pagamentos.store');
        Route::post('/os/{ordemServico}/pagamentos/{pagamento}/cancelar', [PagamentoController::class, 'cancelar'])->name('os.pagamentos.cancelar');
        Route::get('/os/{ordemServico}/pagamentos/{pagamento}/recibo.pdf', [PagamentoController::class, 'recibo'])->name('os.pagamentos.recibo');

        Route::post('/os/{ordemServico}/garantia', [OrdemServicoController::class, 'reabrirGarantia'])->name('os.garantia');

        Route::post('/os/{ordemServico}/fotos', [FotoOSController::class, 'store'])->name('os.fotos.store');
        Route::get('/fotos/{foto}', [FotoOSController::class, 'show'])->name('fotos.show');
        Route::delete('/fotos/{foto}', [FotoOSController::class, 'destroy'])->name('fotos.destroy');

        Route::post('/os/{ordemServico}/orcamento', [OrcamentoController::class, 'salvar'])->name('os.orcamento.salvar');
        Route::post('/os/{ordemServico}/orcamento/{versao}/enviar', [OrcamentoController::class, 'enviar'])->name('os.orcamento.enviar');

        Route::get('/os/{ordemServico}/documentos/entrada.pdf', [DocumentoController::class, 'comprovanteEntrada'])->name('os.documentos.entrada');
        Route::get('/os/{ordemServico}/documentos/orcamento.pdf', [DocumentoController::class, 'orcamento'])->name('os.documentos.orcamento');
        Route::get('/os/{ordemServico}/documentos/entrega.pdf', [DocumentoController::class, 'termoEntrega'])->name('os.documentos.entrega');
        Route::get('/os/{ordemServico}/documentos/etiqueta.pdf', [DocumentoController::class, 'etiqueta'])->name('os.documentos.etiqueta');
        Route::get('/documentos/etiquetas.pdf', [DocumentoController::class, 'etiquetasLote'])->name('documentos.etiquetas.lote');

        Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
        Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');

        Route::get('/pecas', [PecaController::class, 'index'])->name('pecas.index');
        Route::post('/pecas', [PecaController::class, 'store'])->name('pecas.store');
        Route::post('/pecas/{peca}/entrada', [PecaController::class, 'entrada'])->name('pecas.entrada');
        Route::post('/pecas/{peca}/ajuste', [PecaController::class, 'ajuste'])->name('pecas.ajuste');

        Route::get('/equipe', [EquipeController::class, 'index'])->name('equipe.index');
        Route::post('/equipe/convites', [ConviteController::class, 'store'])->name('convites.store');
        Route::delete('/equipe/membros/{usuario}', [EquipeController::class, 'destroy'])->name('equipe.destroy');

        Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
        Route::get('/relatorios/exportar.csv', [RelatorioController::class, 'csv'])->name('relatorios.csv');

        Route::get('/configuracoes', [ConfiguracaoController::class, 'edit'])->name('configuracoes.edit');
        Route::put('/configuracoes', [ConfiguracaoController::class, 'update'])->name('configuracoes.update');
    });
});

// Sem rota casada o grupo web não roda; o fallback mantém o 404 no idioma escolhido.
Route::fallback(fn () => abort(404));

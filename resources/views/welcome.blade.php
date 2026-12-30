@extends('layouts.base')

@section('body-class', 'lp')

@section('pagina')
@php
    $fluxos = [
        [
            'icone' => 'chat', 'titulo' => __('Quote approval by link'),
            'texto' => __('The customer confirms who they are, reads items and total on the phone and answers. The answer is stored with version and date.'),
            'detalhes' => [
                __('New version') => __('Editing a sent quote cancels the previous link and approval.'),
                __('Parts') => __('Approving reserves the part; moving to Ready deducts it from stock.'),
                __('Privacy') => __('The link shows no customer data before the confirmation.'),
            ],
        ],
        [
            'icone' => 'receipt', 'titulo' => __('Payments on the service order'),
            'texto' => __('Money received at the counter is recorded on the order, with the balance always visible and a PDF receipt for each payment.'),
            'detalhes' => [
                __('Plans') => __('Full payment, deposit plus balance, or instalments that add up exactly to the total.'),
                __('Handover') => __('The device only leaves with a zero balance.'),
                __('Refunds') => __('Payments are never deleted: they are refunded with a reason.'),
            ],
        ],
    ];
    $equipe = [
        'balcao' => [__('Front desk'), __('Receives the device, keeps the customer informed and closes the handover.'), [
            ['clipboard-task', __('Opens service orders with photos and label')],
            ['people', __('Registers and updates customers')],
            ['receipt', __('Records payments and hands the device over')],
            ['arrow-sync', __('Renews the tracking link')],
        ]],
        'tecnico' => [__('Technician'), __('Works on the device and never sees the finances.'), [
            ['wrench', __('Records the diagnosis')],
            ['document', __('Builds the quote with parts and labor')],
            ['checkmark-circle', __('Completes the exit checklist and report')],
            ['box', __('Manages parts stock')],
        ]],
        'dono' => [__('Owner'), __('Sees the whole workshop and decides who gets in.'), [
            ['data-bar-vertical', __('Follows revenue, receivables and times, with CSV export')],
            ['person-add', __('Invites and deactivates members')],
            ['settings', __('Sets shop details, warranty and quote validity')],
            ['delete', __('Refunds payments')],
        ]],
    ];
    $faz = [
        __('Stages of the repair with an auditable timeline.'),
        __('Parts stock with automatic reservation and deduction.'),
        __('Device history grouped by IMEI or serial number.'),
        __('PDF documents, a receipt per payment, QR label and CSV.'),
    ];
    $fora = [
        __('Does not issue tax invoices or talk to tax authorities.'),
        __('Does not charge online: payment is recorded on the order, at the counter.'),
        __('Does not store the device passcode: it only records whether it was given.'),
        __('Does not integrate with ERPs or promise external sync.'),
    ];
@endphp

<header class="lp-nav">
    <div class="lp-wrap">
        <a href="{{ route('home') }}"><x-marca /></a>
        <nav class="lp-links" aria-label="{{ __('Sections') }}">
            <a href="#how-it-works">{{ __('How it works') }}</a>
            <a href="#team">{{ __('Team') }}</a>
            <a href="#scope">{{ __('Scope') }}</a>
        </nav>
        <x-idioma />
        @auth
            <a href="{{ route('painel') }}" class="lp-entrar">{{ __('Dashboard') }}</a>
        @else
            <a href="{{ route('login') }}" class="lp-entrar">{{ __('Sign in') }}</a>
            <a href="{{ route('register') }}" class="btn btn-sm lp-criar">{{ __('Create account') }}</a>
        @endauth
    </div>
</header>

<main id="conteudo" tabindex="-1">
    <section class="lp-hero" aria-labelledby="lp-titulo">
        <div class="lp-wrap">
            <h1 id="lp-titulo" class="an an-1">{{ __('Every device in your care, tracked until handover.') }}</h1>
            <p class="lp-lede an an-2">{{ __('Record the intake, get quotes approved by customers, and deliver each device with its receipt and warranty.') }}</p>
            <div class="lp-cta an an-3">
                <a class="btn btn-grande" href="{{ route('register') }}">{{ __('Create account') }}</a>
                <a class="lp-cta-link" href="{{ route('login') }}">{{ __('Sign in') }}</a>
            </div>
        </div>
    </section>

    <div class="lp-wrap lp-cena">
        <img class="lp-foto" src="/images/reparo-tecnico.webp" srcset="/images/reparo-tecnico-800.webp 800w, /images/reparo-tecnico.webp 1600w" sizes="(max-width: 767px) 100vw, 1200px" width="1600" height="1200" fetchpriority="high" alt="{{ __('Technician soldering a component on an opened electronic device.') }}">

        <aside class="custodia" data-tabs aria-labelledby="custodia-legenda">
            <span class="custodia-furo" aria-hidden="true"></span>
            <p class="custodia-os mono">OS-0013</p>
            <div class="custodia-abas" role="tablist" aria-label="{{ __('Order record') }}">
                @foreach(['intake' => __('Intake'), 'quote' => __('Quote'), 'handover' => __('Handover')] as $chave => $rotulo)
                    <button type="button" role="tab" id="aba-{{ $chave }}" aria-controls="painel-{{ $chave }}" data-tab="{{ $chave }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $rotulo }}</button>
                @endforeach
            </div>
            @foreach([
                'intake' => [__('Device') => 'Galaxy A54', __('Reported issue') => __('Battery drains quickly'), __('Accessories') => __('Charger')],
                'quote' => [__('Diagnosis') => __('Battery replacement'), __('Parts and labor') => 'R$ 280,00', __('Status') => __('Awaiting customer approval')],
                'handover' => [__('Final checklist') => __('Passed'), __('Balance') => 'R$ 0,00', __('Warranty') => __(':count days', ['count' => 90])],
            ] as $chave => $linhas)
                <div id="painel-{{ $chave }}" role="tabpanel" aria-labelledby="aba-{{ $chave }}" data-panel="{{ $chave }}" class="custodia-painel {{ $loop->first ? 'is-active' : '' }}">
                <dl>
                    @foreach($linhas as $termo => $valor)
                        <div><dt>{{ $termo }}</dt><dd>{{ $valor }}</dd></div>
                    @endforeach
                </dl>
                </div>
            @endforeach
            <p class="custodia-legenda" id="custodia-legenda">{{ __('Illustrative example') }}</p>
        </aside>
    </div>

    <section id="how-it-works" class="lp-sec revelar" aria-labelledby="lp-como">
        <div class="lp-wrap">
            <h2 id="lp-como">{{ __('How it works') }}</h2>
            @foreach($fluxos as $fluxo)
                <article class="lp-linha">
                    <h3><x-icon :name="$fluxo['icone']" />{{ $fluxo['titulo'] }}</h3>
                    <div>
                        <p>{{ $fluxo['texto'] }}</p>
                        <dl class="fatos">
                            @foreach($fluxo['detalhes'] as $termo => $valor)
                                <div><dt>{{ $termo }}</dt><dd>{{ $valor }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section id="team" class="lp-sec lp-equipe revelar" aria-labelledby="lp-time">
        <div class="lp-wrap" data-tabs>
            <div>
                <h2 id="lp-time">{{ __('Each role sees only what it needs.') }}</h2>
                <div class="lp-papeis" role="tablist" aria-label="{{ __('Team') }}">
                    @foreach($equipe as $chave => [$nome])
                        <button type="button" role="tab" id="aba-{{ $chave }}" aria-controls="painel-{{ $chave }}" data-tab="{{ $chave }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $nome }}</button>
                    @endforeach
                </div>
            </div>
            <div>
                @foreach($equipe as $chave => [$nome, $descricao, $permissoes])
                    <div id="painel-{{ $chave }}" role="tabpanel" aria-labelledby="aba-{{ $chave }}" data-panel="{{ $chave }}" class="painel {{ $loop->first ? 'is-active' : '' }}">
                        <h3>{{ $nome }}</h3>
                        <p>{{ $descricao }}</p>
                        <ul class="lista-icones">
                            @foreach($permissoes as [$icone, $texto])
                                <li><x-icon :name="$icone" />{{ $texto }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="scope" class="lp-sec lp-escopo revelar" aria-label="{{ __('Scope') }}">
        <div class="lp-wrap lp-escopo-cols">
            <div>
                <h2>{{ __('What Bancada does') }}</h2>
                <ul class="lista-icones">
                    @foreach($faz as $item)<li><x-icon name="checkmark" />{{ $item }}</li>@endforeach
                </ul>
            </div>
            <div>
                <h2>{{ __('Outside its scope') }}</h2>
                <ul class="lista-icones">
                    @foreach($fora as $item)<li><x-icon name="dismiss" />{{ $item }}</li>@endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="lp-sec revelar" aria-labelledby="lp-fim">
        <div class="lp-wrap">
            <div class="lp-final">
                <h2 id="lp-fim">{{ __('Open your first service order') }}</h2>
                <a class="btn btn-grande" href="{{ route('register') }}">{{ __('Create account') }}</a>
            </div>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-wrap">
        <x-marca />
        <a href="https://www.pexels.com/photo/close-up-of-technician-repairing-electronics-with-soldering-iron-38264269/" target="_blank" rel="noopener">{{ __('Photo: Pexels') }}</a>
        <a href="/licenses/fluent-MIT.txt">{{ __('Icon licence (MIT)') }}</a>
        <x-idioma />
    </div>
</footer>
@endsection

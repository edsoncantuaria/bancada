@if($paginator->hasPages())
    <nav class="paginacao" aria-label="{{ __('Pagination') }}">
        @if($paginator->onFirstPage())<span class="muted">{{ __('Previous') }}</span>@else<a class="btn btn-sec btn-sm" href="{{ $paginator->previousPageUrl() }}">{{ __('Previous') }}</a>@endif
        <span class="mono muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())<a class="btn btn-sec btn-sm" href="{{ $paginator->nextPageUrl() }}">{{ __('Next') }}</a>@else<span class="muted">{{ __('Next') }}</span>@endif
    </nav>
@endif

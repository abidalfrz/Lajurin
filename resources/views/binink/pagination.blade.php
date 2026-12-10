@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('ui.navigation') }}">
        @if ($paginator->previousPageUrl())
            <a class="button secondary" href="{{ $paginator->previousPageUrl() }}">{!! __('pagination.previous') !!}</a>
        @endif
        <span aria-current="page">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a class="button secondary" href="{{ $paginator->nextPageUrl() }}">{!! __('pagination.next') !!}</a>
        @endif
    </nav>
@endif

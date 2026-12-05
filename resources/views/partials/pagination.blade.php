{{-- Page links under a table or list. Shown only when there is more than one page. $hidePageCount hides "Page x of y". --}}
@if($rows->hasPages())
<nav class="pagination" aria-label="Pagination">
    @if($rows->previousPageUrl())
        <a href="{{ $rows->previousPageUrl() }}" aria-label="Go to previous page"><i class="fas fa-chevron-left" aria-hidden="true"></i> Previous</a>
    @endif
    @if(!($hidePageCount ?? false))
        <span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}@if($rows->total()) <small class="pagination-range">· {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}</small>@endif</span>
    @endif
    @if($rows->nextPageUrl())
        <a href="{{ $rows->nextPageUrl() }}" aria-label="Go to next page">Next <i class="fas fa-chevron-right" aria-hidden="true"></i></a>
    @endif
</nav>
@endif

@if($paginator->hasPages())
<nav aria-label="Pagination" class="pagination">
@if($paginator->onFirstPage())<span>Previous</span>@else<a class="button small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
<span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
@if($paginator->hasMorePages())<a class="button small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span>Next</span>@endif
</nav>
@endif

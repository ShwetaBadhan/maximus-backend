@if ($paginator->hasPages())
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-3">
        <div class="small text-secondary">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </div>
        <div>
            {{ $paginator->links('pagination::bootstrap-5') }}
        </div>
    </div>
@elseif ($paginator->total() > 0)
    <div class="small text-secondary mt-3">Showing {{ $paginator->total() }} {{ \Illuminate\Support\Str::plural('record', $paginator->total()) }}</div>
@endif

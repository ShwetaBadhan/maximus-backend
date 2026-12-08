<style>
    /* Pagination Container */
    .pf-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        padding: 1rem 0;
        margin-top: 1rem;
    }

    .pf-pagination-info {
        font-size: .84rem;
        color: var(--f-muted);
        font-weight: 500;
    }

    /* Override Bootstrap Pagination to match .pf theme */
    .pf .pagination {
        display: flex;
        gap: .4rem;
        list-style: none;
        padding: 0;
        margin: 0;
        flex-wrap: wrap;
    }

    .pf .page-item .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.2rem;
        height: 2.2rem;
        padding: 0 .6rem;
        border: 1px solid var(--f-line);
        border-radius: .5rem;
        background: #fff;
        font-size: .84rem;
        font-weight: 600;
        color: var(--f-text);
        text-decoration: none;
        transition: background-color .15s, border-color .15s, color .15s;
    }

    .pf .page-item .page-link:hover:not(.disabled) {
        background: var(--f-soft);
        border-color: #d3dbe6;
        color: var(--f-ink);
    }

    .pf .page-item.active .page-link {
        background: var(--f-blue);
        border-color: var(--f-blue);
        color: #fff;
        box-shadow: 0 2px 4px rgba(29, 78, 216, .2);
    }

    .pf .page-item.disabled .page-link {
        opacity: .5;
        cursor: not-allowed;
        background: var(--f-soft);
        color: var(--f-muted);
    }

    /* Focus state for accessibility */
    .pf .page-item .page-link:focus-visible {
        outline: 3px solid rgba(29, 78, 216, .35);
        outline-offset: 2px;
    }

    @media (prefers-reduced-motion: reduce) {
        .pf .page-item .page-link { transition: none; }
    }
</style>

@if ($paginator->hasPages())
    <div class="pf-pagination">
        <div class="pf-pagination-info">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }} results
        </div>
        <nav aria-label="Pagination">
            {{ $paginator->links('pagination::bootstrap-5') }}
        </nav>
    </div>
@elseif ($paginator->total() > 0)
    <div class="pf-pagination">
        <div class="pf-pagination-info">
            Showing {{ $paginator->total() }} {{ \Illuminate\Support\Str::plural('record', $paginator->total()) }}
        </div>
    </div>
@endif
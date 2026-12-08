<style>
    .pf-alert {
        display: flex;
        align-items: flex-start;
        gap: .85rem;
        padding: 1rem 1.1rem;
        border-radius: .8rem;
        border: 1px solid;
        margin-bottom: 1rem;
        font-size: .9rem;
        line-height: 1.5;
        animation: pf-alert-in .2s ease-out;
    }

    @keyframes pf-alert-in {
        from { opacity: 0; transform: translateY(-6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .pf-alert-icon {
        flex: none;
        width: 1.8rem;
        height: 1.8rem;
        display: grid;
        place-items: center;
        border-radius: .5rem;
        font-size: 1rem;
    }

    .pf-alert-body {
        flex: 1;
        min-width: 0;
    }

    .pf-alert-title {
        font-weight: 700;
        font-size: .88rem;
        margin-bottom: .25rem;
    }

    .pf-alert ul {
        margin: .4rem 0 0;
        padding-left: 1.2rem;
        font-size: .86rem;
    }

    .pf-alert ul li {
        margin-bottom: .2rem;
    }

    .pf-alert-close {
        flex: none;
        width: 1.8rem;
        height: 1.8rem;
        display: grid;
        place-items: center;
        border: 0;
        background: transparent;
        border-radius: .5rem;
        cursor: pointer;
        color: inherit;
        opacity: .6;
        transition: opacity .15s, background-color .15s;
        font-size: 1.1rem;
    }

    .pf-alert-close:hover {
        opacity: 1;
        background-color: rgba(0, 0, 0, .06);
    }

    /* Success */
    .pf-alert-success {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }
    .pf-alert-success .pf-alert-icon {
        background: #dcfce7;
        color: #16a34a;
    }

    /* Error */
    .pf-alert-error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }
    .pf-alert-error .pf-alert-icon {
        background: #fee2e2;
        color: #dc2626;
    }

    /* Warning */
    .pf-alert-warning {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }
    .pf-alert-warning .pf-alert-icon {
        background: #fef3c7;
        color: #d97706;
    }

    /* Info */
    .pf-alert-info {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1e40af;
    }
    .pf-alert-info .pf-alert-icon {
        background: #dbeafe;
        color: #2563eb;
    }

    @media (prefers-reduced-motion: reduce) {
        .pf-alert { animation: none; }
    }
</style>

@if (session('status') || session('success'))
    <div class="pf-alert pf-alert-success" role="alert">
        <span class="pf-alert-icon"><i class="bi bi-check-circle-fill"></i></span>
        <div class="pf-alert-body">
            <div class="pf-alert-title">Success</div>
            <div>{{ session('status') ?? session('success') }}</div>
        </div>
        <button type="button" class="pf-alert-close" aria-label="Close" onclick="this.closest('.pf-alert').remove()">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
@endif

@if (session('error'))
    <div class="pf-alert pf-alert-error" role="alert">
        <span class="pf-alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
        <div class="pf-alert-body">
            <div class="pf-alert-title">Something went wrong</div>
            <div>{{ session('error') }}</div>
        </div>
        <button type="button" class="pf-alert-close" aria-label="Close" onclick="this.closest('.pf-alert').remove()">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
@endif

@if (isset($errors) && $errors->any())
    <div class="pf-alert pf-alert-error" role="alert">
        <span class="pf-alert-icon"><i class="bi bi-exclamation-octagon-fill"></i></span>
        <div class="pf-alert-body">
            <div class="pf-alert-title">Please fix the following issues</div>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="pf-alert-close" aria-label="Close" onclick="this.closest('.pf-alert').remove()">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
@endif
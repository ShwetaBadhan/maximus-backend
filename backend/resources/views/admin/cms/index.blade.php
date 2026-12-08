@extends('admin.layouts.master')

@section('title', 'CMS')
@section('heading', 'CMS')
@section('subheading', 'Manage website content')

@section('content')
    <style>
        .pf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-green: #65a30d;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
        }

        .pf a { text-decoration: none; }

        .pf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .pf .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* ---------- Nav Tabs ---------- */
        .pf .nav-tabs { display: flex; flex-wrap: wrap; gap: .35rem; padding: .5rem; background: var(--f-soft); border: 1px solid var(--f-line); border-radius: .8rem; margin-bottom: 1.5rem; }
        .pf .nav-tab { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1rem; border-radius: .6rem; font-size: .86rem; font-weight: 600; color: var(--f-muted); transition: background-color .15s, color .15s; }
        .pf .nav-tab:hover { background: #fff; color: var(--f-ink); }
        .pf .nav-tab.active { background: #fff; color: var(--f-blue); box-shadow: 0 1px 2px rgba(15, 23, 42, .06); }
        .pf .nav-tab .bi { font-size: .95rem; }

        /* ---------- Stats ---------- */
        .pf .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .pf .stat { display: flex; align-items: center; gap: 1rem; padding: 1.1rem 1.2rem; background: #fff; border: 1px solid var(--f-line); border-radius: .85rem; transition: border-color .15s, box-shadow .15s, transform .15s; }
        .pf .stat:hover { border-color: #cdd7ea; box-shadow: 0 6px 18px -12px rgba(29, 78, 216, .25); transform: translateY(-1px); }
        .pf .stat-icon { flex: none; width: 2.8rem; height: 2.8rem; display: grid; place-items: center; border-radius: .7rem; background: #e3ebff; color: var(--f-blue); font-size: 1.2rem; }
        .pf .stat-body { flex: 1; min-width: 0; }
        .pf .stat-label { font-size: .78rem; font-weight: 600; color: var(--f-muted); text-transform: uppercase; letter-spacing: .03em; }
        .pf .stat-value { font-size: 1.4rem; font-weight: 800; color: var(--f-ink); letter-spacing: -.02em; line-height: 1.2; margin-top: .15rem; }
        .pf .stat-arrow { flex: none; color: #cbd5e1; transition: color .15s, transform .15s; }
        .pf .stat:hover .stat-arrow { color: var(--f-blue); transform: translateX(2px); }

        /* ---------- Content Grid ---------- */
        .pf .content-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
        .pf .content-card { position: relative; display: block; padding: 1.3rem; background: #fff; border: 1px solid var(--f-line); border-radius: .85rem; transition: border-color .15s, box-shadow .15s, transform .15s; }
        .pf .content-card:hover { border-color: #b7c9f5; box-shadow: 0 10px 28px -18px rgba(29, 78, 216, .35); transform: translateY(-2px); }
        .pf .content-card-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: .85rem; }
        .pf .content-card-icon { flex: none; width: 2.6rem; height: 2.6rem; display: grid; place-items: center; border-radius: .7rem; background: #e3ebff; color: var(--f-blue); font-size: 1.15rem; }
        .pf .count-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .6rem; border-radius: .5rem; background: var(--f-soft); border: 1px solid var(--f-line); font-size: .76rem; font-weight: 700; color: var(--f-ink); font-variant-numeric: tabular-nums; }
        .pf .content-card-title { font-size: .98rem; font-weight: 700; color: var(--f-ink); margin-bottom: .3rem; }
        .pf .content-card-desc { font-size: .84rem; color: var(--f-muted); line-height: 1.5; }
        .pf .content-card-foot { display: flex; align-items: center; gap: .35rem; margin-top: .9rem; padding-top: .9rem; border-top: 1px dashed #eef1f6; font-size: .8rem; font-weight: 600; color: var(--f-blue); }
        .pf .content-card:hover .content-card-foot { color: var(--f-blue-dark); }

        .pf .back:focus-visible,
        .pf .nav-tab:focus-visible,
        .pf .content-card:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.dashboard') }}"><i class="bi bi-arrow-left"></i> Back to dashboard</a>

        {{-- =================== Nav Tabs =================== --}}
        <nav class="nav-tabs" aria-label="CMS sections">
            <a class="nav-tab active" href="{{ route('admin.cms.index') }}"><i class="bi bi-grid"></i> Overview</a>
            @foreach ($sections as $key => $meta)
                <a class="nav-tab" href="{{ route('admin.cms.section', $key) }}">
                    <i class="bi {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- =================== Stats =================== --}}
        <div class="stats">
            @foreach ($sections as $key => $meta)
                <a class="stat" href="{{ route('admin.cms.section', $key) }}">
                    <span class="stat-icon"><i class="bi {{ $meta['icon'] }}"></i></span>
                    <div class="stat-body">
                        <div class="stat-label">{{ $meta['label'] }}</div>
                        <div class="stat-value">{{ $counts[$key] }}</div>
                    </div>
                    <i class="bi bi-arrow-right stat-arrow"></i>
                </a>
            @endforeach
        </div>

        {{-- =================== Content Areas =================== --}}
        <section class="panel">
            <header class="panel-head">
                <span class="panel-icon"><i class="bi bi-layout-text-window"></i></span>
                <div>
                    <h2 class="panel-title">Content areas</h2>
                    <p class="panel-sub">Select an area to manage its content</p>
                </div>
            </header>

            <div class="panel-body">
                <div class="content-grid">
                    @foreach ($sections as $key => $meta)
                        <a class="content-card" href="{{ route('admin.cms.section', $key) }}">
                            <div class="content-card-top">
                                <span class="content-card-icon"><i class="bi {{ $meta['icon'] }}"></i></span>
                                <span class="count-chip"><i class="bi bi-stack"></i> {{ $counts[$key] }}</span>
                            </div>
                            <div class="content-card-title">{{ $meta['label'] }}</div>
                            <div class="content-card-desc">{{ $meta['description'] }}</div>
                            <div class="content-card-foot">
                                <span>Manage content</span>
                                <i class="bi bi-arrow-right"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
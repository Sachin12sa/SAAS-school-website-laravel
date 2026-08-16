{{--
    One palette for every examination screen, in both themes.

    Twenty-one of the module's twenty-four screens had hardcoded light colours
    — #fff cards, #f8fafc table headers, #e2e8f0 borders — and no dark-mode
    rules at all. In dark mode they rendered as bright panels with near-black
    text on a dark page, or worse, invisible text where a class had been
    renamed and fell back to the body colour.

    Fixing that screen by screen means twenty-one sets of `html.dark` overrides
    that drift the first time anybody adds a card. So the colours are tokens
    defined once here and redefined once for dark, and the screens use the
    tokens. A new screen inherits both themes by writing var(--as-card) instead
    of #fff, and cannot get it wrong by omission.

    Loaded from the layout for every page: custom properties nobody references
    cost nothing, and a per-screen include is one more thing to forget.
--}}
<style>
    :root {
        /* Surfaces */
        --as-page:      #f7f8f6;
        --as-card:      #ffffff;
        --as-sunken:    #f8fafc;   /* table headers, stat tiles, inset rows */
        --as-border:    #e2e8f0;
        --as-border-soft:#eef2f7;
        /* Dividers and rules, where faint IS the point. */
        --as-rule:      #e2e8f0;

        /* Type */
        --as-text:      #1e293b;
        --as-sub:       #64748b;
        /* These two carry TEXT on these screens — empty-state lines, the meta
           row under a title — so they are set to be read, not merely to
           recede. #cbd5e1 came in from the old hardcoded values and sits at
           about 1.5:1 on white, which is invisible rather than subtle.

           No UI wording is quoted in these comments on purpose: this partial
           ships to the browser on every page, so a quoted label would appear
           in the page source of screens that never render it. */
        --as-muted:     #6b7280;
        --as-faint:     #94a3b8;

        /* Meaning. Deliberately the same hues the rest of the school uses —
           a pass is the same green on a marksheet as on an attendance sheet. */
        --as-pass:      #16a34a;
        --as-fail:      #dc2626;
        --as-warn:      #d97706;
        --as-info:      #2563eb;

        --as-pass-bg:   rgba(22,163,74,.13);
        --as-fail-bg:   rgba(220,38,38,.13);
        --as-warn-bg:   rgba(217,119,6,.14);
        --as-info-bg:   rgba(37,99,235,.12);
    }

    html.dark {
        --as-page:      #0f1720;
        --as-card:      #16263b;
        --as-sunken:    #16263b;
        --as-border:    rgba(255,255,255,.10);
        --as-border-soft:rgba(255,255,255,.07);
        --as-rule:      rgba(255,255,255,.10);

        --as-text:      rgba(255,255,255,.88);
        --as-sub:       rgba(255,255,255,.70);
        --as-muted:     rgba(255,255,255,.58);
        --as-faint:     rgba(255,255,255,.44);

        /* Lifted, not the same hue: the light-mode greens and reds are tuned
           for white behind them and read as muddy on a dark panel. */
        --as-pass:      #34d399;
        --as-fail:      #f87171;
        --as-warn:      #fbbf24;
        --as-info:      #60a5fa;

        --as-pass-bg:   rgba(52,211,153,.16);
        --as-fail-bg:   rgba(248,113,113,.16);
        --as-warn-bg:   rgba(251,191,36,.16);
        --as-info-bg:   rgba(96,165,250,.16);
    }

    /* ── Shared furniture ──────────────────────────────────────────────────
       Every exam screen builds the same four things: a card, a table, a stat
       tile and a chip. Defining them once is what stops the twenty-fourth
       screen looking like a different product. */
    .as-card {
        background: var(--as-card);
        border: 1px solid var(--as-border);
        border-radius: 10px;
        color: var(--as-text);
    }

    .as-table thead th {
        background: var(--as-sunken);
        color: var(--as-sub);
        font-size: .7rem;
        letter-spacing: .03em;
        text-transform: uppercase;
        border-bottom: 1px solid var(--as-border);
    }
    .as-table td, .as-table th { color: var(--as-text); }
    .as-table tbody tr + tr td { border-top: 1px solid var(--as-border-soft); }

    .as-stat {
        background: var(--as-sunken);
        border: 1px solid var(--as-border-soft);
        border-radius: 10px;
        padding: .55rem .7rem;
        flex: 1;
        min-width: 120px;
    }
    .as-stat .k {
        font-size: .62rem; text-transform: uppercase; letter-spacing: .04em;
        color: var(--as-muted); font-weight: 700;
    }
    .as-stat .v {
        font-size: 1.15rem; font-weight: 800;
        font-variant-numeric: tabular-nums; color: var(--as-text);
    }

    .as-meta  { font-size: .72rem; color: var(--as-muted); }
    .as-sub   { color: var(--as-sub); }
    .as-faint { color: var(--as-faint); }

    .as-chip {
        display: inline-flex; align-items: center; gap: .25rem;
        font-size: .62rem; font-weight: 700; letter-spacing: .02em;
        padding: .12rem .45rem; border-radius: 999px;
        background: var(--as-info-bg); color: var(--as-info);
    }
    .as-chip.is-pass { background: var(--as-pass-bg); color: var(--as-pass); }
    .as-chip.is-fail { background: var(--as-fail-bg); color: var(--as-fail); }
    .as-chip.is-warn { background: var(--as-warn-bg); color: var(--as-warn); }

    /* ── Phones ────────────────────────────────────────────────────────────
       The exam screens are tables, and they stay tables: entering and reading
       marks means comparing down a column, which stacked cards destroy. They
       scroll sideways instead, with the identifying column pinned so you never
       lose track of whose row you are in. */
    @media (max-width: 767.98px) {
        .as-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        .as-stick {
            position: sticky; left: 0; z-index: 3;
            background: var(--as-card);
            box-shadow: 1px 0 0 var(--as-border);
        }
        .as-table thead th.as-stick { z-index: 5; background: var(--as-sunken); }

        .as-stat { flex: 1 1 calc(50% - .4rem); min-width: 0; padding: .45rem .55rem; }
        .as-stat .v { font-size: 1rem; }

        /* 16px or larger: below that iOS zooms the page on focus and strands
           the user mid-table. */
        .as-table input[type="number"],
        .as-table input[type="text"],
        .as-table select { font-size: 16px !important; }

        /* A filter bar of four controls is a column on a phone, not a row. */
        .as-filters > * { flex: 1 1 100% !important; }

        /* Page headers lose their decorative icon block before they lose their
           title. */
        .as-page-icon { display: none !important; }
    }

    @media print {
        .no-print { display: none !important; }
        .as-card  { border: none; }
    }
</style>

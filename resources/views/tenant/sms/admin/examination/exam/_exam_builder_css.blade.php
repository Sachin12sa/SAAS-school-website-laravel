<style>
/* ── Exam Builder — Light + Dark adaptive ───────────────────────────────── */
:root {
    --exam-card-bg:       #fff;
    --exam-card-border:   #e9ecef;
    --exam-type-bg:       #f8f9fa;
    --exam-type-hover:    #f0f4ff;
    --exam-type-sel-bg:   #4f46e5;
    --exam-type-sel-txt:  #fff;
    --exam-gs-bg:         #f8f9fa;
    --exam-gs-sel:        #0d6efd;
    --exam-weight-bg:     rgba(79,70,229,.06);
    --exam-weight-border: rgba(79,70,229,.2);
    --exam-section-head:  #6f42c1;
}
html.dark {
    --exam-card-bg:       #1e2230;
    --exam-card-border:   rgba(255,255,255,.08);
    --exam-type-bg:       rgba(255,255,255,.04);
    --exam-type-hover:    rgba(79,70,229,.15);
    --exam-type-sel-bg:   #4f46e5;
    --exam-type-sel-txt:  #fff;
    --exam-gs-bg:         rgba(255,255,255,.04);
    --exam-gs-sel:        #3b82f6;
    --exam-weight-bg:     rgba(79,70,229,.1);
    --exam-weight-border: rgba(79,70,229,.3);
}

.exam-section { background:var(--exam-card-bg);border:1px solid var(--exam-card-border);border-radius:16px;padding:1.5rem;margin-bottom:1.25rem; }
.exam-section-title { font-size:.72rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--exam-section-head);margin-bottom:1rem;display:flex;align-items:center;gap:.5rem; }

/* Type cards */
.exam-type-grid { display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem; }
@media(max-width:768px){ .exam-type-grid{grid-template-columns:repeat(2,1fr);} }
.exam-type-card { border:2px solid var(--exam-card-border);background:var(--exam-type-bg);border-radius:12px;padding:.9rem .75rem;cursor:pointer;text-align:center;transition:all .18s;user-select:none; }
.exam-type-card:hover { background:var(--exam-type-hover);border-color:#4f46e5; }
.exam-type-card.selected { background:var(--exam-type-sel-bg);border-color:var(--exam-type-sel-bg);color:var(--exam-type-sel-txt);box-shadow:0 4px 14px rgba(79,70,229,.35); }
.exam-type-card.selected .exam-type-icon,
.exam-type-card.selected .exam-type-label,
.exam-type-card.selected .exam-type-desc { color:var(--exam-type-sel-txt) !important; }
.exam-type-icon  { font-size:1.5rem;margin-bottom:.35rem;display:block;color:#6f42c1; }
.exam-type-label { font-size:.8rem;font-weight:700;display:block; }
.exam-type-desc  { font-size:.65rem;color:#6c757d;margin-top:.15rem;display:block;line-height:1.3; }

/* Grading pills */
.grading-pills { display:flex;flex-wrap:wrap;gap:.5rem; }
.grading-pill { border:2px solid var(--exam-card-border);background:var(--exam-gs-bg);border-radius:30px;padding:.4rem 1rem;font-size:.78rem;font-weight:600;cursor:pointer;transition:all .15s;display:flex;align-items:center;gap:.4rem; }
.grading-pill:hover { border-color:#0d6efd;color:#0d6efd; }
.grading-pill.selected { background:var(--exam-gs-sel);border-color:var(--exam-gs-sel);color:#fff !important; }

/* Scope pills */
.scope-pills { display:flex;gap:.5rem;flex-wrap:wrap; }
.scope-pill { border:2px solid var(--exam-card-border);background:var(--exam-gs-bg);border-radius:8px;padding:.45rem 1.1rem;font-size:.8rem;font-weight:600;cursor:pointer;transition:all .15s; }
.scope-pill.selected { background:#198754;border-color:#198754;color:#fff; }

/* Weightage builder */
.weightage-builder { background:var(--exam-weight-bg);border:1px dashed var(--exam-weight-border);border-radius:12px;padding:1rem; }
.wt-row { display:grid;grid-template-columns:1fr 110px 36px;gap:.5rem;align-items:center;margin-bottom:.5rem; }
.wt-total { font-size:.78rem;font-weight:700;text-align:right;margin-top:.5rem; }
.wt-total.ok   { color:#198754; }
.wt-total.warn { color:#dc3545; }
</style>

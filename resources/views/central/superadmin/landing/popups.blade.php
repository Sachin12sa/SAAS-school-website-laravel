@extends('central.superadmin.layouts.app')
@section('heading', 'Popup Banner')
@section('subheading', 'Offer & notice popups on the public landing page — one active at a time')
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
.pp-input,.pp-text{width:100%;background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8;border-radius:8px;padding:10px 12px;font-size:13px}
.pp-text{min-height:84px}
.pp-label{display:block;font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.12em;color:#A7A59D;margin-bottom:7px}
.pp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.pp-help{font-size:12px;color:#A7A59D;line-height:1.6}
.pp-btn{padding:9px 15px;border-radius:8px;font-size:12px;font-weight:700;border:0;cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none}
.pp-save{background:#1D9E75;color:#F1EFE8}.pp-save:hover{background:#188a66}
.pp-danger{background:rgba(248,113,113,.12);color:#f87171}.pp-danger:hover{background:rgba(248,113,113,.2)}
.pp-muted{background:rgba(230,241,251,.08);color:#E6F1FB}.pp-muted:hover{background:rgba(230,241,251,.14)}
.pp-card{background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:14px;padding:18px;margin-bottom:16px}
.pp-card.live{border-color:rgba(29,158,117,.55);box-shadow:0 0 0 1px rgba(29,158,117,.25)}
.pp-head{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.pp-name{font-weight:800;font-size:15px;color:#F1EFE8}
.pp-badge{font-size:9px;padding:3px 8px;border-radius:999px;text-transform:uppercase;letter-spacing:.07em;font-weight:800}
.pp-badge.on{background:rgba(29,158,117,.2);color:#5fe3b0}
.pp-badge.off{background:rgba(241,239,232,.08);color:#A7A59D}
.pp-badge.img{background:rgba(24,95,165,.18);color:#8fc3ee}
.pp-badge.sched{background:rgba(245,166,35,.15);color:#f0b95c}
.pp-meta{font-size:11px;color:#A7A59D;margin-left:auto}
.pp-thumb{width:110px;height:66px;border-radius:8px;object-fit:cover;border:1px solid rgba(241,239,232,.12);flex:0 0 auto}
.pp-thumb-empty{width:110px;height:66px;border-radius:8px;border:1px dashed rgba(241,239,232,.2);display:grid;place-items:center;color:#A7A59D;font-size:10px;text-align:center;flex:0 0 auto}
.pp-body{display:none;margin-top:16px;border-top:1px solid rgba(241,239,232,.08);padding-top:16px}
.pp-card.open .pp-body{display:block}
.pp-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.pp-file{font-size:12px;color:#E6F1FB}
.pp-file::file-selector-button{background:rgba(230,241,251,.08);color:#E6F1FB;border:0;border-radius:7px;padding:8px 12px;font-size:12px;font-weight:700;cursor:pointer;margin-right:10px}
.pp-check{display:flex;align-items:center;gap:9px;padding:11px 12px;border:1px solid rgba(241,239,232,.12);border-radius:10px;background:#1D1D1B;cursor:pointer;font-size:13px;color:#E6F1FB}
.pp-new{background:#262723;border:1px dashed rgba(241,239,232,.22);border-radius:14px;padding:18px;margin-bottom:24px}
@media(max-width:800px){.pp-grid{grid-template-columns:1fr}}

/* ── Live preview — a faithful, scaled replica of the landing popup ── */
.ppv-stage{display:flex;align-items:center;justify-content:center;padding:34px 20px;border-radius:12px;background:rgba(8,14,10,.62) url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40"><rect width="40" height="40" fill="%23303530"/><rect width="20" height="20" fill="%23272b27"/><rect x="20" y="20" width="20" height="20" fill="%23272b27"/></svg>');min-height:230px}
.ppv-pop{position:relative;max-width:400px;width:100%}
.ppv-close{position:absolute;top:-13px;right:-13px;z-index:5;width:32px;height:32px;border-radius:50%;background:#fff;color:#1E2521;font-size:13px;display:grid;place-items:center;box-shadow:0 8px 24px rgba(0,0,0,.35)}
.ppv-imgwrap{border-radius:14px;overflow:hidden;box-shadow:0 22px 60px rgba(0,0,0,.42);background:#fff}
.ppv-img{display:block;width:100%;max-height:300px;object-fit:contain;background:#fff}
.ppv-imgfoot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 15px;background:#FFF8EE;border-top:4px solid #F5A623}
.ppv-imgfoot b{font-size:13.5px;color:#2D6A4F;line-height:1.3}
.ppv-card{position:relative;background:#FFF8EE;border-radius:17px;padding:40px 26px 24px;text-align:center;box-shadow:0 22px 60px rgba(0,0,0,.42);overflow:hidden}
.ppv-card::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.5;background:radial-gradient(circle at 12% 22%,rgba(245,166,35,.38) 0 3px,transparent 4px),radial-gradient(circle at 88% 16%,rgba(45,106,79,.3) 0 4px,transparent 5px),radial-gradient(circle at 7% 82%,rgba(45,106,79,.26) 0 3px,transparent 4px),radial-gradient(circle at 93% 78%,rgba(245,166,35,.34) 0 5px,transparent 6px)}
.ppv-card::after{content:'';position:absolute;left:0;right:0;top:0;height:6px;background:linear-gradient(90deg,#2D6A4F,#F5A623)}
.ppv-card>*{position:relative;z-index:2}
.ppv-spark{position:absolute;top:-1px;left:50%;transform:translateX(-50%);z-index:4;width:48px;height:48px;border-radius:0 0 999px 999px;background:linear-gradient(150deg,#F5A623,#c47a00);display:grid;place-items:center;color:#fff;font-size:19px;box-shadow:0 10px 26px -8px rgba(245,166,35,.7)}
.ppv-badge{display:inline-block;font-size:9.5px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#2D6A4F;background:rgba(245,166,35,.18);border:1px dashed rgba(45,106,79,.35);border-radius:999px;padding:5px 12px;margin:10px 0 12px}
.ppv-card h3{font-size:21px;line-height:1.14;letter-spacing:-.02em;color:#2D6A4F;margin:8px 0 9px;font-weight:900}
.ppv-card p{font-size:12.5px;line-height:1.65;color:#66705F;margin:0 auto 16px;max-width:42ch;white-space:pre-line}
.ppv-cta{display:inline-flex;align-items:center;gap:7px;background:#2D6A4F;color:#fff;font-weight:800;font-size:12px;border-radius:999px;padding:10px 22px;box-shadow:0 12px 28px -10px rgba(45,106,79,.75)}
.ppv-cta.sm{padding:8px 15px;font-size:11px;flex:0 0 auto}
.ppv-later{display:block;margin:11px auto 0;font-size:10.5px;font-weight:700;color:#66705F;text-decoration:underline;text-underline-offset:3px}
</style>

@if(session('success'))
    <div style="background:rgba(29,158,117,.14);border:1px solid rgba(29,158,117,.4);color:#5fe3b0;border-radius:10px;padding:12px 16px;font-size:13px;margin-bottom:16px">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div style="background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.4);color:#f87171;border-radius:10px;padding:12px 16px;font-size:13px;margin-bottom:16px">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ $errors->first() }}
    </div>
@endif

{{-- ── Create new popup ─────────────────────────────────────────────── --}}
<div class="pp-new">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:pointer" onclick="this.parentElement.classList.toggle('open');document.getElementById('newForm').style.display=this.parentElement.classList.contains('open')?'block':'none'">
        <div>
            <div class="pp-name"><i class="bi bi-plus-circle"></i> New popup</div>
            <div class="pp-help">Upload just a photo for an image popup, or write a heading &amp; message for a text card. Add both — the image wins.</div>
        </div>
        <span class="pp-btn pp-muted">Open form</span>
    </div>
    <div id="newForm" style="display:none;margin-top:16px">
        <form method="POST" action="{{ route('superadmin.landing.popups.store') }}" enctype="multipart/form-data">
            @csrf
            @include('central.superadmin.landing._popup_fields', ['popup' => null])
            <div style="margin-top:16px">
                <button type="submit" class="pp-btn pp-save"><i class="bi bi-plus-lg"></i> Create popup</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Existing popups ──────────────────────────────────────────────── --}}
@forelse($popups as $popup)
    @php
        $now = now();
        $scheduled = $popup->starts_at && $popup->starts_at->isFuture();
        $expired = $popup->ends_at && $popup->ends_at->isPast();
        $liveNow = $popup->is_active && ! $scheduled && ! $expired;
    @endphp
    <div class="pp-card {{ $liveNow ? 'live' : '' }}" id="popup-{{ $popup->id }}">
        <div class="pp-head">
            @if($popup->imageUrl())
                <img src="{{ $popup->imageUrl() }}" alt="" class="pp-thumb">
            @else
                <div class="pp-thumb-empty"><span><i class="bi bi-card-text" style="font-size:16px"></i><br>Text card</span></div>
            @endif
            <div>
                <div class="pp-name">{{ $popup->name }}</div>
                <div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap">
                    @if($liveNow)<span class="pp-badge on">● Live now</span>
                    @elseif($popup->is_active && $scheduled)<span class="pp-badge sched">Scheduled — {{ $popup->starts_at->format('M j, H:i') }}</span>
                    @elseif($popup->is_active && $expired)<span class="pp-badge off">Expired {{ $popup->ends_at->format('M j') }}</span>
                    @else<span class="pp-badge off">Disabled</span>@endif
                    <span class="pp-badge img">{{ $popup->image_path ? 'Image popup' : 'Text card' }}</span>
                    @if($popup->frequency_hours > 0)<span class="pp-badge off">Every {{ $popup->frequency_hours }}h per visitor</span>
                    @else<span class="pp-badge off">Every visit</span>@endif
                </div>
            </div>
            <span class="pp-meta">Updated {{ $popup->updated_at->diffForHumans() }}</span>
        </div>
        <div class="pp-actions" style="margin-top:14px">
            <form method="POST" action="{{ route('superadmin.landing.popups.toggle', $popup) }}">
                @csrf @method('PATCH')
                <button type="submit" class="pp-btn {{ $popup->is_active ? 'pp-muted' : 'pp-save' }}">
                    <i class="bi {{ $popup->is_active ? 'bi-pause-fill' : 'bi-broadcast' }}"></i>
                    {{ $popup->is_active ? 'Disable' : 'Enable' }}
                </button>
            </form>
            <button type="button" class="pp-btn pp-muted" onclick="document.getElementById('popup-{{ $popup->id }}').classList.toggle('open')">
                <i class="bi bi-pencil"></i> Edit
            </button>
            <a class="pp-btn pp-muted" href="{{ route('landing') }}?preview_popup={{ $popup->id }}" target="_blank" rel="noopener">
                <i class="bi bi-eye"></i> Preview
            </a>
            <form method="POST" action="{{ route('superadmin.landing.popups.destroy', $popup) }}"
                  onsubmit="return confirm('Delete this popup? This cannot be undone.')">
                @csrf @method('DELETE')
                <button type="submit" class="pp-btn pp-danger"><i class="bi bi-trash"></i> Delete</button>
            </form>
        </div>
        <div class="pp-body">
            <form method="POST" action="{{ route('superadmin.landing.popups.update', $popup) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                @include('central.superadmin.landing._popup_fields', ['popup' => $popup])
                <div style="margin-top:16px;display:flex;gap:8px">
                    <button type="submit" class="pp-btn pp-save"><i class="bi bi-check-lg"></i> Save changes</button>
                </div>
            </form>
        </div>
    </div>
@empty
    <div class="pp-help" style="text-align:center;padding:30px 0">No popups yet — create the first one above. A festival offer image or an admission-open notice are the classics.</div>
@endforelse

<script>
// ── Live preview: mirror the form fields into the popup replica ─────────
document.querySelectorAll('[data-ppv]').forEach(function (root) {
    const form = root.closest('form');
    if (!form) return;
    const f = n => form.querySelector('[name="' + n + '"]');
    const imgWrap = root.querySelector('.ppv-imgwrap');
    const imgEl = root.querySelector('.ppv-img');
    const imgFoot = root.querySelector('.ppv-imgfoot');
    const imgHead = root.querySelector('[data-ppv-imghead]');
    const imgCta = root.querySelector('[data-ppv-imgcta]');
    const card = root.querySelector('.ppv-card');
    const badge = root.querySelector('[data-ppv-badge]');
    const heading = root.querySelector('[data-ppv-heading]');
    const body = root.querySelector('[data-ppv-body]');
    const cta = root.querySelector('[data-ppv-cta]');
    let objectUrl = null;

    function currentImage() {
        const file = f('image')?.files?.[0];
        if (file) {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            return objectUrl;
        }
        if (f('remove_image')?.checked) return '';
        return root.dataset.image || '';
    }

    function render() {
        const v = n => (f(n)?.value || '').trim();
        const img = currentImage();
        const hasCtaBtn = v('cta_label') && v('cta_url');

        if (img) {
            imgWrap.hidden = false; card.style.display = 'none';
            imgEl.src = img;
            const foot = v('heading') || v('badge') || hasCtaBtn;
            imgFoot.hidden = !foot;
            imgHead.textContent = v('heading') || v('badge');
            imgCta.hidden = !hasCtaBtn;
            imgCta.textContent = v('cta_label');
        } else {
            imgWrap.hidden = true; card.style.display = '';
            badge.hidden = !v('badge'); badge.textContent = v('badge');
            heading.textContent = v('heading') || 'Your heading appears here';
            heading.style.opacity = v('heading') ? 1 : .45;
            body.hidden = !v('body'); body.textContent = v('body');
            cta.hidden = !hasCtaBtn; cta.textContent = v('cta_label');
        }
    }

    ['badge', 'heading', 'body', 'cta_label', 'cta_url'].forEach(n => f(n)?.addEventListener('input', render));
    f('image')?.addEventListener('change', render);
    f('remove_image')?.addEventListener('change', render);
    render();
});
</script>
@endsection

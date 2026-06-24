@extends('tenant.sms.layouts.app')

@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .cms-dashboard { padding: 20px; }
    .cms-hero {
        align-items: center;
        background: linear-gradient(135deg, rgba(229,57,53,.18), rgba(255,255,255,.04));
        border: 1px solid var(--border);
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        margin-bottom: 16px;
        padding: 18px;
    }
    .cms-hero h3 { color: var(--text); font-size: 20px; font-weight: 700; margin: 0; }
    .cms-hero p { color: var(--text-muted); margin: 4px 0 0; }
    .cms-stats {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin-bottom: 16px;
    }
    .cms-stat {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 7px;
        display: flex;
        gap: 12px;
        padding: 14px;
    }
    .cms-stat i {
        align-items: center;
        background: rgba(229,57,53,.14);
        border-radius: 6px;
        color: var(--red-light);
        display: inline-flex;
        height: 38px;
        justify-content: center;
        width: 38px;
    }
    .cms-stat span { color: var(--text-muted); display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    .cms-stat strong { color: var(--text); display: block; font-size: 18px; margin-top: 2px; }
    .cms-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 7px;
        overflow: hidden;
    }
    .cms-panel-head {
        align-items: center;
        border-bottom: 1px solid var(--border);
        color: var(--text);
        display: flex;
        font-weight: 700;
        gap: 8px;
        padding: 12px 14px;
    }
    .cms-panel-body { padding: 16px; }
    .cms-table { margin: 0; }
    .cms-table th { color: var(--text-muted); font-size: 11px; text-transform: uppercase; }
    .cms-table td { color: var(--text); vertical-align: middle; }
    @media (max-width: 992px) { .cms-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .cms-stats { grid-template-columns: 1fr; } .cms-hero { align-items: flex-start; flex-direction: column; } }
</style>
@endsection

@section('content')
<div class="cms-dashboard">
    <x-alert />
    <div class="cms-hero">
        <div>
            <h3>Frontend CMS Dashboard</h3>
            <p>{{ $settings['cms_title'] ?? tenant('name') }} website content, publishing health, media, and page setup.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="{{ route('admin.frontend.load-demo') }}" class="m-0"
                  onsubmit="return confirm('Load demo content into every website section? Your existing content is kept — this only fills empty sections, and everything stays editable.');">
                @csrf
                <button type="submit" class="btn btn-success"><i class="fas fa-wand-magic-sparkles me-1"></i>Load Demo Website</button>
            </form>
            <a href="{{ route('admin.frontend.setting.index') }}" class="btn btn-danger"><i class="fas fa-gear me-1"></i>Settings</a>
        </div>
    </div>

    <div class="cms-stats">
        <div class="cms-stat"><i class="fas fa-file-lines"></i><div><span>Pages</span><strong>{{ number_format($stats['pages']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-bars"></i><div><span>Menus</span><strong>{{ number_format($stats['publishedMenus']) }}/{{ number_format($stats['menus']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-images"></i><div><span>Gallery Images</span><strong>{{ number_format($stats['galleryImages']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-newspaper"></i><div><span>Published News</span><strong>{{ number_format($stats['publishedNews']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-bolt"></i><div><span>Features</span><strong>{{ number_format($stats['features']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-concierge-bell"></i><div><span>Services</span><strong>{{ number_format($stats['services']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-circle-question"></i><div><span>FAQs</span><strong>{{ number_format($stats['faqs']) }}</strong></div></div>
        <div class="cms-stat"><i class="fas fa-star"></i><div><span>Testimonials</span><strong>{{ number_format($stats['testimonials']) }}</strong></div></div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="cms-panel">
                <div class="cms-panel-head"><i class="fas fa-chart-column" style="color:var(--red-light);"></i>Content Mix</div>
                <div class="cms-panel-body"><canvas id="cmsContentChart" height="120"></canvas></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="cms-panel">
                <div class="cms-panel-head"><i class="fas fa-chart-pie" style="color:var(--red-light);"></i>Publishing Status</div>
                <div class="cms-panel-body"><canvas id="cmsPublishChart" height="220"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-xl-5">
            <div class="cms-panel">
                <div class="cms-panel-head"><i class="fas fa-layer-group" style="color:var(--red-light);"></i>Gallery Categories</div>
                <div class="table-responsive">
                    <table class="table cms-table">
                        <thead><tr><th class="ps-3">Category</th><th class="text-end pe-3">Galleries</th></tr></thead>
                        <tbody>
                            @forelse($galleryMix as $row)
                                <tr><td class="ps-3 fw-semibold">{{ $row->name }}</td><td class="text-end pe-3">{{ number_format($row->galleries_count) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-4">No gallery categories yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="cms-panel">
                <div class="cms-panel-head"><i class="fas fa-clock" style="color:var(--red-light);"></i>Recent News</div>
                <div class="table-responsive">
                    <table class="table cms-table">
                        <thead><tr><th class="ps-3">Title</th><th>Status</th><th class="text-end pe-3">Updated</th></tr></thead>
                        <tbody>
                            @forelse($recentNews as $news)
                                <tr><td class="ps-3 fw-semibold">{{ $news->title }}</td><td>{{ ucfirst($news->status ?? 'draft') }}</td><td class="text-end pe-3">{{ optional($news->updated_at)->format('d M Y') }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No news posts yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const contentMix = @json($contentMix);
    const publishMix = @json($publishMix);
    new Chart(document.getElementById('cmsContentChart'), {
        type: 'bar',
        data: { labels: contentMix.labels, datasets: [{ label: 'Items', data: contentMix.values, backgroundColor: '#e53935', borderRadius: 7 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    new Chart(document.getElementById('cmsPublishChart'), {
        type: 'doughnut',
        data: { labels: publishMix.labels, datasets: [{ data: publishMix.values, backgroundColor: ['#22c55e','#64748b','#06b6d4','#94a3b8','#e53935','#f59e0b'] }] },
        options: { plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
    });
</script>
@endsection

@php $eventPhotos = $event->gallery?->photos ?? collect(); @endphp
@if($eventPhotos->isNotEmpty())
    <section style="padding:48px 0;">
        <div style="max-width:1100px;margin:0 auto;padding:0 24px;">
            <h3 style="font-size:22px;font-weight:800;margin:0 0 20px;">Event Gallery</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;">
                @foreach($eventPhotos as $img)
                    <a href="{{ $img->imageUrl() }}" target="_blank" rel="noopener"
                       style="display:block;aspect-ratio:4/3;border-radius:12px;overflow:hidden;background:rgba(127,127,127,.12);">
                        <img src="{{ $img->imageUrl() }}" alt="{{ $img->caption }}" style="width:100%;height:100%;object-fit:cover;display:block;" loading="lazy">
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

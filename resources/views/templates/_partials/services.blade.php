{{-- Shared single horizontal scrolling Services & Products row across Prestige, Elite & Nova --}}
@php
    $items = $card->activeServices ?? collect();
    $heading = $card->services_heading ?: 'Services & Products';
@endphp
@if($card->sectionEnabled('services') && $items->isNotEmpty())
<section class="tl-services-section" id="services">
    <div class="tl-srv-head">
        <h2 class="tl-srv-heading">{{ $heading }}</h2>
        <span class="tl-srv-rule" aria-hidden="true"></span>
    </div>

    <div class="tl-srv-track" role="region" aria-label="{{ $heading }}" tabindex="0">
        @foreach($items as $service)
            @php
                $fit = in_array(($service->image_fit ?? 'cover'), ['cover', 'contain'], true) ? $service->image_fit : 'cover';
                $pos = $service->image_position ?: 'center center';
                $typeLabel = ($service->item_type ?? 'service') === 'product' ? 'Product' : 'Service';
            @endphp
            <button type="button"
                    class="tl-srv-card"
                    data-open-service-detail
                    data-srv-id="{{ $service->id ?? '' }}"
                    data-srv-type="{{ $typeLabel }}"
                    data-srv-title="{{ $service->title }}"
                    data-srv-desc="{{ $service->description ?? '' }}"
                    data-srv-price="{{ $service->price ?? '' }}"
                    data-srv-img="{{ $service->image_path ?? '' }}"
                    data-srv-fit="{{ $fit }}"
                    data-srv-url="{{ $service->url ?? '' }}"
                    aria-label="View details for {{ $service->title }}">
                <div class="tl-srv-media {{ $fit === 'contain' ? 'is-contain' : '' }}">
                    @if($service->image_path)
                        <img src="{{ $service->image_path }}"
                             alt="{{ $service->title }}"
                             width="320" height="240"
                             loading="lazy"
                             style="object-fit:{{ $fit }};object-position:{{ $pos }};">
                    @else
                        <div class="tl-srv-media-empty" aria-hidden="true"><x-icon name="briefcase" /></div>
                    @endif
                </div>
                <div class="tl-srv-body">
                    <h3 class="tl-srv-title">{{ $service->title }}</h3>
                    @if($service->description)
                        <p class="tl-srv-desc">{{ $service->description }}</p>
                    @endif
                    <div class="tl-srv-foot">
                        <span class="tl-srv-price">{{ $service->price ?: '' }}</span>
                        <span class="tl-srv-arrow" aria-hidden="true"><x-icon name="arrow-right" /></span>
                    </div>
                </div>
            </button>
        @endforeach
    </div>
</section>
@endif

@php
    $overflowLinks = $overflowLinks ?? collect();
    $pillStyle = $pillStyle ?? '';
@endphp
@if($overflowLinks->isNotEmpty())
<div class="tl-extra-links" aria-label="Additional links">
    @foreach($overflowLinks as $social)
        <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" class="tl-extra-pill" style="{{ $pillStyle }}" data-track="{{ in_array($social->platform, ['instagram', 'linkedin', 'website', 'google_review'], true) ? $social->platform : 'social' }}">
            <x-icon :name="$social->iconName()" />
            <span>{{ $social->label }}</span>
        </a>
    @endforeach
</div>
@endif

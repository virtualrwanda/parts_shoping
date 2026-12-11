@if($heroSlides->isNotEmpty())
<section class="hero-carousel" data-hero-carousel data-autoplay="{{ $heroSettings->autoplay ? 'true' : 'false' }}" data-interval="{{ $heroSettings->interval_seconds * 1000 }}" aria-label="Featured offers" aria-roledescription="carousel">
@foreach($heroSlides as $slide)
<article class="hero hero-slide hero-template-{{ $slide->template }}" data-hero-slide role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}" @if(!$loop->first) hidden @endif>
<div class="hero-copy">@if($slide->eyebrow)<span class="hero-label"><i class="status-dot" aria-hidden="true"></i>{{ $slide->eyebrow }}</span>@endif
<{{ $loop->first ? 'h1' : 'h2' }} class="hero-headline">{{ $slide->headline }}
@if($slide->accent)<br><em>{{ $slide->accent }}</em>@endif
</{{ $loop->first ? 'h1' : 'h2' }}>
@if($slide->description)<p>{{ $slide->description }}</p>@endif
<div class="hero-actions"><a class="button" href="{{ \App\Models\HeroSlide::link($slide->primary_target) }}">{{ $slide->primary_label }} <span aria-hidden="true">↗</span></a>@if($slide->secondary_label && $slide->secondary_target)<a class="hero-secondary" href="{{ \App\Models\HeroSlide::link($slide->secondary_target) }}">{{ $slide->secondary_label }} <span aria-hidden="true">→</span></a>@endif</div>
@if($slide->caption)<div class="hero-caption"><span class="caption-line"></span>{{ $slide->caption }}</div>@endif</div>
@if($slide->template === 'illustration')
@include('shop.partials.hero-illustration')
@elseif(in_array($slide->template, ['split', 'banner'], true) && $slide->image)
<div class="hero-banner-media"><img src="{{ asset('storage/'.$slide->image) }}" alt="{{ $slide->image_alt }}" width="1600" height="900" loading="{{ $loop->first ? 'eager' : 'lazy' }}" @if($loop->first) fetchpriority="high" @endif decoding="async"></div>
@endif
</article>
@endforeach
@if($heroSlides->count() > 1)<div class="hero-controls" data-hero-controls hidden><div class="hero-pagination"><button type="button" data-hero-prev aria-label="Previous banner">←</button><span data-hero-status aria-live="off">1 / {{ $heroSlides->count() }}</span><button type="button" data-hero-next aria-label="Next banner">→</button></div><div class="hero-dots" aria-label="Choose banner">@foreach($heroSlides as $slide)<button type="button" data-hero-dot="{{ $loop->index }}" aria-label="Show banner {{ $loop->iteration }}: {{ $slide->headline }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span></span></button>@endforeach</div><button type="button" data-hero-toggle>Pause slideshow</button></div>@endif
</section>
<script src="{{ asset('js/hero-carousel.js') }}?v=1" defer></script>
@endif

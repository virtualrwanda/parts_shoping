<section class="promotions" aria-label="PSS AUTO AND CONSTRUCTION GROUP LTD promotions" aria-roledescription="carousel" data-promotions>
    @foreach($bannerProducts as $item)
        <div data-slide @if(!$loop->first) hidden @endif role="group" aria-label="Featured product {{ $loop->iteration }}">
            <a href="{{ route('shop.product', $item) }}"><img src="{{ $item->primary_image }}" alt="{{ $item->name }}" width="160" height="110" style="object-fit:contain"></a>
            <h2>{{ $item->name }}</h2><p>{{ \App\Support\Money::format($item->sale_price ?? $item->price) }}</p>
            <a class="button small" href="{{ route('shop.product', $item) }}">View product</a>
        </div>
    @endforeach
    @foreach([
        ['Vehicle parts', 'Find parts for your next repair.', 'vehicle-parts'],
        ['Construction', 'Shop tools and materials for your next build.', 'construction'],
    ] as [$title, $message, $categoryKey])
        <div data-slide @if($bannerProducts->isNotEmpty() || !$loop->first) hidden @endif role="group" aria-label="{{ $title }}">
            <h2>{{ $title }}</h2>
            <p>{{ $message }}</p>
            <a class="button small" href="{{ route('shop.home', ['category' => $categoryKey]) }}#shop">Explore {{ strtolower($title) }} &rarr;</a>
        </div>
    @endforeach
    <div data-controls hidden>
        <button type="button" data-back aria-label="Previous promotion">&larr;</button>
        <button type="button" data-toggle>Pause</button>
        <button type="button" data-next aria-label="Next promotion">&rarr;</button>
    </div>
</section>
<script src="{{ asset('js/promotions.js') }}" defer></script>

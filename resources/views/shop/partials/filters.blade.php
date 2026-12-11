<details class="catalog-filters" @if(request()->hasAny(['min_price', 'max_price', 'sort', 'in_stock'])) open @endif><summary>Filters &amp; sorting <span>Price · availability · order</span></summary><form class="advanced-filters" action="{{ route('shop.home') }}#shop" method="GET">
<input type="hidden" name="q" value="{{ $search }}"><input type="hidden" name="category" value="{{ $category }}">
<div><label for="min-price">Min price (RWF)</label><input id="min-price" name="min_price" type="number" min="0" value="{{ request('min_price') }}" placeholder="0"></div>
<div><label for="max-price">Max price (RWF)</label><input id="max-price" name="max_price" type="number" min="0" value="{{ request('max_price') }}" placeholder="Any"></div>
<div><label for="sort">Sort by</label><select id="sort" name="sort">@foreach(['featured' => 'Featured', 'newest' => 'Newest arrivals', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'rating' => 'Customer rating'] as $key => $label)<option value="{{ $key }}" @selected(request('sort', 'featured') === $key)>{{ $label }}</option>@endforeach</select></div>
<label class="check"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> Available only</label><button class="small">Apply filters</button><a class="muted" href="{{ route('shop.home') }}#shop">Reset</a>
</form>
</details>
<a href="{{ route('shop.home') }}#shop" @if(request()->routeIs('shop.home') && !request('category')) aria-current="page" @endif>Shop all</a>
<a href="{{ route('shop.home', ['category' => 'vehicle-parts']) }}#shop" @if(request()->routeIs('shop.home') && request('category') === 'vehicle-parts') aria-current="page" @endif>Vehicle parts</a>
<a href="{{ route('shop.home', ['category' => 'construction']) }}#shop" @if(request()->routeIs('shop.home') && request('category') === 'construction') aria-current="page" @endif>Construction</a>
<a href="{{ route('equipment.index') }}" @if(request()->routeIs('equipment.*')) aria-current="page" @endif>Book equipment</a>
<a href="{{ route('quotes.index') }}">Wholesale quotes</a>
<a href="{{ route('orders.index') }}">Track orders</a>

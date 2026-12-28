<svg class="sf-symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  
    <symbol id="sf-pin-icon" viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11s-7-6-7-11a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    <symbol id="sf-search-icon" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6"/><path d="m15 15 4 4"/></symbol>
    <symbol id="sf-chat-icon" viewBox="0 0 24 24"><path d="M21 11.5a9 9 0 0 1-9 8.5c-1.1 0-2.2-.2-3.2-.6L4 21l1.2-4.2A8 8 0 0 1 3 11.5 9 9 0 0 1 12 3a9 9 0 0 1 9 8.5Z"/><path d="m8 13 3-3 2 2 3-2"/></symbol>
    <symbol id="sf-phone-icon" viewBox="0 0 24 24"><path d="M5 3h4l1.5 5-2 1.7a12 12 0 0 0 5.8 5.8l1.7-2L21 15v4a2 2 0 0 1-2 2C10 21 3 14 3 5a2 2 0 0 1 2-2Z"/></symbol>
</svg>
<header class="header sf-header">
    <div class="container sf-header-row">
        <a class="sf-brand sf-brand-home" href="{{ url('/') }}">{{ $siteName }}</a>
        <a class="sf-brand sf-brand-top" href="#landing-top" aria-label="{{ $siteName }} — Back to top">{{ $siteName }}</a>
        <a class="btn mobile-order-cta sf-header-order" id="sfHeaderOrder" href="#order-form">
            অর্ডার করুন
        </a>
        <form class="sf-search" id="sfSearch" role="search" action="{{ url('/view/product/search') }}" data-search-base="{{ url('/product-search') }}">
            <svg class="sf-icon" aria-hidden="true"><use href="#sf-search-icon"/></svg>
            <input type="search" name="search" aria-label="Search products" placeholder="Search products" required maxlength="100">
            <button type="submit">Search</button>
        </form>
        
    </div>
    <nav class="sf-nav" aria-label="Storefront navigation">
        <a href="{{ url('/shop') }}">Shop</a>
        @if($landingPage->offer_enabled)
            <a href="#landing-offer">Offers</a>
        @endif
        <a href="{{ url('/all-categories') }}">Categories</a>
        <a href="{{ route('orders.track') }}">Track Order</a>
    </nav>
</header>

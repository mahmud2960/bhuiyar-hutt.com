    const sfCartButton = document.getElementById('sfAddToCart');
    const sfCartStatus = document.getElementById('sfCartStatus');
    const sfCartCount = document.getElementById('sfCartCount');
    const sfCartAddUrl = @json(route('storefront.cart.add', ['id' => $product->id]));
    const sfCartCountUrl = @json(route('storefront.cart.count'));
    const sfCartUrl = @json(url('/cart'));
    let sfAddingToCart = false;

    const sfPhoto = document.getElementById('sfMainPhoto');
    const sfThumbnails = [...document.querySelectorAll('[data-sf-photo]')];
    sfThumbnails.forEach(function (thumbnail) {
        thumbnail.addEventListener('click', function () {
            sfPhoto.src = thumbnail.dataset.sfPhoto;
            sfThumbnails.forEach(button => button.setAttribute('aria-pressed', String(button === thumbnail)));
        });
    });

    const sfSearch = document.getElementById('sfSearch');
    sfSearch.addEventListener('submit', function (event) {
        event.preventDefault();
        const search = sfSearch.elements.search.value.trim();
        if (search) window.location.assign(sfSearch.dataset.searchBase + '/' + encodeURIComponent(search));
    });

    function showStorefrontDiscount(price) {
        const regular = Number(@json($regularPrice));
        const percent = regular > price ? Math.round(100 * (regular - price) / regular) : 0;
        document.getElementById('sfRegularPrice').hidden = percent < 1;
        const discount = document.getElementById('sfDiscount');
        discount.hidden = percent < 1;
        discount.textContent = '−' + percent + '%';
    }

    function sfCartHeaders(create = true) {
        // Same browser cart identity as the React storefront (utils/cartToken.js).
        const key = 'masemart_guest_cart_token';
        let token = localStorage.getItem(key);

        if (!token || !/^[a-f0-9]{64}$/.test(token)) {
            if (!create) return null;
            const bytes = crypto.getRandomValues(new Uint8Array(32));
            token = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
            localStorage.setItem(key, token);
        }

        return {'Accept': 'application/json', 'X-Cart-Token': token};
    }

    async function sfRefreshCartCount() {
        try {
            const headers = sfCartHeaders(false);
            if (!headers) return;
            const response = await fetch(sfCartCountUrl, {headers, cache: 'no-store'});
            const payload = await response.json();
            if (!response.ok || !payload.success) return;
            const count = Number(payload.data);
            sfCartCount.textContent = count > 99 ? '99+' : String(count);
            sfCartCount.hidden = !(count > 0);
        } catch (_) {
            // The badge is optional; a failed count should not block checkout.
        }
    }

    if (!isPreview) sfRefreshCartCount();

    sfCartButton?.addEventListener('click', async function () {
        if (isPreview || !validatedQuote || sfAddingToCart || sfCartButton.disabled) return;

        const qty = getQty();
        const { unit_price: price, subtotal } = validatedQuote;
        sfAddingToCart = true;
        updateButton();
        sfCartStatus.textContent = 'Adding to cart…';

        try {
            const response = await fetch(sfCartAddUrl, {
                method: 'POST',
                headers: { ...sfCartHeaders(), 'Content-Type': 'application/json' },
                body: JSON.stringify({qty, color: getColor() || null, size: getSize() || null})
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                sfCartStatus.textContent = payload.message || 'Could not add the product to your cart.';
                return;
            }

            const viewCart = document.createElement('a');
            viewCart.href = sfCartUrl;
            viewCart.textContent = 'View Cart';
            sfCartStatus.replaceChildren('Added to cart. ', viewCart);
            sfRefreshCartCount();
            trackCommerce('add_to_cart', {currency: 'BDT', value: subtotal, items: [{...trackingItem, price, quantity: qty}]}, 'AddToCart');
        } catch (_) {
            sfCartStatus.textContent = 'Could not add the product to your cart. Please try again.';
        } finally {
            sfAddingToCart = false;
            updateButton();
        }
    });

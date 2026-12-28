@if ($image = ($order->orderDetails[0]->product?->image ?? null))
    <img class="orders-product-image" src="{{ asset('/product/images/' . $image) }}" alt="" loading="lazy" />
@else
    <span class="orders-product-image order-image-placeholder" aria-hidden="true"><i class="bx bx-package"></i></span>
@endif

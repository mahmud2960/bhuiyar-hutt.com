@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row">
                <div class="col">
                    <div class="card radius-10 mb-0">
                        <div class="card-body">

                            @if(Session::has('success'))
                                <x-alert :message="session('success')" title="Success" type="success"></x-alert>
                            @endif
                            @if(Session::has('error'))
                                <x-alert :message="session('error')" title="Error" type="error"></x-alert>
                            @endif

                            <div class="d-flex align-items-center">
                                <div>
                                    <h5 class="mb-1">{{$type}} Products</h5>
                                </div>
                                <div class="ms-auto">
                                    @if ($type == 'Own')
                                    <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm">Add new</a>
                                    @elseif ($type == 'Dropshipping' && request()->attributes->get('verified_admin')?->name === 'admin')
                                    <a href="{{ route('admin.nittoz.catalogue') }}" class="btn btn-primary btn-sm">Import from Nittoz</a>
                                    @endif
                                </div>
                            </div>

                            <form method="GET" action="{{ $type == 'Dropshipping' ? route('products.dropshipping') : route('products.index') }}" class="row g-2 align-items-center mt-3">
                                <div class="col-md-7 col-lg-5">
                                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search product name or category" aria-label="Search product name or category">
                                </div>
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-outline-primary">Search</button>
                                </div>
                                @if (request()->filled('search'))
                                    <div class="col-auto"><a href="{{ $type == 'Dropshipping' ? route('products.dropshipping') : route('products.index') }}" class="btn btn-outline-secondary">Clear</a></div>
                                @endif
                            </form>

                           @if ($type == 'Dropshipping')
                           <form id="dropshipping-bulk-activate" action="{{ route('products.dropshipping.bulk-activate') }}" method="post" class="border rounded p-3 mt-3 mb-3 bg-light">
                               @csrf
                               <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                   <div>
                                       <strong>Bulk Activate Dropshipping Products</strong>
                                       <div class="text-muted small">Select inactive imported products from this page and activate them together.</div>
                                   </div>
                                   <button type="submit" id="dropshipping-bulk-activate-button" class="btn btn-success" disabled>Activate Selected (0)</button>
                               </div>
                           @endif
                           <div class="table-responsive mt-3">
                               <table class="table align-middle mb-0">
                                   <thead class="table-light">
                                       <tr>
                                           @if ($type == 'Dropshipping')
                                           <th width="5%"><input type="checkbox" class="form-check-input" id="dropshipping-select-page" aria-label="Select all inactive products on this page"></th>
                                           @endif
                                           <th width="5%">SL</th>
                                           @if ($type == 'Dropshipping')
                                           <th width="5%">DropShipping ID</th>
                                           @endif
                                           <th width="10%">Name</th>
                                           <th width="10%">Wholesale Price</th>
                                           <th width="10%">Category Name</th>
                                           <th width="10%">D.Price</th>
                                           <th width="10%">R.Price</th>
                                           <th width="10%">Status</th>
                                           <th width="10%" class="text-center">Actions</th>
                                       </tr>
                                   </thead>
                                   <tbody>
                                       @foreach ($products as $product)
                                        <tr>
                                            @if ($type == 'Dropshipping')
                                            <td>
                                                @if ((int) $product->status === 0)
                                                    <input type="checkbox" class="form-check-input dropshipping-product-select" name="product_ids[]" value="{{ $product->id }}" aria-label="Select {{ $product->name }}">
                                                @endif
                                            </td>
                                            @endif
                                            <td>{{ $loop->index+1 }}</td>
                                            @if ($type == 'Dropshipping')
                                            <td>
                                                <span class="badge rounded-pill bg-success">{{ $product->b_product_id ?? 'No id found' }}</span>
                                            </td>
                                            @endif
                                            <td>
                                                <img src="{{ asset('/product/images/'.$product->image) }}" height="50" width="50" />
                                                {{ $product->name }}
                                            </td>
                                            <td>{{ $product->buy_price !== null ? number_format((float) $product->buy_price, 2) : '—' }} Tk.</td>
                                            <td>{{ $product->category->name ?? 'No category name found' }}</td>
                                            <td>{{ $product->discount_price }} Tk.</td>
                                            <td>{{ $product->regular_price }} Tk.</td>
                                            <td>
                                                @if($product->status == 0)
                                                    <span class="badge rounded-pill bg-danger">Inactive</span>
                                                @else
                                                    <span class="badge rounded-pill bg-primary">Active</span>
                                                @endif

                                            </td>
                                            <td>
                                                @if ($product->is_variable != 1)
                                                <a href="{{ route('products.edit', ['id' => $product->id, 'slug' => $product->slug]) }}" class="badge rounded-pill bg-info">
                                                    <i class="bx bx-edit-alt" style="font-size: 20px; color: rgb(244, 247, 248);"></i>
                                                </a>
                                                @else
                                                <a href="{{ route('variable.products.edit', ['id' => $product->id, 'slug' => $product->slug]) }}" class="badge rounded-pill bg-info">
                                                    <i class="bx bx-edit-alt" style="font-size: 20px; color: rgb(244, 247, 248);"></i>
                                                </a>
                                                @endif
                                                @if($product->status == 1)
                                                    <a href="{{ route('products.active', ['id' => $product->id]) }}" class="badge rounded-pill bg-success">
                                                        <i class="bx bx-up-arrow-alt" style="font-size: 20px; color: rgb(239, 241, 241);"></i>
                                                    </a>
                                                @else
                                                    <a href="{{ route('products.inactive', ['id' => $product->id]) }}" class="badge rounded-pill bg-warning">
                                                        <i class="bx bx-down-arrow-alt" style="font-size: 20px; color: rgb(230, 59, 59);"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('products.delete', ['id' => $product->id]) }}" onclick="return confirm('Are you sure delete this product ?')" class="badge rounded-pill bg-danger">
                                                    <i class="bx bx-trash-alt" style="font-size: 20px; color: rgb(243, 237, 237);"></i>
                                                </a>
                                            </td>
                                        </tr>
                                       @endforeach
                                   </tbody>
                               </table>
                           </div>
                           @if ($type == 'Dropshipping')</form>@endif
                           {{ $products->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@if ($type == 'Dropshipping')
@push('script')
<script>
(() => {
    const form = document.getElementById('dropshipping-bulk-activate');
    const selectPage = document.getElementById('dropshipping-select-page');
    const button = document.getElementById('dropshipping-bulk-activate-button');
    const products = Array.from(document.querySelectorAll('.dropshipping-product-select'));
    if (!form || !selectPage || !button) return;

    const sync = () => {
        const selected = products.filter((product) => product.checked).length;
        const total = products.length;
        button.textContent = `Activate Selected (${selected})`;
        button.disabled = selected === 0;
        selectPage.disabled = total === 0;
        selectPage.checked = total > 0 && selected === total;
        selectPage.indeterminate = selected > 0 && selected < total;
    };

    selectPage.addEventListener('change', () => {
        products.forEach((product) => { product.checked = selectPage.checked; });
        sync();
    });
    products.forEach((product) => product.addEventListener('change', sync));
    form.addEventListener('submit', (event) => {
        const count = products.filter((product) => product.checked).length;
        if (!count || !window.confirm(`Activate ${count} selected dropshipping product${count === 1 ? '' : 's'}?`)) {
            event.preventDefault();
        }
    });
    sync();
})();
</script>
@endpush
@endif

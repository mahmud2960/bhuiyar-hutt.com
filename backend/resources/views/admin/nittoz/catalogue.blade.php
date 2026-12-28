@extends('admin.master')

@section('content')
<div class="page-wrapper"><div class="page-content">
<div class="card">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h4 class="mb-0">Nittoz Catalogue</h4>
            <a class="btn btn-outline-primary" href="{{ route('admin.nittoz.settings') }}">Dropshipping Settings</a>
        </div>
        @include('admin.nittoz.messages')
        @if ($error)<div class="alert alert-warning" role="alert">{{ $error }}</div>@endif
        <div class="border rounded p-3 mb-4">
            <h5>Bulk Import</h5>
            <p class="text-muted mb-2">Filter by Nittoz category below, then pick products on this page or import all matches across pages. Products are saved with their images as inactive drafts. Existing imports are skipped. Keep this tab open during import.</p>
            <form id="nittoz-bulk" action="{{ route('admin.nittoz.bulk') }}" class="d-flex flex-wrap align-items-end gap-2" method="post">
                @csrf
                <div><label for="nittoz-bulk-category" class="form-label">{{ $siteName }} category</label>
                    <select id="nittoz-bulk-category" class="form-select" name="cat_id" required>
                        <option value="">Select a category</option>
                        @foreach ($localCategories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                    </select>
                </div>
                <button class="btn btn-primary" type="submit" value="selected" id="nittoz-import-selected" disabled>Import Selected (0)</button>
                <button class="btn btn-outline-primary" type="submit" value="matching" id="nittoz-import-matching" {{ $error || $products->isEmpty() ? 'disabled' : '' }}>{{ $catalogueFilters ? 'Import All Matching' : 'Import Entire Catalogue' }}</button>
                <button class="btn btn-outline-secondary" type="button" id="nittoz-pause" hidden>Pause</button>
                <button class="btn btn-primary" type="button" id="nittoz-resume" hidden>Resume Import</button>
                <button class="btn btn-outline-secondary" type="button" id="nittoz-stop" hidden>End Import</button>
            </form>
            <p id="nittoz-bulk-status" class="mt-3 mb-0" role="status" hidden></p>
            <ul id="nittoz-bulk-errors" class="text-danger small mb-0"></ul>
        </div>
        <form action="{{ route('admin.nittoz.catalogue') }}" method="get" class="row g-2 mb-3">
            <div class="col-md-4"><label for="catalogue-search" class="form-label">Product or SKU</label><input id="catalogue-search" name="search" class="form-control" value="{{ request('search') }}"></div>
            <div class="col-md-4"><label for="catalogue-category" class="form-label">Nittoz category</label>
                <select name="catalogue_category" class="form-select" id="catalogue-category">
                    <option value="">All categories</option>
                    @foreach ($supplierCategories as $category)
                        <option value="category:{{ $category['id'] }}" {{ request('catalogue_category') === 'category:' . $category['id'] ? 'selected' : '' }}>{{ $category['name'] }}</option>
                        @foreach ($category['sub_categories'] ?? [] as $subcategory)
                            <option value="subcategory:{{ $subcategory['id'] }}" {{ request('catalogue_category') === 'subcategory:' . $subcategory['id'] ? 'selected' : '' }}>↳ {{ $subcategory['name'] }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label for="catalogue-stock" class="form-label">Availability</label>
                <select class="form-select" id="catalogue-stock" name="in_stock">
                    <option value="">All</option><option value="true" {{ request('in_stock') === 'true' ? 'selected' : '' }}>In stock</option><option value="false" {{ request('in_stock') === 'false' ? 'selected' : '' }}>Out of stock</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th><input type="checkbox" class="form-check-input" id="nittoz-select-page" aria-label="Select all importable products on this page" disabled></th><th>Product</th><th>Category</th><th>Wholesale</th><th>Regular</th><th>Stock</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $isImported = $imported->has($product['id']);
                            $thumbnail = collect([$product['image'] ?? null, $product['thumbnail'] ?? null])->first(
                                fn ($url) => is_string($url) && \App\Services\NittozImporter::trustedImage($url)
                            );
                        @endphp
                        <tr>
                            <td>@unless ($isImported)<input type="checkbox" class="form-check-input nittoz-product-select" value="{{ $product['id'] }}" aria-label="Select {{ $product['name'] ?? 'product #' . $product['id'] }}">@endunless</td>
                            <td><div class="d-flex align-items-center gap-2">
                                @if ($thumbnail)
                                    <img class="border rounded bg-white flex-shrink-0" src="{{ $thumbnail }}" width="48" height="48" style="object-fit:contain" alt="" loading="lazy" referrerpolicy="no-referrer">
                                @else
                                    <span class="border rounded bg-light d-inline-flex align-items-center justify-content-center flex-shrink-0 text-muted" style="width:48px;height:48px" aria-label="No thumbnail">—</span>
                                @endif
                                <span>{{ $product['name'] ?? '' }} @if (!empty($product['has_variants'])) <span class="badge bg-secondary">Variants</span>@endif</span>
                            </div></td>
                            <td>{{ $product['category'] ?? '—' }}</td>
                            <td>৳{{ $product['wholesale_price'] ?? '—' }}</td>
                            <td>৳{{ $product['regular_price'] ?? '—' }}</td>
                            <td>{{ $product['stock'] ?? '—' }}</td>
                            <td>
                                <span class="badge bg-success nittoz-added-status" @unless ($isImported) hidden @endunless>Already Added</span>
                                @unless ($isImported)
                                    <a class="btn btn-sm btn-outline-primary nittoz-product-link" href="{{ route('admin.nittoz.product', $product['id']) }}">View / Import</a>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No products to show.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @php $page = max(1, (int) ($pagination['current_page'] ?? 1)); @endphp
        <nav aria-label="Catalogue pages" class="d-flex gap-2">
            @if ($page > 1)<a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">Previous</a>@endif
            @if (!empty($pagination['has_more']))<a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Next</a>@endif
        </nav>
    </div>
</div>
</div></div>
@endsection

@push('script')
<script>
(() => {
    const form = document.getElementById('nittoz-bulk');
    const selected = document.getElementById('nittoz-import-selected');
    const matching = document.getElementById('nittoz-import-matching');
    const canMatch = !matching.disabled;
    const category = form.elements.cat_id;
    const pause = document.getElementById('nittoz-pause');
    const resume = document.getElementById('nittoz-resume');
    const stop = document.getElementById('nittoz-stop');
    const status = document.getElementById('nittoz-bulk-status');
    const errors = document.getElementById('nittoz-bulk-errors');
    const selectPage = document.getElementById('nittoz-select-page');
    const rows = Array.from(document.querySelectorAll('.nittoz-product-select'));
    const rowsById = new Map(rows.map(row => [row.value, row]));
    const filters = @json($catalogueFilters);
    const host = @json($host);
    let job = null, running = false, paused = false;
    let imported = 0, skipped = 0, failed = 0;
    const summary = () => `${imported} imported · ${skipped} already imported · ${failed} failed.`;
    const available = () => rows.filter(row => !row.hidden);
    const picked = () => available().filter(row => row.checked);
    const sync = () => {
        const count = picked().length;
        const total = available().length;
        selected.textContent = `Import Selected (${count})`;
        selected.disabled = !!job || !count;
        matching.disabled = !!job || !canMatch;
        category.disabled = !!job;
        rows.forEach(row => { row.disabled = !!job || row.hidden; });
        selectPage.disabled = !!job || !total;
        selectPage.checked = total > 0 && count === total;
        selectPage.indeterminate = count > 0 && count < total;
        pause.hidden = !running;
        pause.disabled = paused;
        resume.hidden = stop.hidden = running || !job;
    };
    selectPage.addEventListener('change', () => {
        available().forEach(row => { row.checked = selectPage.checked; });
        sync();
    });
    rows.forEach(row => row.addEventListener('change', sync));
    pause.addEventListener('click', () => { paused = true; sync(); });
    stop.addEventListener('click', () => {
        job = null;
        status.textContent = `Import ended. ${summary()}`;
        sync();
    });
    const run = async () => {
        if (!job || running) return;
        running = true; paused = false; status.hidden = false;
        sync();
        try {
            while (job && !paused) {
                const {ids, catId, page, offset} = job;
                const productId = ids?.[offset];
                status.textContent = `${ids ? `Importing selected product ${offset + 1} of ${ids.length}` : `Checking matching product ${page}`}… ${summary()}`;
                const scope = ids ? {product_id: productId} : {page, ...(Object.keys(filters).length ? {filters} : {})};
                const response = await fetch(form.action, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value},
                    body: JSON.stringify({cat_id: catId, host, ...scope}),
                });
                if (response.status === 409) {
                    job = null;
                    throw new Error('The Nittoz store changed. Reload the catalogue before starting again.');
                }
                if (response.redirected || !response.ok) throw new Error('Import paused. Check your connection or admin session, then resume.');
                const result = await response.json();
                if (result.host !== host || !['imported', 'skipped', 'failed', 'empty'].includes(result.status) ||
                    (ids ? result.next !== null || String(result.id) !== productId : result.next !== null && result.next !== page + 1)) {
                    throw new Error('Unexpected catalogue response. Import paused.');
                }
                if (result.status === 'imported') imported++;
                if (result.status === 'skipped') skipped++;
                if (result.status === 'imported' || result.status === 'skipped') {
                    const row = rowsById.get(String(result.id));
                    if (row) {
                        row.checked = false;
                        row.hidden = true;
                        const productRow = row.closest('tr');
                        productRow.querySelector('.nittoz-product-link')?.remove();
                        productRow.querySelector('.nittoz-added-status').hidden = false;
                    }
                }
                if (result.status === 'failed') {
                    failed++;
                    const item = document.createElement('li');
                    item.textContent = `Nittoz product #${result.id}: ${result.message}`;
                    errors.appendChild(item);
                }
                if (ids) {
                    if (++job.offset === ids.length) job = null;
                } else if (result.next === null) {
                    job = null;
                } else {
                    job.page = result.next;
                }
            }
            status.textContent = `${job ? 'Import paused.' : 'Import finished.'} ${summary()}`;
        } catch (error) {
            status.textContent = `${error.message} ${summary()}`;
        } finally {
            running = false; sync();
        }
    };
    resume.addEventListener('click', run);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (job || !category.value) return;
        const ids = event.submitter === matching ? null : picked().map(row => row.value);
        if (ids ? !ids.length : !canMatch) return;
        const scope = ids ? `${ids.length} selected product(s)` : (Object.keys(filters).length ? 'all products matching the current filters' : 'the entire Nittoz catalogue');
        if (!window.confirm(`Import ${scope} into “${category.selectedOptions[0].textContent}” as inactive drafts?`)) return;
        job = {ids, catId: category.value, page: 1, offset: 0};
        imported = skipped = failed = 0;
        errors.replaceChildren();
        run();
    });
    sync();
})();
</script>
@endpush

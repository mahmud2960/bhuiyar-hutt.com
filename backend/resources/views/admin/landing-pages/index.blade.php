@extends('admin.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <style>
            .lp-page-heading {
                font-weight: 850;
                color: #0f172a;
            }

            .lp-stat-card {
                border: 1px solid #e5e7eb !important;
                border-radius: 18px !important;
                height: 100%;
            }

            .lp-stat-card .card-body {
                padding: 22px;
            }

            .lp-stat-label {
                color: #64748b;
                font-size: 13px;
                font-weight: 700;
            }

            .lp-stat-number {
                font-size: 29px;
                font-weight: 850;
                margin: 8px 0 0;
            }

            .lp-list-card {
                border-radius: 20px !important;
                overflow: hidden;
            }

            .lp-product-thumbnail {
                width: 55px;
                height: 55px;
                object-fit: cover;
                border-radius: 12px;
                background: #f1f5f9;
            }

            .lp-url-text {
                color: #64748b;
                font-size: 12px;
                overflow-wrap: anywhere;
            }

            .lp-actions {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 7px;
                flex-wrap: wrap;
                min-width: 270px;
            }

            .lp-actions .btn {
                font-size: 12px;
                font-weight: 750;
                border-radius: 10px;
                white-space: nowrap;
            }

            .lp-actions form {
                display: inline-flex;
                margin: 0;
            }

            .lp-template-tag {
                display: inline-block;
                background: #eef2ff;
                color: #4338ca;
                border-radius: 7px;
                font-size: 11px;
                font-weight: 700;
                padding: 3px 8px;
                margin-top: 5px;
            }

            @media(max-width:768px) {
                .lp-actions {
                    min-width: 0;
                    justify-content: flex-start;
                }
            }
        </style>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="lp-page-heading mb-1">
                    Landing Page Builder
                </h4>

                <p class="text-muted mb-0">
                    Manage your {{ $siteName }} product landing pages.
                </p>
            </div>

            <a href="{{ route('admin.landing-pages.create') }}"
               class="btn btn-primary">
                <i class="bx bx-plus-circle"></i>
                Create Landing Page
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close"></button>
            </div>
        @endif

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card lp-stat-card">
                    <div class="card-body">
                        <div class="lp-stat-label">
                            Total Landing Pages
                        </div>

                        <h3 class="lp-stat-number">
                            {{ \App\Models\LandingPage::count() }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card lp-stat-card">
                    <div class="card-body">
                        <div class="lp-stat-label">
                            Published
                        </div>

                        <h3 class="lp-stat-number text-success">
                            {{ \App\Models\LandingPage::published()->count() }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card lp-stat-card">
                    <div class="card-body">
                        <div class="lp-stat-label">
                            Draft / Unpublished
                        </div>

                        <h3 class="lp-stat-number text-warning">
                            {{ \App\Models\LandingPage::where('status', '!=', 'published')->count() }}
                        </h3>
                    </div>
                </div>
            </div>

        </div>

        <div class="card lp-list-card">
            <div class="card-header bg-white">

                <form method="GET"
                      action="{{ route('admin.landing-pages.index') }}"
                      class="row g-3 align-items-end">

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Search Landing Page
                        </label>

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search by title or slug"
                               value="{{ request('search') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">
                            Status
                        </label>

                        <select name="status" class="form-select">
                            <option value="">All Status</option>

                            <option value="draft"
                                {{ request('status') === 'draft' ? 'selected' : '' }}>
                                Draft
                            </option>

                            <option value="published"
                                {{ request('status') === 'published' ? 'selected' : '' }}>
                                Published
                            </option>

                            <option value="unpublished"
                                {{ request('status') === 'unpublished' ? 'selected' : '' }}>
                                Unpublished
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit"
                                class="btn btn-primary flex-grow-1">
                            <i class="bx bx-search"></i>
                            Filter
                        </button>

                        <a href="{{ route('admin.landing-pages.index') }}"
                           class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>

                </form>

            </div>

            <div class="card-body">
                <div class="table-responsive">

                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Landing Page</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($landingPages as $landingPage)
                                <tr>
                                    <td>
                                        {{ $landingPages->firstItem() + $loop->index }}
                                    </td>

                                    <td>
                                        <div class="d-flex align-items-center gap-3">

                                            @if(
                                                $landingPage->product &&
                                                $landingPage->product->image
                                            )
                                                <img
                                                    src="{{ asset('product/images/' . $landingPage->product->image) }}"
                                                    alt="Product"
                                                    class="lp-product-thumbnail">
                                            @else
                                                <div class="bg-light d-flex align-items-center justify-content-center lp-product-thumbnail">
                                                    <i class="bx bx-image fs-4 text-muted"></i>
                                                </div>
                                            @endif

                                            <div>
                                                <div class="fw-semibold">
                                                    {{ $landingPage->product->name ?? 'Product unavailable' }}
                                                </div>

                                                <small class="text-muted">
                                                    Product ID: {{ $landingPage->product_id }}
                                                </small>
                                            </div>

                                        </div>
                                    </td>

                                    <td>
                                        <div class="fw-bold">
                                            {{ $landingPage->title }}
                                        </div>

                                        <div class="lp-url-text">
                                            /lp/{{ $landingPage->slug }}
                                        </div>

                                        <div class="lp-template-tag">
                                            {{ ucwords(str_replace('_', ' ', $landingPage->template ?: 'premium_dark')) }}
                                        </div>
                                    </td>

                                    <td>
                                        @if($landingPage->status === 'published')
                                            <span class="badge bg-success">
                                                Published
                                            </span>
                                        @elseif($landingPage->status === 'draft')
                                            <span class="badge bg-warning text-dark">
                                                Draft
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                Unpublished
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        {{ $landingPage->created_at ? $landingPage->created_at->format('d M Y') : '—' }}
                                    </td>

                                    <td class="text-end">
                                        <div class="lp-actions">

                                            <a href="{{ route('admin.landing-pages.edit', $landingPage->id) }}"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bx bx-edit"></i>
                                                Edit
                                            </a>

                                            <a href="{{ route('admin.landing-pages.preview', $landingPage->id) }}"
                                               class="btn btn-sm btn-outline-info"
                                               target="_blank"
                                               rel="noopener">
                                                <i class="bx bx-show"></i>
                                                Preview
                                            </a>

                                            @if($landingPage->status === 'published')
                                                <a href="{{ route('landing-pages.public.show', $landingPage->slug) }}"
                                                   class="btn btn-sm btn-outline-secondary"
                                                   target="_blank"
                                                   rel="noopener">
                                                    <i class="bx bx-link-external"></i>
                                                    Open
                                                </a>

                                                <form method="POST"
                                                      action="{{ route('admin.landing-pages.unpublish', $landingPage->id) }}">
                                                    @csrf

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-warning"
                                                            onclick="return confirm('Unpublish this landing page?')">
                                                        Unpublish
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST"
                                                      action="{{ route('admin.landing-pages.publish', $landingPage->id) }}">
                                                    @csrf

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-success"
                                                            onclick="return confirm('Publish this landing page?')">
                                                        Publish
                                                    </button>
                                                </form>
                                            @endif

                                            <form method="POST"
                                                  action="{{ route('admin.landing-pages.destroy', $landingPage->id) }}"
                                                  onsubmit="return confirm('Permanently delete this landing page? Its existing orders and product will remain unchanged.');">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger">
                                                    <i class="bx bx-trash"></i>
                                                    Delete
                                                </button>
                                            </form>

                                        </div>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="text-center py-5">

                                        <i class="bx bx-layout fs-1 text-muted"></i>

                                        <h5 class="mt-3">
                                            No Landing Pages Found
                                        </h5>

                                        <p class="text-muted">
                                            Create your first product landing page.
                                        </p>

                                        <a href="{{ route('admin.landing-pages.create') }}"
                                           class="btn btn-primary">
                                            Create Landing Page
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                </div>

                <div class="mt-4">
                    {{ $landingPages->withQueryString()->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

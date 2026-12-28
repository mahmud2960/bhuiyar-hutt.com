
@extends('admin.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Create Landing Page</h4>
                <p class="text-muted mb-0">
                    Build a high-converting single product landing page.
                </p>
            </div>

            <a href="{{ route('admin.landing-pages.index') }}"
               class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back"></i> Back to List
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Please correct the errors below:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="lpAdvancedForm"
              action="{{ route('admin.landing-pages.store') }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf

            @include('admin.landing-pages.form')

        </form>

    </div>
</div>
@endsection

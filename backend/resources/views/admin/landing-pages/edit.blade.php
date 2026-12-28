
@extends('admin.master')

@section('content')
<div class="page-wrapper">
    <div class="page-content">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Edit Landing Page</h4>
                <p class="text-muted mb-0">
                    Update your content, images and selected design.
                </p>
            </div>

            <a href="{{ route('admin.landing-pages.index') }}"
               class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back"></i> Back to List
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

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
              action="{{ route('admin.landing-pages.update', $landingPage->id) }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf
            @method('PUT')

            @include('admin.landing-pages.form')

        </form>

    </div>
</div>
@endsection

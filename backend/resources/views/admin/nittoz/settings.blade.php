@extends('admin.master')

@section('content')
<div class="page-wrapper"><div class="page-content">
<div class="card">
    <div class="card-body p-4">
        <h4>Dropshipping Settings</h4>
        <p class="text-muted">Set up the Nittoz account used for order fulfillment. Saving settings does not submit an order.</p>
        @include('admin.nittoz.messages')
        @if ($configured)<div class="alert alert-info">Credentials are saved. Leave credential fields blank to keep them for the same store.</div>@endif
        <form method="post" action="{{ route('admin.nittoz.settings.update') }}" class="row g-3">
            @csrf
            <div class="col-md-6">
                <label for="nittoz-host" class="form-label">Nittoz Store Domain</label>
                <input class="form-control" id="nittoz-host" name="host" value="{{ old('host', $host) }}" required>
                <div class="form-text">Use the assigned Nittoz subdomain without HTTPS or a path.</div>
            </div>
            <div class="col-md-6">
                <label for="nittoz-username" class="form-label">Dropshipper Username</label>
                <input class="form-control" id="nittoz-username" name="nittoz_username" autocomplete="off" {{ $configured ? '' : 'required' }}>
            </div>
            <div class="col-md-6">
                <label for="nittoz-key" class="form-label">App Key</label>
                <input type="password" class="form-control" id="nittoz-key" name="nittoz_app_key" autocomplete="new-password" {{ $configured ? '' : 'required' }}>
            </div>
            <div class="col-md-6">
                <label for="nittoz-secret" class="form-label">App Secret</label>
                <input type="password" class="form-control" id="nittoz-secret" name="nittoz_app_secret" autocomplete="new-password" {{ $configured ? '' : 'required' }}>
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button class="btn btn-primary">Save Nittoz Settings</button>
                <a class="btn btn-outline-primary" href="{{ route('admin.nittoz.catalogue') }}">View Nittoz Catalogue</a>
            </div>
        </form>
    </div>
</div>
</div></div>
@endsection

@extends('admin.master')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <section class="card radius-10" aria-labelledby="meta-capi-title">
                        <div class="card-body p-4">
                            <h4 id="meta-capi-title"><i class="bx bx-link-alt" aria-hidden="true"></i> Meta CAPI</h4>
                            <p class="text-muted">Set up the Meta dataset used by the manual Send to Meta button. Saving does not send any events or change GTM or browser Pixel settings.</p>

                            @if (session('metaCapiSuccess'))
                                <div class="alert alert-success" role="status">{{ session('metaCapiSuccess') }}</div>
                            @endif
                            @error('meta_capi')
                                <div class="alert alert-danger" role="alert">{{ $message }}</div>
                            @enderror
                            @if (!$installed)
                                <div class="alert alert-warning" role="status">Import <code>meta-capi-settings.sql</code> into the website database to enable saving here.</div>
                            @endif
                            @if ($tokenSaved)
                                <p class="small text-success" role="status">Access token configured ({{ $savedInAdmin ? 'encrypted in database' : 'server configuration' }}).</p>
                            @else
                                <p class="small text-muted" role="status">{{ $savedInAdmin ? 'Saved access token could not be read. Enter a replacement.' : 'No access token configured.' }}</p>
                            @endif

                            <form method="POST" action="{{ route('admin.meta-capi.update', [], false) }}" autocomplete="off">
                                @csrf
                                <fieldset @if (!$installed) disabled @endif>
                                    <div class="row">
                                        <div class="mb-3 col-md-7">
                                            <label for="metaDataset" class="form-label fw-bold">Dataset / Pixel ID</label>
                                            <input type="text" name="dataset_id" id="metaDataset" class="form-control @error('dataset_id') is-invalid @enderror"
                                                   inputmode="numeric" maxlength="25" required value="{{ old('dataset_id', $dataset) }}">
                                            @error('dataset_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="mb-3 col-md-5">
                                            <label for="metaGraphVersion" class="form-label fw-bold">Graph API Version</label>
                                            <input type="text" name="graph_version" id="metaGraphVersion" class="form-control @error('graph_version') is-invalid @enderror"
                                                   maxlength="16" required value="{{ old('graph_version', $version) }}" placeholder="vXX.X">
                                            @error('graph_version')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="metaAccessToken" class="form-label fw-bold">Conversions API Access Token</label>
                                        <input type="password" name="meta_capi_access_token" id="metaAccessToken" class="form-control @error('meta_capi_access_token') is-invalid @enderror"
                                               maxlength="2048" autocomplete="new-password" aria-describedby="metaAccessTokenHelp" @if (!$tokenSaved) required @endif>
                                        @error('meta_capi_access_token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div id="metaAccessTokenHelp" class="form-text">Leave blank to keep the token for the same dataset. Changing the Dataset ID requires a new token.</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary"><i class="bx bx-save" aria-hidden="true"></i> Save Meta CAPI Settings</button>
                                </fieldset>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection

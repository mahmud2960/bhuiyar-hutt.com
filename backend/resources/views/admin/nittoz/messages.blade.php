@if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
@if ($errors->any())
    <ul class="alert alert-danger ps-4" role="alert">
        @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
    </ul>
@endif

@extends('admin.master')

@push('style')

@endpush

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="row">
                <div class="col">
                    <div class="card radius-10 mb-0">
                        <div class="card-header bg-gradient-burning">
                            <h5 class="mb-1 text-white">{{ \App\Support\OrderStatus::label($status) }} — {{ $order->orderId }}</h5>
                            {{-- <a href="{{ url('/admin/customer/review') }}" class="btn btn-sm btn-primary float-end" style="margin-top: -25px;">Review List</a> --}}
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.orders.status.update', $order, false) }}" method="post">
                                @csrf
                                <div class="form-group">
                                    <label for="order-status-reason">Reason</label>
                                    <textarea id="order-status-reason" class="form-control" name="notes" rows="6" maxlength="2000" required>{{ old('notes') }}</textarea>
                                    @error('notes', 'orderStatus')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                                <input type="hidden" name="status" value="{{ $status }}">
                                <input type="hidden" name="from_reason_form" value="1">
                                <button type="submit" class="btn btn-success mt-2 float-right">Submit</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

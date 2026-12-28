<form method="POST" action="{{ route('admin.order-ip-logs.' . ($isDevice ? 'devices.' : '') . ($isBlocked ? 'unblock' : 'block')) }}"
    @unless ($isBlocked) onsubmit="return confirm('{{ $isDevice ? 'Block online checkout for this browser ID?' : 'Block online checkout from this IP address? Customers may share an IP.' }}');" @endunless>
    @csrf
    <input type="hidden" name="{{ $isDevice ? 'device_id' : 'ip' }}" value="{{ $identifier }}">
    <button class="btn btn-sm btn-outline-{{ $isBlocked ? 'success' : 'danger' }} text-nowrap" type="submit">
        {{ $isBlocked ? 'Unblock' : 'Block' }} {{ $isDevice ? 'Device' : 'IP' }}
    </button>
</form>

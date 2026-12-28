@extends('admin.master')

@section('content')
    @php
        $isDeviceTab = in_array($tab, ['devices', 'blocked-devices'], true);
        $isDeviceList = $tab === 'devices' && $device === null;
        $isBlockedList = in_array($tab, ['blocked', 'blocked-devices'], true);
    @endphp
    <div class="page-wrapper">
        <div class="page-content">
            <div class="card radius-10">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="btn btn-primary rounded-circle" aria-hidden="true"><i class="bx bx-shield me-0"></i></span>
                        <div>
                            <h4 class="mb-1">Order IP &amp; Device Logs</h4>
                            <p class="text-muted mb-0">View online order history and manage IP and browser blocks separately.</p>
                        </div>
                    </div>

                    @if (session('ip_status'))
                        <div class="alert alert-success py-2" role="status">{{ session('ip_status') }}</div>
                    @endif
                    @error('ip')
                        <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
                    @enderror
                    @error('device_id')
                        <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
                    @enderror

                    <nav class="nav nav-pills flex-wrap gap-2 mb-3" aria-label="Order log views">
                        @foreach (['logs' => 'IP Logs', 'devices' => 'Device Logs', 'blocked' => 'Blocked IPs', 'blocked-devices' => 'Blocked Devices'] as $key => $label)
                            <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                               href="{{ route('admin.order-ip-logs', $key === 'logs' ? [] : ['tab' => $key]) }}"
                               @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>

                    @if ($device !== null)
                        <div class="border rounded p-3 mb-3 d-flex flex-wrap align-items-center gap-2">
                            <div class="me-auto text-break">
                                <strong>IP history for browser</strong> <code>{{ $device }}</code>
                                <span class="badge bg-{{ $deviceBlocked ? 'danger' : 'success' }}">{{ $deviceBlocked ? 'Blocked' : 'Not blocked' }}</span>
                            </div>
                            @include('admin.customer.order-block-action', ['isDevice' => true, 'identifier' => $device, 'isBlocked' => $deviceBlocked])
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.order-ip-logs', ['tab' => 'devices']) }}">Back to Device Logs</a>
                        </div>
                    @else
                        <div class="border rounded p-3 mb-3">
                            <form method="POST" action="{{ route($isDeviceTab ? 'admin.order-ip-logs.devices.block' : 'admin.order-ip-logs.block') }}"
                                  onsubmit="return confirm('{{ $isDeviceTab ? 'Block online checkout for this browser ID?' : 'Block online checkout from this IP address? Customers may share an IP.' }}');">
                                @csrf
                                <label class="form-label fw-bold mb-1" for="manual-order-block">{{ $isDeviceTab ? 'Manually block a Browser ID' : 'Manually block an IP address' }}</label>
                                <div class="d-flex flex-wrap gap-2">
                                    @if ($isDeviceTab)
                                        <input type="text" id="manual-order-block" name="device_id" class="form-control font-monospace"
                                               style="max-width: 25rem" placeholder="Full 32-character Browser ID" maxlength="32"
                                               pattern="[a-fA-F0-9]{32}" autocomplete="off" autocapitalize="none" spellcheck="false" required aria-describedby="manual-block-hint">
                                    @else
                                        <input type="text" id="manual-order-block" name="ip" class="form-control font-monospace"
                                               style="max-width: 25rem" placeholder="IPv4 or IPv6 address" maxlength="45"
                                               autocomplete="off" autocapitalize="none" spellcheck="false" required aria-describedby="manual-block-hint">
                                    @endif
                                    <button type="submit" class="btn btn-outline-danger">{{ $isDeviceTab ? 'Block Device' : 'Block IP' }}</button>
                                </div>
                                <p class="small text-muted mt-2 mb-0" id="manual-block-hint">
                                    {{ $isDeviceTab ? 'Use the full Browser ID. The block applies to that browser even if its IP changes.' : 'You can block an IP before it appears in the logs. Several customers may share the same IP.' }}
                                </p>
                            </form>
                        </div>
                    @endif

                    @if ($hasSearch)
                        <form action="{{ route('admin.order-ip-logs') }}" method="GET" class="d-flex flex-wrap gap-2 mb-3">
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            @if ($device !== null)<input type="hidden" name="device" value="{{ $device }}">@endif
                            <label class="visually-hidden" for="order-log-search">{{ $canSearchByOrderId ? 'Exact IP address or Order ID' : 'Exact IP address' }}</label>
                            <input type="search" id="order-log-search" name="q" value="{{ $search }}" maxlength="{{ $canSearchByOrderId ? 191 : 45 }}"
                                   class="form-control w-auto" placeholder="{{ $canSearchByOrderId ? 'Search IP or Order ID' : 'Search exact IP' }}" spellcheck="false">
                            <button class="btn btn-primary" type="submit">Search</button>
                            @if ($search !== '')
                                <a class="btn btn-outline-secondary" href="{{ route('admin.order-ip-logs', ['tab' => $tab, 'device' => $device]) }}">Clear</a>
                            @endif
                        </form>
                    @endif
                    @if ($invalidSearch)
                        <div class="alert alert-warning py-2" role="alert">
                            {{ $canSearchByOrderId ? 'Enter a valid IP address or the full Order ID.' : 'Enter a valid IPv4 or IPv6 address.' }}
                        </div>
                    @endif
                    @if ($canSearchByOrderId)
                        <p class="small text-muted mb-2">Connection patterns use all logged orders, even when you search. Shared IPs and changing networks can be normal; these are review signals, not automatic blocks.</p>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">{{ $isDeviceList || $tab === 'blocked-devices' ? 'Browser ID' : 'IP address' }}</th>
                                    @if ($isDeviceList)
                                        <th scope="col">Orders</th>
                                        <th scope="col">Order IDs</th>
                                        <th scope="col">Unique IPs</th>
                                        <th scope="col">Device status</th>
                                    @elseif (!$isBlockedList)
                                        <th scope="col">Order ID</th>
                                        <th scope="col">Source</th>
                                        <th scope="col">Connection patterns</th>
                                        <th scope="col">IP status</th>
                                    @endif
                                    <th scope="col">{{ $isBlockedList ? 'Blocked at' : ($isDeviceList ? 'Last seen' : 'Logged at') }}</th>
                                    <th scope="col" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($entries as $entry)
                                    @if ($isDeviceList || $tab === 'blocked-devices')
                                        @php($blocked = $isBlockedList || $entry->blocked_device !== null)
                                        <tr>
                                            <td><code class="text-nowrap">{{ $entry->device_id }}</code></td>
                                            @if ($isDeviceList)
                                                <td>{{ $entry->order_count }}</td>
                                                <td>
                                                    @php($orderIds = $deviceOrderIds->get($entry->device_id, collect()))
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        @forelse ($orderIds as $orderId)
                                                            <a class="btn btn-sm btn-outline-primary text-nowrap"
                                                               href="{{ route('admin.order-ip-logs', ['tab' => 'devices', 'device' => $entry->device_id, 'q' => $orderId]) }}">{{ $orderId }}</a>
                                                        @empty
                                                            <span class="text-muted">—</span>
                                                        @endforelse
                                                        @if ($entry->order_count > $orderIds->count())
                                                            <a class="small text-nowrap"
                                                               href="{{ route('admin.order-ip-logs', ['tab' => 'devices', 'device' => $entry->device_id]) }}">View all orders</a>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>{{ $entry->ip_count }}</td>
                                                <td><span class="badge bg-{{ $blocked ? 'danger' : 'success' }}">{{ $blocked ? 'Blocked' : 'Not blocked' }}</span></td>
                                            @endif
                                            <td class="text-nowrap">{{ $isBlockedList ? $entry->created_at : ($entry->last_seen ?? '—') }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap justify-content-end gap-2 text-nowrap">
                                                    <a class="btn btn-sm btn-outline-primary"
                                                       href="{{ route('admin.order-ip-logs', ['tab' => 'devices', 'device' => $entry->device_id]) }}">IP History</a>
                                                    @include('admin.customer.order-block-action', ['isDevice' => true, 'identifier' => $entry->device_id, 'isBlocked' => $blocked])
                                                </div>
                                            </td>
                                        </tr>
                                    @else
                                        @php($blocked = $isBlockedList || $entry->blocked_ip !== null)
                                        <tr>
                                            <td class="font-monospace text-nowrap">{{ $entry->ip ?? '—' }}</td>
                                            @unless ($isBlockedList)
                                                <td class="text-nowrap">{{ $entry->orderId }}</td>
                                                <td class="text-nowrap">{{ ['storefront' => 'Website', 'landing_page' => 'Landing Page', 'legacy' => 'Legacy checkout'][$entry->source] ?? '—' }}</td>
                                                <td>@include('admin.customer.order-connection-patterns')</td>
                                                <td>
                                                    @if ($entry->ip !== null)
                                                        <span class="badge bg-{{ $blocked ? 'danger' : 'success' }}">{{ $blocked ? 'Blocked' : 'Not blocked' }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                            @endunless
                                            <td class="text-nowrap">{{ $entry->created_at ?? '—' }}</td>
                                            <td class="text-end">
                                                @if ($entry->ip !== null)
                                                    @include('admin.customer.order-block-action', ['isDevice' => false, 'identifier' => $entry->ip, 'isBlocked' => $blocked])
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr><td colspan="{{ $isBlockedList ? 3 : 7 }}" class="text-center text-muted py-4">
                                        @if ($device !== null)
                                            No order IP history found for this browser.
                                        @else
                                            {{ ['blocked' => 'No blocked IPs found.', 'blocked-devices' => 'No blocked devices found.', 'devices' => 'No order browsers logged yet.'][$tab] ?? 'No order IP logs found.' }}
                                        @endif
                                    </td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($entries->hasPages())
                        <div class="mt-3">{{ $entries->links('pagination::simple-bootstrap-4') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

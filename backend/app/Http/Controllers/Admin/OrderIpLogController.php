<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\OrderIp;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderIpLogController extends Controller
{
    private const DEVICE_ID_PATTERN = '/\A[a-fA-F0-9]{32}\z/';
    private const ORDER_ID_PATTERN = '/\A[A-Za-z0-9][A-Za-z0-9_-]{0,190}\z/';
    private const DEVICE_ORDER_PREVIEW_LIMIT = 3;

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'logs');
        if ($tab === 'logs' && $request->has('device')) {
            $tab = 'devices';
        }
        $tab = in_array($tab, ['devices', 'blocked', 'blocked-devices'], true) ? $tab : 'logs';
        $device = $tab === 'devices' ? $request->query('device') : null;
        abort_if($device !== null && (!is_string($device) || !preg_match(self::DEVICE_ID_PATTERN, $device)), 404);
        $device = $device === null ? null : strtolower($device);
        $canSearchByOrderId = $tab === 'logs' || $device !== null;
        $hasSearch = $canSearchByOrderId || $tab === 'blocked';
        $search = $hasSearch ? $request->query('q', $request->query('ip', '')) : '';
        $search = is_string($search) ? trim($search) : '';
        $ip = OrderIp::normalize($search);
        $orderId = $ip === null && $canSearchByOrderId && preg_match(self::ORDER_ID_PATTERN, $search)
            ? strtoupper($search)
            : null;
        $invalidSearch = $search !== '' && $ip === null && $orderId === null;

        $deviceBlocked = false;
        if ($tab === 'blocked-devices') {
            $query = DB::table('blocked_order_devices')->select('device_id', 'created_at')
                ->orderByDesc('created_at')->orderBy('device_id');
        } elseif ($tab === 'blocked') {
            $query = DB::table('blocked_order_ips')
                ->select('ip', 'created_at')
                ->orderByDesc('created_at')->orderBy('ip');
        } elseif ($device !== null) {
            $query = DB::table('order_device_logs as d')
                ->join('orders as o', 'o.id', '=', 'd.order_id')
                ->leftJoin('order_ip_logs as log', 'log.order_id', '=', 'd.order_id')
                ->leftJoin('blocked_order_ips as block', 'block.ip', '=', 'log.ip')
                ->where('d.device_id', $device)
                ->select('log.ip', 'log.source', 'log.created_at', 'o.orderId', 'block.ip as blocked_ip', 'd.device_id')
                ->orderByDesc('d.order_id');
            $deviceBlocked = DB::table('blocked_order_devices')->where('device_id', $device)->exists();
        } elseif ($tab === 'devices') {
            $query = DB::table('order_device_logs as d')
                ->leftJoin('order_ip_logs as log', 'log.order_id', '=', 'd.order_id')
                ->leftJoin('blocked_order_devices as bd', 'bd.device_id', '=', 'd.device_id')
                ->select('d.device_id', 'bd.device_id as blocked_device')
                ->selectRaw('COUNT(*) as order_count, COUNT(DISTINCT log.ip) as ip_count, MAX(log.created_at) as last_seen')
                ->groupBy('d.device_id', 'bd.device_id')
                ->orderByDesc('last_seen')->orderBy('d.device_id');
        } else {
            $query = DB::table('order_ip_logs as log')
                ->join('orders as o', 'o.id', '=', 'log.order_id')
                ->leftJoin('blocked_order_ips as block', 'block.ip', '=', 'log.ip')
                ->leftJoin('order_device_logs as d', 'd.order_id', '=', 'log.order_id')
                ->select('log.ip', 'log.source', 'log.created_at', 'o.orderId', 'block.ip as blocked_ip', 'd.device_id')
                ->orderByDesc('log.order_id');
        }

        if ($search !== '') {
            if ($invalidSearch) {
                $query->whereRaw('1 = 0');
            } elseif ($orderId !== null) {
                $query->where('o.orderId', $orderId);
            } else {
                $query->where($tab === 'blocked' ? 'ip' : 'log.ip', $ip);
            }
        }

        $entries = $query->simplePaginate(30)->appends(['tab' => $tab, 'q' => $search, 'device' => $device]);
        [$ipPatterns, $devicePatterns] = $canSearchByOrderId
            ? $this->connectionPatterns($entries->getCollection())
            : [collect(), collect()];
        $deviceOrderIds = $tab === 'devices' && $device === null
            ? $this->recentDeviceOrders($entries->getCollection())
            : collect();

        return response()->view('admin.customer.order-ip-logs', compact(
            'entries', 'tab', 'search', 'invalidSearch', 'hasSearch', 'canSearchByOrderId', 'device', 'deviceBlocked', 'ipPatterns', 'devicePatterns', 'deviceOrderIds'
        ))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function recentDeviceOrders(Collection $entries): Collection
    {
        $query = null;
        foreach ($entries as $entry) {
            $latest = DB::table('order_device_logs as d')
                ->join('orders as o', 'o.id', '=', 'd.order_id')
                ->where('d.device_id', $entry->device_id)
                ->whereNotNull('o.orderId')
                ->where('o.orderId', '<>', '')
                ->select('d.device_id', 'd.order_id', 'o.orderId')
                ->orderByDesc('d.order_id')->limit(self::DEVICE_ORDER_PREVIEW_LIMIT);
            // Limit each browser separately while fetching all previews in one query.
            $preview = DB::query()->fromSub($latest, 'recent_orders');
            $query = $query === null ? $preview : $query->unionAll($preview);
        }

        return $query === null ? collect() : $query->orderByDesc('order_id')->get()
            ->groupBy('device_id')->map(fn (Collection $orders) => $orders->pluck('orderId'));
    }

    private function connectionPatterns(Collection $entries): array
    {
        // Count full order history for just the IPs and browser IDs on this page.
        $ips = $entries->pluck('ip')->filter()->unique()->values();
        $devices = $entries->pluck('device_id')->filter()->unique()->values();

        $ipPatterns = $ips->isEmpty() ? collect() : DB::table('order_ip_logs as log')
            ->leftJoin('order_device_logs as d', 'd.order_id', '=', 'log.order_id')
            ->whereIn('log.ip', $ips)
            ->select('log.ip')
            ->selectRaw('COUNT(*) as order_count, COUNT(DISTINCT d.device_id) as device_count')
            ->groupBy('log.ip')->get()->keyBy('ip');

        $devicePatterns = $devices->isEmpty() ? collect() : DB::table('order_device_logs as d')
            ->leftJoin('order_ip_logs as log', 'log.order_id', '=', 'd.order_id')
            ->whereIn('d.device_id', $devices)
            ->select('d.device_id')
            ->selectRaw('COUNT(*) as order_count, COUNT(DISTINCT log.ip) as ip_count')
            ->groupBy('d.device_id')->get()->keyBy('device_id');

        return [$ipPatterns, $devicePatterns];
    }

    public function block(Request $request)
    {
        $ip = $this->validatedIp($request);

        DB::table('blocked_order_ips')->insertOrIgnore([
            'ip' => $ip,
            'blocked_by' => $request->attributes->get('verified_admin')->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.order-ip-logs', ['tab' => 'blocked'])->with('ip_status', "{$ip} is blocked from online checkout.");
    }

    public function unblock(Request $request)
    {
        $ip = $this->validatedIp($request);

        DB::table('blocked_order_ips')->where('ip', $ip)->delete();

        return redirect()->route('admin.order-ip-logs', ['tab' => 'blocked'])->with('ip_status', "The IP block for {$ip} has been removed.");
    }

    public function blockDevice(Request $request)
    {
        $id = $this->validatedDevice($request);
        DB::table('blocked_order_devices')->insertOrIgnore([
            'device_id' => $id,
            'blocked_by' => $request->attributes->get('verified_admin')->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.order-ip-logs', ['tab' => 'blocked-devices'])->with('ip_status', 'This browser is blocked from online checkout.');
    }

    public function unblockDevice(Request $request)
    {
        DB::table('blocked_order_devices')->where('device_id', $this->validatedDevice($request))->delete();

        return redirect()->route('admin.order-ip-logs', ['tab' => 'blocked-devices'])->with('ip_status', 'The browser block has been removed.');
    }

    private function validatedDevice(Request $request): string
    {
        $data = $request->validate(['device_id' => ['required', 'string', 'regex:' . self::DEVICE_ID_PATTERN]], [
            'device_id.regex' => 'Enter the full 32-character Browser ID from Device Logs.',
        ]);

        return strtolower($data['device_id']);
    }

    private function validatedIp(Request $request): string
    {
        $data = $request->validate(['ip' => ['required', 'string', 'ip', 'max:45']]);

        return OrderIp::normalize($data['ip']);
    }
}

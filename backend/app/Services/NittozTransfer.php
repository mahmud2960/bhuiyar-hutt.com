<?php

namespace App\Services;

use App\Models\NittozSetting;
use App\Models\Order;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

class NittozTransfer
{
    public function __construct(private NittozClient $api) {}

    public function saveOrder(int $id, array $edits): void
    {
        DB::transaction(function () use ($id, $edits) {
            $order = Order::query()->lockForUpdate()->findOrFail($id);
            $this->assertEditable($order);
            $items = $order->orderDetails()->without('product')->orderBy('id')->lockForUpdate()->get();
            $links = DB::table('nittoz_products')->whereIn('product_id', $items->pluck('product_id'))->get()->keyBy('product_id');
            foreach (['nittoz_unit_prices', 'nittoz_quantities', 'nittoz_sizes'] as $field) {
                if (isset($edits[$field]) && (count($edits[$field]) !== $items->count()
                    || $items->contains(fn ($item) => !array_key_exists($item->id, $edits[$field])))) {
                    throw new DomainException('The order items changed. Reload the order and try again.');
                }
            }
            $total = (int) $edits['area'] * 100 - self::cents($edits['discount'] ?? 0) - self::cents($order->advance);
            $quantity = 0;
            foreach ($items as $item) {
                $link = $links->get($item->product_id);
                if (!$link) {
                    throw new DomainException('This form can only save orders containing Nittoz products exclusively.');
                }
                $size = $item->size;
                if (array_key_exists($item->id, $edits['nittoz_sizes'] ?? [])) {
                    $size = $edits['nittoz_sizes'][$item->id];
                    $this->variantSku($link, $size, $item->color);
                }
                $qty = (int) ($edits['nittoz_quantities'][$item->id] ?? $item->qty);
                $price = self::cents($edits['nittoz_unit_prices'][$item->id]);
                $total += $price * $qty;
                $quantity += $qty;
                $item->forceFill(['qty' => $qty, 'price' => $price / 100, 'size' => $size])->save();
            }
            if (!$quantity || $total < 0 || $total > 99999999) {
                throw new DomainException('The order total is invalid. Review the prices, delivery charge and discount.');
            }
            $order->forceFill([
                'name' => $edits['name'], 'phone' => $edits['phone'], 'address' => $edits['address'],
                'pathao_special_note' => $edits['pathao_special_note'] ?? null,
                'area' => (int) $edits['area'], 'discount' => $edits['discount'] ?? null,
                'delivery_charge_type' => $edits['delivery_charge_type'] ?? $order->delivery_charge_type,
                'price' => $total / 100, 'qty' => $quantity,
            ])->save();
        });
    }

    public function send(NittozSetting $settings, int $id): void
    {
        try {
            $credentials = $settings->credentials;
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            throw new DomainException('Nittoz credentials cannot be decrypted. Recheck the server APP_KEY.');
        }
        if (!NittozSetting::validHost($settings->host) || empty($credentials['App-Key'])
            || empty($credentials['App-Secret']) || empty($credentials['Username'])) {
            throw new DomainException('Save valid Nittoz credentials before transferring.');
        }

        $payload = DB::transaction(function () use ($settings, $id) {
            $order = Order::query()->lockForUpdate()->findOrFail($id);
            $prior = DB::table('nittoz_transfers')->where('order_id', $id)->first();
            if ($prior && $prior->state !== 'rejected') {
                throw new DomainException($prior->state === 'sent' ? 'This order has already been transferred.'
                    : 'A previous transfer may have reached Nittoz. Check that invoice in Nittoz before taking any further action.');
            }
            $invoice = (string) $order->orderId;
            if ($invoice === '' || ($prior && $prior->invoice !== $invoice)) {
                throw new DomainException('The original order invoice number is required.');
            }
            $payload = $this->payload($order, $settings->host, $invoice);
            $transfer = ['invoice' => $invoice, 'state' => 'processing', 'updated_at' => now()];
            if ($prior) {
                DB::table('nittoz_transfers')->where('order_id', $id)->update($transfer);
            } else {
                DB::table('nittoz_transfers')->insert($transfer + ['order_id' => $id, 'created_at' => now()]);
            }
            return $payload;
        });

        try {
            $response = $this->api->place($settings, $payload);
        } catch (Throwable) {
            $this->updateState($id, 'unconfirmed');
            throw new DomainException('Nittoz did not confirm receipt. Check the invoice in Nittoz; do not submit it again blindly.');
        }

        if ($response->successful() && $response->json('status') === true
            && $response->json('invoice') === $payload['invoice_number']) {
            $deducted = $response->json('deducted');
            DB::transaction(function () use ($id, $deducted) {
                $order = Order::query()->lockForUpdate()->findOrFail($id);
                $order->forceFill(['order_status' => 'transferred', 'is_transferred' => true])->save();
                DB::table('nittoz_transfers')->where('order_id', $id)->update([
                    'state' => 'sent', 'deducted' => is_numeric($deducted) ? $deducted : null, 'updated_at' => now(),
                ]);
            });
            return;
        }

        $message = strtolower((string) $response->json('message', ''));
        $reason = match ($response->status()) {
            401 => 'Nittoz rejected the credentials. Correct them in Dropshipping Settings.',
            403 => 'Nittoz denied the request. Check the account approval and permissions.',
            404 => 'Nittoz could not find the product or endpoint. Check the catalogue and store domain.',
            422 => str_contains($message, 'invoice') || data_get($response->json(), 'errors.invoice_number') ? null : 'Nittoz rejected the order fields. Review the order, then try again.',
            400 => str_contains($message, 'balance') && !str_contains($message, 'invoice') ? 'Check your Nittoz balance before trying again.' : null,
            default => null,
        };
        $this->updateState($id, $reason === null ? 'unconfirmed' : 'rejected');
        throw new DomainException($reason ?? 'Transfer not confirmed. Check this invoice in Nittoz before attempting a new submission.');
    }

    private function updateState(int $id, string $state): void
    {
        DB::table('nittoz_transfers')->where('order_id', $id)->update(['state' => $state, 'updated_at' => now()]);
    }

    private static function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function assertEditable(Order $order): void
    {
        if ($order->is_transferred || $order->is_deleted || $order->consignmentId
            || DB::table('nittoz_transfers')->where('order_id', $order->id)->where('state', '!=', 'rejected')->exists()) {
            throw new DomainException('This order cannot be edited after fulfillment or while a transfer is unresolved.');
        }
    }

    private function variantSku(object $link, ?string $size, ?string $color): ?string
    {
        $normalize = static fn (?string $value) => in_array(strtolower(trim((string) $value)), ['', 'no size', 'no color'], true) ? '' : trim($value);
        $size = $normalize($size);
        $color = $normalize($color);
        $variants = json_decode($link->variants, true, 512, JSON_THROW_ON_ERROR);
        $sku = $variants ? NittozVariantPrices::sku($variants[$size] ?? null) : null;
        if ($color !== '' || ($variants ? !$sku : $size !== '')) {
            throw new DomainException('An order item does not match an imported Nittoz variant. Review the selected option.');
        }
        return $sku;
    }

    private function payload(Order $order, string $host, string $invoice): array
    {
        if ($order->is_transferred || $order->is_deleted || $order->consignmentId
            || in_array(strtolower((string) $order->order_status), ['transferred', 'shipping', 'on_the_way', 'delivered', 'cancel', 'cancelled', 'canceled', 'returned', 'return', 'fake', 'fraud', 'deleted'], true)) {
            throw new DomainException('This order is ineligible for Nittoz transfer or already has a fulfillment record.');
        }
        $delivery = (float) $order->area;
        if ($delivery < 60 || floor($delivery) !== $delivery) {
            throw new DomainException('Nittoz requires an integer delivery charge of at least ৳60. This order was not sent and its total was not changed.');
        }
        if ((float) $order->advance !== 0.0 || strtolower(trim((string) $order->payment_type)) !== 'cod') {
            throw new DomainException('Only COD orders without an advance payment can be transferred to Nittoz.');
        }
        if (blank($order->name) || blank($order->phone) || blank($order->address) || mb_strlen($order->phone) > 20) {
            throw new DomainException('Save the customer name, delivery address and a phone number no longer than 20 characters before transferring.');
        }
        $items = $order->orderDetails()->without('product')->orderBy('id')->lockForUpdate()->get();
        $mapped = DB::table('nittoz_products')->whereIn('product_id', $items->pluck('product_id'))->get()->keyBy('product_id');
        $products = [];
        $discountCents = self::cents($order->discount);
        $inCents = (int) round($delivery * 100) - $discountCents;
        foreach ($items as $item) {
            $link = $mapped->get($item->product_id);
            $unitPrice = $item->price;
            if (!$link || $link->host !== $host || $item->qty < 1 || !is_numeric($unitPrice) || $unitPrice < 0) {
                throw new DomainException('All items must be valid products imported from the configured Nittoz store. Mixed orders cannot be transferred.');
            }
            $product = ['id' => (int) $link->external_id, 'qty' => (int) $item->qty, 'price' => round((float) $unitPrice, 2)];
            if ($sku = $this->variantSku($link, $item->size, $item->color)) {
                $product['variant_sku'] = $sku;
            }
            $products[] = $product;
            $inCents += (int) round($product['price'] * 100) * $product['qty'];
        }
        if (!$products || $discountCents < 0 || $inCents < 0 || $inCents > 99999999
            || $inCents !== self::cents($order->price)) {
            throw new DomainException('Nittoz would calculate a different COD total. Review item prices, delivery and discount before transfer.');
        }
        return [
            'invoice_number' => $invoice, 'customer_name' => $order->name, 'customer_phone' => $order->phone,
            'customer_address' => $order->address, 'price' => $inCents / 100, 'delivery_cost' => (int) $delivery,
            'discount' => $discountCents / 100, 'payment_type' => 'cod', 'products' => $products,
            'delivery_charge_type' => $order->delivery_charge_type, 'special_notes' => $order->pathao_special_note,
        ];
    }
}

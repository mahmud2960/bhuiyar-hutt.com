<?php

namespace App\Support;

class OrderStatus
{
    public const LABELS = [
        'pending' => 'Pending',
        'pending payment' => 'Pending Payment',
        'customer confirm' => 'Customer Confirmed',
        'hold' => 'On Hold',
        'schedule delivery' => 'Scheduled Delivery',
        'stock out' => 'Out of Stock',
        'pending invoice' => 'Pending Invoice',
        'invoice checked' => 'Invoice Checked',
        'invoiced' => 'Invoiced',
        'shipping' => 'Shipping',
        'on the way' => 'On the Way',
        'complete' => 'Complete',
        'delivered' => 'Delivered',
        'paid' => 'Paid',
        'cancel' => 'Cancelled',
        'request return' => 'Return Requested',
        'return' => 'Returned',
        'damage' => 'Damaged',
        'missing' => 'Missing',
    ];

    // Keep historical labels for reporting and tracking, but offer only the
    // statuses needed for current fulfillment and payment workflows.
    private const EDITABLE = [
        'pending', 'pending payment', 'hold', 'shipping', 'on the way', 'complete',
        'delivered', 'paid', 'cancel', 'return',
    ];

    public static function editableOptions(): array
    {
        return array_intersect_key(self::LABELS, array_flip(self::EDITABLE));
    }

    public static function label(?string $status): string
    {
        $status = strtolower(trim((string) $status));

        return self::LABELS[$status] ?? match ($status) {
            'transferred' => 'Transferred', // Applied by the actual transfer workflow.
            '' => 'Pending',
            default => ucfirst($status),
        };
    }
}

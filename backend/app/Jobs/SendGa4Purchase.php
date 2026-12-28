<?php

namespace App\Jobs;

use App\Services\Ga4PurchaseSender;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendGa4Purchase
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $orderId;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
        $this->onConnection('sync');
    }

    public function handle(Ga4PurchaseSender $sender): void
    {
        $sender->send($this->orderId);
    }
}

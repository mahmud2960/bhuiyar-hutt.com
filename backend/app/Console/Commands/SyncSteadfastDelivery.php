<?php

namespace App\Console\Commands;

use App\Services\SteadfastDeliverySync;
use Illuminate\Console\Command;

class SyncSteadfastDelivery extends Command
{
    protected $signature = 'orders:sync-steadfast';

    protected $description = 'Sync Steadfast shipping, transit and delivery statuses';

    public function handle(SteadfastDeliverySync $sync): int
    {
        [$updated, $error] = $sync->reconcile();
        $this->info("Steadfast order statuses updated: {$updated}");

        if ($error !== null) {
            $this->warn($error);

            return 1;
        }

        return 0;
    }
}

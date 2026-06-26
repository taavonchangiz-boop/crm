<?php

namespace Modules\WooBridge\Observers;

use Modules\Core\Entities\Product;
use Modules\WooBridge\Jobs\PushProductStock;
use Modules\WooBridge\Support\SyncGuard;

class ProductObserver
{
    public function updated(Product $product): void
    {
        if (SyncGuard::isMuted()) {
            return;
        }
        if ($product->wasChanged('stock')) {
            PushProductStock::dispatch($product->id);
        }
    }
}

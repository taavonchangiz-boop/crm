<?php

namespace Modules\Core\Services;

use Modules\Core\Entities\Order;
use Modules\Core\Entities\Product;
use Modules\Loyalty\Services\LoyaltyService;

class OrderLifecycleService
{
    public function sync(Order $order): void
    {
        $order->loadMissing(['items', 'customer']);

        $shouldDeduct = in_array($order->status, ['processing', 'completed'], true);
        $shouldRestore = in_array($order->status, ['cancelled', 'refunded', 'failed'], true);

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $product = Product::find($item->product_id);
            if (! $product) {
                continue;
            }

            $meta = is_array($item->meta) ? $item->meta : [];
            $inventoryState = (string) ($meta['وضعیت_موجودی'] ?? 'ثبت_نشده');
            $qty = max(1, (int) ($item->qty ?? 1));

            if ($shouldDeduct && $inventoryState !== 'کم_شده') {
                $product->applyMovement(
                    'out',
                    $qty,
                    'کسر خودکار بابت سفارش شماره ' . ($order->number ?: $order->id),
                    null
                );

                $meta['وضعیت_موجودی'] = 'کم_شده';
                $meta['زمان_کسر_موجودی'] = now()->toDateTimeString();
                unset($meta['زمان_برگشت_موجودی']);
                $item->update(['meta' => $meta]);
                continue;
            }

            if ($shouldRestore && $inventoryState === 'کم_شده') {
                $product->applyMovement(
                    'in',
                    $qty,
                    'برگشت خودکار بابت سفارش شماره ' . ($order->number ?: $order->id),
                    null
                );

                $meta['وضعیت_موجودی'] = 'برگشت_داده_شد';
                $meta['زمان_برگشت_موجودی'] = now()->toDateTimeString();
                $item->update(['meta' => $meta]);
            }
        }

        if ($order->customer) {
            $loyalty = app(LoyaltyService::class);
            if ($shouldDeduct) {
                $loyalty->onPurchase($order);
            } elseif ($shouldRestore) {
                $loyalty->rollbackPurchase($order);
            }
            $order->customer->recalcLifetimeValue();
        }
    }
}

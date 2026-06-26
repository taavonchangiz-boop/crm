<?php

namespace Modules\WooBridge\Services;

use Modules\Core\Entities\Order;
use Modules\Core\Entities\Product;
use Modules\WooBridge\Entities\IdMap;
use Modules\WooBridge\Entities\SyncLog;
use Modules\WooBridge\Entities\WooConnection;
use Modules\WooBridge\Support\WooClient;

/**
 * همگام‌سازی خروجی (از سامانه به ووکامرس).
 */
class OutboundSync
{
    private function toWooStatus(string $crmStatus): string
    {
        return match ($crmStatus) {
            'completed' => 'completed',
            'processing' => 'processing',
            'on_hold' => 'on-hold',
            'cancelled' => 'cancelled',
            'refunded' => 'refunded',
            'failed' => 'failed',
            default => 'pending',
        };
    }

    public function pushOrderStatus(Order $order): void
    {
        $maps = IdMap::where('entity', 'order')->where('crm_id', $order->id)->get();

        foreach ($maps as $map) {
            $connection = WooConnection::find($map->connection_id);
            if (! $connection || ! $connection->is_active || ! $connection->hasApiCredentials()) {
                continue;
            }

            $log = SyncLog::create([
                'connection_id' => $connection->id,
                'entity' => 'order',
                'woo_id' => $map->woo_id,
                'direction' => 'out',
                'status' => 'pending',
                'payload' => [
                    'status' => $order->status,
                    'order_number' => $order->number,
                ],
            ]);

            try {
                (new WooClient($connection))->updateOrderStatus(
                    $map->woo_id,
                    $this->toWooStatus($order->status)
                );
                $log->update(['status' => 'success', 'error' => null]);
                $connection->update(['last_sync_at' => now()]);
            } catch (\Throwable $e) {
                $log->update(['status' => 'failed', 'error' => 'در برگرداندن وضعیت سفارش به ووکامرس خطا پیش آمد: ' . $e->getMessage()]);
            }
        }
    }

    public function pushProductStock(Product $product): void
    {
        $maps = IdMap::where('entity', 'product')->where('crm_id', $product->id)->get();

        foreach ($maps as $map) {
            $connection = WooConnection::find($map->connection_id);
            if (! $connection || ! $connection->is_active || ! $connection->hasApiCredentials()) {
                continue;
            }

            $log = SyncLog::create([
                'connection_id' => $connection->id,
                'entity' => 'product',
                'woo_id' => $map->woo_id,
                'direction' => 'out',
                'status' => 'pending',
                'payload' => [
                    'stock' => $product->stock,
                    'name' => $product->name,
                    'sku' => $product->sku,
                ],
            ]);

            try {
                (new WooClient($connection))->updateProductStock($map->woo_id, (int) $product->stock);
                $log->update(['status' => 'success', 'error' => null]);
                $connection->update(['last_sync_at' => now()]);
            } catch (\Throwable $e) {
                $log->update(['status' => 'failed', 'error' => 'در برگرداندن موجودی کالا به ووکامرس خطا پیش آمد: ' . $e->getMessage()]);
            }
        }
    }
}

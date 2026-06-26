<?php

namespace Modules\WooBridge\Services;

use Modules\Core\Entities\Product;
use Modules\WooBridge\Entities\IdMap;
use Modules\WooBridge\Support\SyncGuard;

class ProductSync
{
    public function upsert(int $connectionId, array $woo): Product
    {
        $wooId = (int) ($woo['id'] ?? 0);

        return SyncGuard::muted(function () use ($connectionId, $woo, $wooId) {
            $product = null;
            if ($wooId) {
                $crmId = IdMap::resolveCrmId($connectionId, 'product', $wooId);
                if ($crmId) {
                    $product = Product::find($crmId);
                }
            }
            if (! $product && ! empty($woo['sku'])) {
                $product = Product::where('sku', $woo['sku'])->first();
            }
            if (! $product && empty($woo['sku']) && ! empty($woo['name'])) {
                $sameNameCount = Product::where('name', $woo['name'])->count();
                if ($sameNameCount === 1) {
                    $product = Product::where('name', $woo['name'])->first();
                }
            }
            $product ??= new Product();

            $product->sku   = $woo['sku'] ?? $product->sku;
            $product->name  = $woo['name'] ?? ($product->name ?? 'محصول');
            $product->price = (float) ($woo['price'] ?? ($woo['regular_price'] ?? 0));
            $product->stock = isset($woo['stock_quantity']) ? (int) $woo['stock_quantity'] : $product->stock;
            $product->save();

            if ($wooId) {
                IdMap::link($connectionId, 'product', $wooId, $product->id);
            }

            return $product;
        });
    }
}

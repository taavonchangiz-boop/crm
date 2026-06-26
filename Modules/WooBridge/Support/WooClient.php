<?php

namespace Modules\WooBridge\Support;

use GuzzleHttp\Client;
use Modules\WooBridge\Entities\WooConnection;

/**
 * کلاینت ارتباط با ووکامرس.
 * برای دریافت اطلاعات، بررسی اتصال و برگرداندن وضعیت سفارش یا موجودی کالا استفاده می‌شود.
 */
class WooClient
{
    private Client $http;

    public function __construct(private WooConnection $connection)
    {
        $this->http = new Client([
            'base_uri' => rtrim($connection->store_url, '/') . '/wp-json/wc/v3/',
            'auth' => [$connection->consumer_key, $connection->consumer_secret],
            'timeout' => 25,
            'connect_timeout' => 10,
            'force_ip_resolve' => 'v4',
            'http_errors' => true,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'MoshtariYar-WooBridge/1.0',
            ],
        ]);
    }

    public function get(string $path, array $query = []): array
    {
        $res = $this->http->get($path, ['query' => $query]);
        return json_decode((string) $res->getBody(), true) ?: [];
    }

    /** خواندن صفحه‌ای سفارش‌ها */
    public function getOrders(int $page = 1, int $perPage = 50): array
    {
        return $this->get('orders', [
            'page' => $page,
            'per_page' => $perPage,
            'orderby' => 'id',
            'order' => 'asc',
        ]);
    }

    public function getCustomers(int $page = 1, int $perPage = 50): array
    {
        return $this->get('customers', [
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function getProducts(int $page = 1, int $perPage = 50): array
    {
        return $this->get('products', [
            'page' => $page,
            'per_page' => $perPage,
            'orderby' => 'id',
            'order' => 'asc',
        ]);
    }

    /** برگرداندن وضعیت سفارش به ووکامرس */
    public function updateOrderStatus(int $wooOrderId, string $status): array
    {
        $res = $this->http->put("orders/{$wooOrderId}", [
            'json' => ['status' => $status],
        ]);

        return json_decode((string) $res->getBody(), true) ?: [];
    }

    /** برگرداندن موجودی کالا به ووکامرس */
    public function updateProductStock(int $wooProductId, int $stock): array
    {
        $res = $this->http->put("products/{$wooProductId}", [
            'json' => ['stock_quantity' => $stock, 'manage_stock' => true],
        ]);

        return json_decode((string) $res->getBody(), true) ?: [];
    }
}

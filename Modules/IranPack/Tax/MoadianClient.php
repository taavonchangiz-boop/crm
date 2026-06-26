<?php

namespace Modules\IranPack\Tax;

use GuzzleHttp\Client;
use Modules\IranPack\Entities\TaxInvoice;

/**
 * کلاینت اتصال به سامانهٔ مودیان (پایانه‌های فروشگاهی).
 *
 * فرایند واقعی سامانه مودیان شامل این مراحل است:
 *   1) دریافت nonce و توکن از سرور مودیان
 *   2) ساخت صورت‌حساب استاندارد، امضای دیجیتال با کلید خصوصی، و رمزنگاری
 *   3) ارسال به endpoint مربوطه و دریافت reference_number
 *   4) استعلام وضعیت (inquiry) با reference_number
 *
 * این کلاس ساختار و قلاب‌ها (hooks) را فراهم می‌کند؛ بخش امضای دیجیتال و
 * رمزنگاری باید مطابق مستندات روز سامانه (tp.tax.gov.ir) تکمیل شود.
 * توصیه: در عمل از یک «شرکت معتمد مالیاتی (سرویس واسط)» استفاده شود که
 * فقط نیاز به یک API Key دارد و پیچیدگی امضا را خودش انجام می‌دهد.
 */
class MoadianClient
{
    private string $base;
    private string $memoryId;
    private ?string $privateKeyPath;
    private Client $http;

    public function __construct()
    {
        $this->base = rtrim((string) env('MOADIAN_BASE_URL', 'https://tp.tax.gov.ir'), '/');
        $this->memoryId = (string) env('MOADIAN_MEMORY_ID', '');
        $this->privateKeyPath = env('MOADIAN_PRIVATE_KEY_PATH');
        $this->http = new Client(['base_uri' => $this->base . '/', 'timeout' => 30]);
    }

    public function memoryId(): string
    {
        return $this->memoryId;
    }

    /** آیا اتصال پیکربندی شده است؟ */
    public function isConfigured(): bool
    {
        return $this->memoryId !== '' && $this->privateKeyPath && is_file($this->privateKeyPath);
    }

    /** دریافت nonce از سامانه (برای ساخت توکن) */
    public function getNonce(): ?string
    {
        try {
            $res = $this->http->get('req/api/self-tsp/sync/GET_TOKEN', [
                'query' => ['timeToLive' => 30],
            ]);
            $data = json_decode((string) $res->getBody(), true);
            return $data['result']['nonce'] ?? ($data['nonce'] ?? null);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ارسال صورت‌حساب به سامانه.
     * در حالت پیکربندی‌نشده، یک خطای روشن برمی‌گرداند تا UI پیام مناسب نشان دهد.
     */
    public function sendInvoice(TaxInvoice $invoice): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException(
                'اتصال سامانه مودیان پیکربندی نشده است. MOADIAN_MEMORY_ID و کلید خصوصی را در .env تنظیم کنید.'
            );
        }

        // ساخت بستهٔ استاندارد، امضا و رمزنگاری
        $packet = $this->buildPacket($invoice);
        $signed = $this->sign($packet);

        $res = $this->http->post('req/api/self-tsp/async/normal-enqueue', [
            'headers' => ['Content-Type' => 'application/json'],
            'json'    => $signed,
        ]);

        return json_decode((string) $res->getBody(), true) ?: [];
    }

    /** استعلام وضعیت صورت‌حساب با شمارهٔ مرجع */
    public function inquiry(string $referenceNumber): array
    {
        $res = $this->http->get('req/api/self-tsp/sync/inquiry-by-reference-id', [
            'query' => ['referenceIds' => $referenceNumber],
        ]);

        return json_decode((string) $res->getBody(), true) ?: [];
    }

    /** ساخت بستهٔ صورت‌حساب به فرمت مودیان */
    private function buildPacket(TaxInvoice $invoice): array
    {
        return [
            'header' => [
                'taxid'   => $invoice->tax_id,
                'indatim' => optional($invoice->issued_at)->getTimestamp() * 1000,
                'inty'    => $invoice->invoice_type,
                'inp'     => $invoice->invoice_pattern,
                'setm'    => $invoice->settlement_type,
                'tprdis'  => (int) $invoice->total_amount,
                'tdis'    => (int) $invoice->discount,
                'tadis'   => (int) ($invoice->total_amount - $invoice->discount),
                'tvam'    => (int) $invoice->vat_amount,
                'tbill'   => (int) $invoice->payable,
            ],
            'body' => $invoice->items ?? [],
        ];
    }

    /** امضای دیجیتال بسته (نیازمند کلید خصوصی) */
    private function sign(array $packet): array
    {
        // محل امضای واقعی: با openssl_sign و کلید خصوصی + ساخت JWS.
        // اینجا ساختار را برمی‌گردانیم تا در اتصال واقعی تکمیل شود.
        return [
            'payload'   => $packet,
            'memoryId'  => $this->memoryId,
            'signature' => null, // TODO: تولید امضای JWS مطابق مستندات روز
        ];
    }
}

<?php

namespace Modules\IranPack\Sms;

use GuzzleHttp\Client;
use Modules\IranPack\Contracts\SmsProvider;
use Modules\Core\Entities\Setting;

/**
 * پنل پیامک SMS.IR (نسخهٔ API v1).
 * پیش‌فرض برنامه.
 */
class SmsIrProvider implements SmsProvider
{
    private string $apiKey;
    private string $lineNumber;
    private Client $http;

    public function __construct()
    {
        $this->apiKey     = (string) Setting::get('smsir_api_key', env('SMSIR_API_KEY', ''));
        $this->lineNumber = (string) Setting::get('smsir_line_number', env('SMSIR_LINE_NUMBER', ''));
        $this->http = new Client([
            'base_uri' => 'https://api.sms.ir/v1/',
            'timeout'  => 20,
            'headers'  => [
                'X-API-KEY'    => $this->apiKey,
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    public function send(string $to, string $message): bool
    {
        $res = $this->http->post('send/bulk', [
            'json' => [
                'lineNumber'  => $this->lineNumber,
                'messageText' => $message,
                'mobiles'     => [$to],
            ],
        ]);
        $data = json_decode((string) $res->getBody(), true);

        return (int) ($data['status'] ?? 0) === 1;
    }

    /** ارسال با الگو (Verify/Pattern) — tokens به‌صورت name=>value */
    public function sendPattern(string $to, string $patternCode, array $tokens): bool
    {
        $parameters = [];
        foreach ($tokens as $name => $value) {
            $parameters[] = ['name' => (string) $name, 'value' => (string) $value];
        }

        $res = $this->http->post('send/verify', [
            'json' => [
                'mobile'     => $to,
                'templateId' => (int) $patternCode,
                'parameters' => $parameters,
            ],
        ]);
        $data = json_decode((string) $res->getBody(), true);

        return (int) ($data['status'] ?? 0) === 1;
    }
}

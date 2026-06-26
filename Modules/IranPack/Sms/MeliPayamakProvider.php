<?php

namespace Modules\IranPack\Sms;

use GuzzleHttp\Client;
use Modules\IranPack\Contracts\SmsProvider;
use Modules\Core\Entities\Setting;

/**
 * پنل پیامک ملی‌پیامک (melipayamak.com) — REST API.
 */
class MeliPayamakProvider implements SmsProvider
{
    private string $username;
    private string $password;
    private string $from;
    private Client $http;

    public function __construct()
    {
        $this->username = (string) Setting::get('melipayamak_username', env('MELIPAYAMAK_USERNAME', ''));
        $this->password = (string) Setting::get('melipayamak_password', env('MELIPAYAMAK_PASSWORD', ''));
        $this->from     = (string) Setting::get('melipayamak_from', env('MELIPAYAMAK_FROM', ''));
        $this->http = new Client(['timeout' => 20]);
    }

    public function send(string $to, string $message): bool
    {
        $res = $this->http->post('https://rest.payamak-panel.com/api/SendSMS/SendSMS', [
            'form_params' => [
                'username' => $this->username,
                'password' => $this->password,
                'to'       => $to,
                'from'     => $this->from,
                'text'     => $message,
            ],
        ]);
        $data = json_decode((string) $res->getBody(), true);

        // RetStatus = 1 یعنی موفق
        return (int) ($data['RetStatus'] ?? 0) === 1;
    }

    /** ارسال با الگو (Shared Service / BaseServiceNumber) */
    public function sendPattern(string $to, string $patternCode, array $tokens): bool
    {
        $res = $this->http->post('https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber', [
            'form_params' => [
                'username' => $this->username,
                'password' => $this->password,
                'to'       => $to,
                'bodyId'   => (int) $patternCode,
                'text'     => implode(';', array_values($tokens)),
            ],
        ]);
        $data = json_decode((string) $res->getBody(), true);

        return isset($data['Value']) && (int) $data['Value'] > 0;
    }
}

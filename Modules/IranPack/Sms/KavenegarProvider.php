<?php

namespace Modules\IranPack\Sms;

use GuzzleHttp\Client;
use Modules\IranPack\Contracts\SmsProvider;
use Modules\Core\Entities\Setting;

class KavenegarProvider implements SmsProvider
{
    private string $apiKey;
    private string $sender;
    private Client $http;

    public function __construct()
    {
        $this->apiKey = (string) Setting::get('kavenegar_api_key', env('KAVENEGAR_API_KEY', ''));
        $this->sender = (string) Setting::get('kavenegar_sender', env('KAVENEGAR_SENDER', ''));
        $this->http = new Client(['timeout' => 20]);
    }

    public function send(string $to, string $message): bool
    {
        $url = "https://api.kavenegar.com/v1/{$this->apiKey}/sms/send.json";
        $res = $this->http->post($url, [
            'form_params' => [
                'receptor' => $to,
                'sender'   => $this->sender,
                'message'  => $message,
            ],
        ]);
        $data = json_decode((string) $res->getBody(), true);

        return ($data['return']['status'] ?? 0) === 200;
    }

    public function sendPattern(string $to, string $patternCode, array $tokens): bool
    {
        $url = "https://api.kavenegar.com/v1/{$this->apiKey}/verify/lookup.json";
        $params = ['receptor' => $to, 'template' => $patternCode];
        $i = 1;
        foreach ($tokens as $value) {
            $params['token' . ($i === 1 ? '' : $i)] = $value;
            $i++;
        }
        $res = $this->http->post($url, ['form_params' => $params]);
        $data = json_decode((string) $res->getBody(), true);

        return ($data['return']['status'] ?? 0) === 200;
    }
}

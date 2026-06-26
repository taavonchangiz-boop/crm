<?php

namespace Modules\IranPack\Managers;

use Modules\IranPack\Contracts\SmsProvider;
use Modules\IranPack\Sms\SmsIrProvider;
use Modules\IranPack\Sms\MeliPayamakProvider;
use Modules\IranPack\Sms\KavenegarProvider;
use Modules\Core\Entities\Setting;

/**
 * مدیریت پنل‌های پیامک ایرانی.
 * پنل‌های موجود: SMS.IR، ملی‌پیامک، کاوه‌نگار.
 * پیش‌فرض: SMS.IR
 */
class SmsManager
{
    public const PROVIDERS = [
        'smsir'        => SmsIrProvider::class,
        'melipayamak'  => MeliPayamakProvider::class,
        'kavenegar'    => KavenegarProvider::class,
    ];

    public function driver(?string $name = null): SmsProvider
    {
        $name = $name ?: $this->default();

        if (! isset(self::PROVIDERS[$name])) {
            throw new \InvalidArgumentException("پنل پیامک [{$name}] پشتیبانی نمی‌شود.");
        }

        return app(self::PROVIDERS[$name]);
    }

    public function default(): string
    {
        return (string) Setting::get('sms_default', env('SMS_DEFAULT', 'smsir'));
    }

    public function available(): array
    {
        return [
            'smsir'       => 'SMS.IR',
            'melipayamak' => 'ملی‌پیامک',
            'kavenegar'   => 'کاوه‌نگار',
        ];
    }

    /** میانبر ارسال با پنل پیش‌فرض */
    public function send(string $to, string $message): bool
    {
        return $this->driver()->send($to, $message);
    }
}

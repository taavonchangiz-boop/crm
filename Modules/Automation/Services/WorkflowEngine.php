<?php

namespace Modules\Automation\Services;

use Illuminate\Support\Facades\Schema;
use Modules\Core\Entities\Order;
use Modules\Core\Support\Money;
use Modules\Core\Support\Num;
use Modules\Automation\Entities\Workflow;
use Modules\IranPack\Managers\SmsManager;

/**
 * موتور اتوماسیون: قوانین تعریف‌شده در دیتابیس (workflows) را اجرا می‌کند.
 * مدل: رویداد → اقدام. متن پیام از طریق placeholder شخصی‌سازی می‌شود.
 */
class WorkflowEngine
{
    /** هنگام همگام‌سازی/تغییر سفارش */
    public function onOrderSynced(Order $order, array $woo = []): void
    {
        $event = match ($order->status) {
            'completed'  => 'order.completed',
            'processing' => 'order.processing',
            'cancelled'  => 'order.cancelled',
            default      => null,
        };
        if ($event) {
            $this->fire($event, $order);
            if ($order->customer) {
                app(JourneyEngine::class)->startForEvent($event, $order->customer, $order);
            }
        }
    }

    /** اجرای رویداد پرداخت موفق */
    public function onPaymentPaid(Order $order): void
    {
        $this->fire('payment.paid', $order);
        if ($order->customer) {
            app(JourneyEngine::class)->startForEvent('payment.paid', $order->customer, $order);
        }
    }

    public function onCustomerRegistered(\Modules\Core\Entities\Customer $customer): void
    {
        app(JourneyEngine::class)->startForEvent('customer.registered', $customer, null);
    }

    /** اجرای همهٔ workflowهای فعالِ یک رویداد */
    public function fire(string $event, Order $order): void
    {
        // اگر جدول هنوز ساخته نشده (قبل از migrate) خطا ندهد
        if (! Schema::hasTable('workflows')) {
            $this->fallback($event, $order);
            return;
        }

        $workflows = Workflow::where('event', $event)
            ->where('is_active', true)
            ->where(function($q){ $q->whereNull('type')->orWhere('type', 'simple'); })
            ->get();

        if ($workflows->isEmpty()) {
            $this->fallback($event, $order);
            return;
        }

        foreach ($workflows as $wf) {
            if ($wf->trigger_segment_id && ! $order->customer?->segments()->where('segments.id', $wf->trigger_segment_id)->exists()) {
                continue;
            }
            try {
                $message = $this->render($wf->template ?? '', $order);
                $phone = $order->customer->phone ?? null;

                if ($wf->action === 'sms' && $phone) {
                    app(SmsManager::class)->send($phone, $message);
                } elseif ($wf->action === 'messenger' && $phone) {
                    // ارسال در پیام‌رسان‌ها (یک کانال یا همهٔ کانال‌های فعال)
                    $channel = $wf->channel ?: 'all';
                    if ($channel === 'all') {
                        \Modules\IranPack\Messaging\MessagingChannels::broadcast($phone, $message);
                    } else {
                        \Modules\IranPack\Messaging\MessagingChannels::sendVia($channel, $phone, $message);
                    }
                } elseif ($wf->action === 'email' && ($email = $order->customer->email ?? null)) {
                    \Illuminate\Support\Facades\Mail::raw($message, fn ($m) => $m->to($email)->subject(config('brand.name')));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** قانون پیش‌فرض اگر هیچ workflow تعریف نشده باشد */
    private function fallback(string $event, Order $order): void
    {
        if ($event !== 'order.completed') return;
        $phone = $order->customer->phone ?? null;
        if (! $phone) return;
        try {
            $brand = config('brand.name', 'همدم');
            app(SmsManager::class)->send(
                $phone,
                "سفارش شما با شماره {$order->number} با موفقیت تکمیل شد. سپاس از خرید شما. | {$brand}"
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** جایگزینی placeholderها در متن قالب */
    private function render(string $template, Order $order): string
    {
        $statusLabels = [
            'pending' => 'در انتظار',
            'processing' => 'در حال آماده‌سازی',
            'completed' => 'تکمیل‌شده',
            'on_hold' => 'معلق',
            'cancelled' => 'لغو شده',
            'refunded' => 'مرجوعی',
            'failed' => 'ناموفق',
        ];

        $member = $order->customer_id ? \Modules\Loyalty\Entities\LoyaltyMember::where('customer_id', $order->customer_id)->first() : null;
        $lastOrder = $order->customer?->orders()->latest('placed_at')->first();
        $segment = $order->customer ? \Modules\Core\Services\Insights::segment(\Modules\Core\Services\Insights::rfm($order->customer))[0] : '';
        $referralLink = $member?->referral_link ?: route('club.register');

        $map = [
            '{order}'   => Num::fa($order->number),
            '{سفارش}'   => Num::fa($order->number),
            '{name}'    => $order->customer->full_name ?? '',
            '{نام}'     => $order->customer->full_name ?? '',
            '{total}'   => Money::show((float) $order->total),
            '{مبلغ}'    => Money::show((float) $order->total),
            '{status}'  => $statusLabels[$order->status] ?? $order->status,
            '{وضعیت}'   => $statusLabels[$order->status] ?? $order->status,
            '{brand}'   => config('brand.name', 'همدم'),
            '{برند}'    => config('brand.name', 'همدم'),
            '{points}' => $member ? Num::fa(number_format($member->points_lifetime)) : '۰',
            '{امتیاز}' => $member ? Num::fa(number_format($member->points_lifetime)) : '۰',
            '{wallet}' => $member ? Money::show($member->wallet_balance) : '۰',
            '{کیف_پول}' => $member ? Money::show($member->wallet_balance) : '۰',
            '{referral_link}' => $referralLink,
            '{لینک_دعوت}' => $referralLink,
            '{segment}' => $segment,
            '{گروه}' => $segment,
            '{last_order}' => $lastOrder?->placed_at ? \Modules\Core\Support\Jalali::datetime($lastOrder->placed_at) : '—',
            '{آخرین_خرید}' => $lastOrder?->placed_at ? \Modules\Core\Support\Jalali::datetime($lastOrder->placed_at) : '—',
        ];
        $out = strtr($template, $map);
        return $out !== '' ? $out : "سفارش " . Num::fa($order->number) . " به‌روزرسانی شد.";
    }
}

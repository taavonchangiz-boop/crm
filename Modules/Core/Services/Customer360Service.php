<?php

namespace Modules\Core\Services;

use Modules\Core\Entities\Customer;
use Modules\Loyalty\Entities\LoyaltyMember;
use Modules\Automation\Entities\JourneyExecution;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

/**
 * سرویس پروفایل ۳۶۰ درجه مشتری
 * تمام منطق محاسباتی در اینجا متمرکز شده است.
 * روش اصولی: Service برای منطق، Partial برای نمایش
 */
class Customer360Service
{
    /**
     * داده‌های کامل ۳۶۰ برای یک مشتری
     */
    public function get360Data(Customer $customer): array
    {
        $customer->load(['orders', 'segments']);

        return [
            'customer'    => $customer,
            'stats'       => $this->getStats($customer),
            'rfm'         => $this->getRfmInfo($customer),
            'loyalty'     => $this->getLoyaltyInfo($customer),
            'journeys'    => $this->getActiveJourneys($customer),
            'timeline'    => $this->getTimeline($customer),
            'churn_risk'  => $this->calculateChurnRisk($customer),
            'quick_actions' => $this->getQuickActions($customer),
        ];
    }

    /**
     * آمار کلی
     */
    public function getStats(Customer $customer): array
    {
        $orders = $customer->orders()->whereIn('status', ['processing', 'completed'])->get();

        $totalValue = (float) $orders->sum('total');
        $count = $orders->count();
        $aov = $count > 0 ? round($totalValue / $count) : 0;

        $lastOrder = $customer->orders()
            ->whereIn('status', ['processing', 'completed'])
            ->latest('placed_at')
            ->first();

        $daysSince = $lastOrder && $lastOrder->placed_at 
            ? now()->diffInDays($lastOrder->placed_at) 
            : 999;

        return [
            'lifetime_value'      => $totalValue,
            'completed_orders'    => $customer->completed_orders_count ?? $customer->orders()->where('status', 'completed')->count(),
            'aov'                 => $aov,
            'days_since_purchase' => $daysSince,
            'total_orders'        => $customer->orders->count(),
            'active_orders'       => $customer->orders()->where('status', 'processing')->count(),
        ];
    }

    /**
     * اطلاعات RFM و سگمنت
     */
    public function getRfmInfo(Customer $customer): array
    {
        try {
            if (class_exists(Insights::class)) {
                $rfm = Insights::rfm($customer);
                [$segment, $color] = Insights::segment($rfm);
                $churn = Insights::churnRisk($rfm);

                return [
                    'score'    => $rfm['score'] ?? 0,
                    'r'        => $rfm['r'] ?? 0,
                    'f'        => $rfm['f'] ?? 0,
                    'm'        => $rfm['m'] ?? 0,
                    'segment'  => $segment,
                    'color'    => $color,
                    'churn'    => $churn,
                    'recency'  => $rfm['recency_days'] ?? 0,
                    'frequency'=> $rfm['frequency'] ?? 0,
                    'monetary' => $rfm['monetary'] ?? 0,
                ];
            }
        } catch (\Throwable $e) {
            // defensive
        }

        // fallback
        $days = $customer->getDaysSinceLastPurchase();
        $segment = $days > 90 ? 'کم‌فعال' : ($days > 30 ? 'عادی' : 'مشتری خوب');
        return [
            'score' => 0, 'r' => 0, 'f' => 0, 'm' => 0,
            'segment' => $segment,
            'color' => '#64748b',
            'churn' => $days > 60 ? 70 : 25,
            'recency' => $days,
            'frequency' => $customer->orders()->where('status', 'completed')->count(),
            'monetary' => (float) $customer->orders()->where('status', 'completed')->sum('total'),
        ];
    }

    /**
     * اطلاعات باشگاه وفاداری
     */
    public function getLoyaltyInfo(Customer $customer): array
    {
        $member = null;
        $badges = collect();
        $missions = collect();

        try {
            if (class_exists(LoyaltyMember::class)) {
                $member = LoyaltyMember::where('customer_id', $customer->id)->first();

                if ($member) {
                    // badges
                    if (method_exists($member, 'badges')) {
                        $badges = $member->badges()->with('badge')->latest('awarded_at')->take(5)->get();
                    }

                    // missions
                    if (method_exists($member, 'missionCompletions')) {
                        $missions = $member->missionCompletions()
                            ->with('mission')
                            ->latest()
                            ->take(3)
                            ->get();
                    }
                }
            }
        } catch (\Throwable $e) {
            // ignore if tables not ready
        }

        return [
            'member'   => $member,
            'badges'   => $badges,
            'missions' => $missions,
            'points'   => $member->points ?? 0,
            'tier'     => $member && $member->tier ? $member->tier->name : null,
        ];
    }

    /**
     * سفرهای فعال مشتری (از Automation)
     */
    public function getActiveJourneys(Customer $customer): Collection
    {
        try {
            if (class_exists(JourneyExecution::class)) {
                return JourneyExecution::where('customer_id', $customer->id)
                    ->whereIn('status', ['active', 'pending', 'running'])
                    ->with('workflow')
                    ->latest('updated_at')
                    ->take(6)
                    ->get();
            }
        } catch (\Throwable $e) {}

        return collect();
    }

    /**
     * تایم‌لاین فعالیت‌ها (سفارش‌ها + فعالیت‌ها)
     */
    public function getTimeline(Customer $customer): Collection
    {
        $timeline = collect();

        // سفارش‌ها
        try {
            $orders = $customer->orders()
                ->whereIn('status', ['processing', 'completed', 'shipped'])
                ->latest('placed_at')
                ->take(12)
                ->get();

            foreach ($orders as $order) {
                $timeline->push([
                    'type'      => 'order',
                    'date'      => $order->placed_at,
                    'title'     => 'سفارش #' . ($order->number ?? $order->id),
                    'amount'    => $order->total,
                    'status'    => $order->status,
                    'icon'      => '🛒',
                    'link'      => url('/app/orders/' . $order->id),
                    'id'        => 'order-' . $order->id,
                ]);
            }
        } catch (\Throwable $e) {}

        // فعالیت‌های ثبت‌شده
        try {
            if (method_exists($customer, 'activities')) {
                $activities = $customer->activities()
                    ->latest()
                    ->take(8)
                    ->get();

                foreach ($activities as $act) {
                    $timeline->push([
                        'type'      => 'activity',
                        'date'      => $act->created_at,
                        'title'     => $act->type ?? 'فعالیت',
                        'amount'    => null,
                        'status'    => $act->status ?? 'ثبت شده',
                        'icon'      => '📝',
                        'link'      => null,
                        'id'        => 'act-' . $act->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {}

        return $timeline->sortByDesc('date')->take(15);
    }

    /**
     * محاسبه ریسک ریزش
     */
    public function calculateChurnRisk(Customer $customer): int
    {
        try {
            if (class_exists(Insights::class)) {
                $rfm = Insights::rfm($customer);
                return Insights::churnRisk($rfm);
            }
        } catch (\Throwable $e) {}

        $days = $customer->getDaysSinceLastPurchase();
        $orderCount = $customer->orders()->where('status', 'completed')->count();

        if ($orderCount === 0) return 95;
        if ($days > 120) return 80;
        if ($days > 60) return 55;
        if ($days > 30) return 30;

        return 15;
    }

    /**
     * اقدامات سریع
     */
    public function getQuickActions(Customer $customer): array
    {
        return [
            [
                'label' => 'ارسال پیام',
                'url'   => url('/app/messages/create?customer_id=' . $customer->id),
                'icon'  => '✉️',
            ],
            [
                'label' => 'ثبت فعالیت',
                'url'   => '#',
                'icon'  => '📝',
                'onclick' => 'showActivityModal(' . $customer->id . ')',
            ],
            [
                'label' => 'تخصیص امتیاز',
                'url'   => '#',
                'icon'  => '⭐',
                'onclick' => 'awardPoints(' . $customer->id . ')',
            ],
            [
                'label' => 'ایجاد سفارش جدید',
                'url'   => url('/app/products'),
                'icon'  => '🛍️',
            ],
        ];
    }
}

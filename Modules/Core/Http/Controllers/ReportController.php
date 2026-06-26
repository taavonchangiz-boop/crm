<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Order;
use Modules\Core\Support\Jalali;
use Modules\Core\Support\Money;
use Modules\Core\Support\Num;
use Modules\IranPack\Entities\Payment;
use Modules\IranPack\Entities\TaxInvoice;
use Modules\Loyalty\Entities\LoyaltyMember;
use Modules\Loyalty\Entities\LoyaltyReferral;
use Modules\Loyalty\Entities\LoyaltyTransaction;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const REPORTS = [
        'sales_by_status' => 'فروش به تفکیک وضعیت سفارش',
        'sales_by_source' => 'فروش به تفکیک منبع',
        'top_customers' => 'پرفروش‌ترین مشتریان',
        'customers_by_src' => 'مشتریان به تفکیک منبع',
        'monthly_sales' => 'فروش ماهانه',
        'payments_by_gateway' => 'پرداخت‌ها به تفکیک درگاه',
        'tax_invoices_status' => 'فاکتورهای رسمی به تفکیک وضعیت',
        'loyalty_from_sales' => 'اثر فروش روی باشگاه مشتریان',
        'referral_sales' => 'فروش ناشی از معرفی دوستان',
        'orders_loyalty_effect' => 'سفارش‌های دارای اثر باشگاهی',
    ];

    public const ORDER_STATUSES = [
        'pending' => 'در انتظار پرداخت',
        'processing' => 'در حال انجام',
        'on_hold' => 'در انتظار بررسی',
        'on-hold' => 'در انتظار بررسی',
        'completed' => 'تکمیل‌شده',
        'cancelled' => 'لغوشده',
        'refunded' => 'مرجوع‌شده',
        'failed' => 'ناموفق',
    ];

    public const PAYMENT_STATUSES = [
        'pending' => 'در انتظار',
        'paid' => 'موفق',
        'failed' => 'ناموفق',
        'canceled' => 'لغوشده',
    ];

    public const GATEWAYS = [
        'zarinpal' => 'زرین‌پال',
        'zibal' => 'زیبال',
        'idpay' => 'آیدی‌پی',
        'nextpay' => 'نکست‌پی',
        'payping' => 'پی‌پینگ',
        'sadad' => 'سداد',
        'behpardakht' => 'به‌پرداخت',
        'saman' => 'سامان',
        'parsian' => 'پارسیان',
    ];

    public const TAX_STATUSES = [
        'draft' => 'پیش‌نویس',
        'queued' => 'در صف',
        'sent' => 'ارسال‌شده',
        'confirmed' => 'تأییدشده',
        'rejected' => 'رد شده',
        'failed' => 'ناموفق',
    ];

    public function index(Request $request)
    {
        $type = $request->get('type', 'sales_by_status');
        $from = Jalali::parse($request->get('from'));
        $to = Jalali::parse($request->get('to'))?->endOfDay();
        $rows = $this->build($type, $from, $to);

        return view('app.reports', [
            'reports' => self::REPORTS,
            'type' => $type,
            'rows' => $rows,
            'from' => $request->get('from'),
            'to' => $request->get('to'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'sales_by_status');
        $rows = $this->build($type, Jalali::parse($request->get('from')), Jalali::parse($request->get('to'))?->endOfDay());
        $name = $type . '.csv';

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if (! empty($rows)) {
                fputcsv($out, array_keys($rows[0]));
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
        ]);
    }

    private function orderBase(?\Carbon\Carbon $from, ?\Carbon\Carbon $to)
    {
        return Order::query()
            ->when($from, fn($q) => $q->where('placed_at', '>=', $from))
            ->when($to, fn($q) => $q->where('placed_at', '<=', $to));
    }

    private function paymentBase(?\Carbon\Carbon $from, ?\Carbon\Carbon $to)
    {
        return Payment::query()
            ->when($from, fn($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn($q) => $q->where('created_at', '<=', $to));
    }

    private function invoiceBase(?\Carbon\Carbon $from, ?\Carbon\Carbon $to)
    {
        return TaxInvoice::query()
            ->when($from, fn($q) => $q->where('issued_at', '>=', $from))
            ->when($to, fn($q) => $q->where('issued_at', '<=', $to));
    }

    private function build(string $type, ?\Carbon\Carbon $from = null, ?\Carbon\Carbon $to = null): array
    {
        return match ($type) {
            'sales_by_source' => $this->orderBase($from, $to)
                ->selectRaw('source as عنوان, COUNT(*) as تعداد, SUM(total) as مبلغ')
                ->groupBy('source')
                ->get()
                ->map(fn ($row) => (array) $row->getAttributes())
                ->all(),
            'top_customers' => Customer::orderByDesc('lifetime_value')->limit(20)->get(['full_name', 'phone', 'lifetime_value'])
                ->map(fn ($customer) => ['نام' => $customer->full_name, 'موبایل' => $customer->phone, 'ارزش' => $customer->lifetime_value])
                ->all(),
            'customers_by_src' => Customer::selectRaw('source as منبع, COUNT(*) as تعداد')
                ->groupBy('source')
                ->get()
                ->map(fn ($row) => (array) $row->getAttributes())
                ->all(),
            'monthly_sales' => $this->monthlySales($from, $to),
            'payments_by_gateway' => $this->paymentsByGateway($from, $to),
            'tax_invoices_status' => $this->taxInvoicesStatus($from, $to),
            'loyalty_from_sales' => $this->loyaltyFromSales($from, $to),
            'referral_sales' => $this->referralSales($from, $to),
            'orders_loyalty_effect' => $this->ordersLoyaltyEffect($from, $to),
            default => $this->salesByStatus($from, $to),
        };
    }

    private function salesByStatus(?\Carbon\Carbon $from, ?\Carbon\Carbon $to): array
    {
        $totalOrders = (clone $this->orderBase($from, $to))->count();
        $rows = $this->orderBase($from, $to)
            ->selectRaw('status, COUNT(*) as count_orders, SUM(total) as sum_total, AVG(total) as avg_total, MAX(placed_at) as last_order_at')
            ->groupBy('status')
            ->orderByDesc('sum_total')
            ->get();

        return $rows->map(function ($row) use ($totalOrders) {
            $status = (string) $row->status;
            return [
                'وضعیت' => self::ORDER_STATUSES[$status] ?? $status,
                'تعداد سفارش' => (int) $row->count_orders,
                'سهم از سفارش‌ها' => $totalOrders ? round(((int) $row->count_orders) * 100 / $totalOrders, 1) . '٪' : '۰٪',
                'مبلغ کل' => (float) $row->sum_total,
                'میانگین سفارش' => (float) $row->avg_total,
                'آخرین سفارش' => $row->last_order_at ? Jalali::datetime(\Carbon\Carbon::parse($row->last_order_at)) : '—',
            ];
        })->all();
    }

    private function monthlySales(?\Carbon\Carbon $from = null, ?\Carbon\Carbon $to = null): array
    {
        $rows = $this->orderBase($from, $to)
            ->selectRaw("DATE_FORMAT(placed_at,'%Y-%m') ym, COUNT(*) c, SUM(total) t")
            ->whereNotNull('placed_at')
            ->groupByRaw("DATE_FORMAT(placed_at,'%Y-%m')")
            ->orderByRaw("DATE_FORMAT(placed_at,'%Y-%m')")
            ->get();

        return $rows->map(function ($row) {
            [$year, $month] = explode('-', $row->ym);
            [$jy, $jm] = Jalali::toJalali((int) $year, (int) $month, 1);
            return ['ماه' => Jalali::monthName($jm) . ' ' . $jy, 'تعداد' => $row->c, 'مبلغ' => $row->t];
        })->all();
    }

    private function paymentsByGateway(?\Carbon\Carbon $from, ?\Carbon\Carbon $to): array
    {
        $rows = $this->paymentBase($from, $to)
            ->selectRaw('gateway, status, COUNT(*) as count_rows, SUM(amount) as total_amount, MAX(created_at) as last_row_at')
            ->groupBy('gateway', 'status')
            ->orderByDesc('total_amount')
            ->get();

        return $rows->map(function ($row) {
            return [
                'درگاه' => self::GATEWAYS[$row->gateway] ?? $row->gateway,
                'وضعیت' => self::PAYMENT_STATUSES[$row->status] ?? $row->status,
                'تعداد' => (int) $row->count_rows,
                'مبلغ کل' => (float) $row->total_amount,
                'آخرین مورد' => $row->last_row_at ? Jalali::datetime(\Carbon\Carbon::parse($row->last_row_at)) : '—',
            ];
        })->all();
    }

    private function taxInvoicesStatus(?\Carbon\Carbon $from, ?\Carbon\Carbon $to): array
    {
        $rows = $this->invoiceBase($from, $to)
            ->selectRaw('status, COUNT(*) as count_rows, SUM(total_amount) as total_amount, SUM(vat_amount) as total_vat, SUM(payable) as total_payable, MAX(issued_at) as last_issue_at')
            ->groupBy('status')
            ->orderByDesc('total_payable')
            ->get();

        return $rows->map(function ($row) {
            return [
                'وضعیت' => self::TAX_STATUSES[$row->status] ?? $row->status,
                'تعداد' => (int) $row->count_rows,
                'جمع مبلغ' => (float) $row->total_amount,
                'جمع مالیات' => (float) $row->total_vat,
                'جمع قابل پرداخت' => (float) $row->total_payable,
                'آخرین صدور' => $row->last_issue_at ? Jalali::datetime(\Carbon\Carbon::parse($row->last_issue_at)) : '—',
            ];
        })->all();
    }

    private function loyaltyFromSales(?\Carbon\Carbon $from, ?\Carbon\Carbon $to): array
    {
        $transactions = LoyaltyTransaction::query()
            ->when($from, fn($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn($q) => $q->where('created_at', '<=', $to));

        $pointCredits = (clone $transactions)->where('kind', 'point')->where('direction', 'credit')->where('ref_type', 'order_reward')->sum('amount');
        $walletCredits = (clone $transactions)->where('kind', 'wallet')->where('direction', 'credit')->whereIn('ref_type', ['order_reward', 'order_tier'])->sum('amount');
        $pointDebits = (clone $transactions)->where('kind', 'point')->where('direction', 'debit')->where('ref_type', 'rollback')->where('reason', 'like', '%سفارش%')->sum('amount');
        $walletDebits = (clone $transactions)->where('kind', 'wallet')->where('direction', 'debit')->where('ref_type', 'rollback')->where('reason', 'like', '%سفارش%')->sum('amount');
        $rewardedMembers = (clone $transactions)->whereIn('ref_type', ['order_reward', 'order_tier'])->where('direction', 'credit')->distinct('member_id')->count('member_id');
        $rewardedOrders = (clone $transactions)->whereIn('ref_type', ['order_reward', 'order_tier'])->where('direction', 'credit')->distinct('ref_id')->count('ref_id');

        return [
            ['شاخص' => 'امتیاز داده‌شده از خرید', 'مقدار' => (int) $pointCredits, 'توضیح' => 'امتیازهایی که به خاطر خرید ثبت شده‌اند'],
            ['شاخص' => 'کیف پول داده‌شده از خرید', 'مقدار' => (float) $walletCredits, 'توضیح' => 'اعتبارهایی که به خاطر خرید یا سطح عضویت ثبت شده‌اند'],
            ['شاخص' => 'امتیاز برگشتی از لغو یا مرجوعی', 'مقدار' => (int) $pointDebits, 'توضیح' => 'امتیازهایی که بعد از برگشت سفارش کم شده‌اند'],
            ['شاخص' => 'کیف پول برگشتی از لغو یا مرجوعی', 'مقدار' => (float) $walletDebits, 'توضیح' => 'اعتبارهایی که بعد از برگشت سفارش کم شده‌اند'],
            ['شاخص' => 'اعضای پاداش‌گرفته', 'مقدار' => (int) $rewardedMembers, 'توضیح' => 'تعداد اعضایی که از خرید پاداش گرفته‌اند'],
            ['شاخص' => 'سفارش‌های دارای اثر باشگاهی', 'مقدار' => (int) $rewardedOrders, 'توضیح' => 'تعداد سفارش‌هایی که روی باشگاه اثر گذاشته‌اند'],
        ];
    }

    private function referralSales(?\Carbon\Carbon $from, ?\Carbon\Carbon $to): array
    {
        $referrals = LoyaltyReferral::with(['referrer.customer'])
            ->whereNotNull('referred_customer_id')
            ->whereNotNull('first_purchase_at')
            ->get();

        $groups = [];
        foreach ($referrals as $referral) {
            $ownerId = $referral->root_referrer_member_id ?: $referral->referrer_member_id;
            if (! $ownerId) {
                continue;
            }
            if (! isset($groups[$ownerId])) {
                $groups[$ownerId] = [
                    'member' => $referral->referrer,
                    'customer_ids' => [],
                    'last_purchase' => null,
                ];
            }
            $groups[$ownerId]['customer_ids'][$referral->referred_customer_id] = true;
            $firstPurchaseAt = $referral->first_purchase_at;
            if ($firstPurchaseAt && (! $groups[$ownerId]['last_purchase'] || $firstPurchaseAt->gt($groups[$ownerId]['last_purchase']))) {
                $groups[$ownerId]['last_purchase'] = $firstPurchaseAt;
            }
        }

        $rows = [];
        foreach ($groups as $ownerId => $group) {
            $customerIds = array_keys($group['customer_ids']);
            if (empty($customerIds)) {
                continue;
            }
            $sales = Order::query()
                ->whereIn('customer_id', $customerIds)
                ->whereIn('status', ['processing', 'completed'])
                ->when($from, fn($q) => $q->where('placed_at', '>=', $from))
                ->when($to, fn($q) => $q->where('placed_at', '<=', $to))
                ->sum('total');

            if ($sales <= 0) {
                continue;
            }

            $rows[] = [
                'معرف' => $group['member']?->customer?->full_name ?? '—',
                'تعداد خریداران معرفی‌شده' => count($customerIds),
                'فروش ناشی از معرفی' => (float) $sales,
                'آخرین خرید ثبت‌شده' => $group['last_purchase'] ? Jalali::datetime($group['last_purchase']) : '—',
            ];
        }

        usort($rows, fn($a, $b) => $b['فروش ناشی از معرفی'] <=> $a['فروش ناشی از معرفی']);
        return array_slice($rows, 0, 20);
    }

    private function ordersLoyaltyEffect(?\Carbon\Carbon $from, ?\Carbon\Carbon $to): array
    {
        $orders = $this->orderBase($from, $to)
            ->with('customer')
            ->whereIn('status', ['processing', 'completed', 'cancelled', 'refunded', 'failed'])
            ->latest('placed_at')
            ->limit(60)
            ->get();

        $memberMap = LoyaltyMember::whereIn('customer_id', $orders->pluck('customer_id')->filter()->unique()->values())
            ->get()
            ->keyBy('customer_id');

        $rows = [];
        foreach ($orders as $order) {
            $member = $memberMap->get($order->customer_id);
            if (! $member) {
                continue;
            }

            $pointsAdded = LoyaltyTransaction::where('member_id', $member->id)
                ->where('kind', 'point')->where('direction', 'credit')
                ->where('ref_type', 'order_reward')->where('ref_id', $order->id)
                ->sum('amount');
            $walletAdded = LoyaltyTransaction::where('member_id', $member->id)
                ->where('kind', 'wallet')->where('direction', 'credit')
                ->whereIn('ref_type', ['order_reward', 'order_tier'])->where('ref_id', $order->id)
                ->sum('amount');
            $pointsBack = LoyaltyTransaction::where('member_id', $member->id)
                ->where('kind', 'point')->where('direction', 'debit')
                ->where('ref_type', 'rollback')->where('reason', 'like', '%'.($order->number ?: $order->id).'%')
                ->sum('amount');
            $walletBack = LoyaltyTransaction::where('member_id', $member->id)
                ->where('kind', 'wallet')->where('direction', 'debit')
                ->where('ref_type', 'rollback')->where('reason', 'like', '%'.($order->number ?: $order->id).'%')
                ->sum('amount');

            if ($pointsAdded == 0 && $walletAdded == 0 && $pointsBack == 0 && $walletBack == 0) {
                continue;
            }

            $rows[] = [
                'سفارش' => $order->number ?: $order->id,
                'مشتری' => $order->customer?->full_name ?? '—',
                'وضعیت' => self::ORDER_STATUSES[$order->status] ?? $order->status,
                'امتیاز داده‌شده' => (int) $pointsAdded,
                'کیف پول داده‌شده' => (float) $walletAdded,
                'امتیاز برگشتی' => (int) $pointsBack,
                'کیف پول برگشتی' => (float) $walletBack,
                'تاریخ' => $order->placed_at ? Jalali::datetime($order->placed_at) : '—',
            ];
        }

        usort($rows, function ($a, $b) {
            $sumA = ((int) $a['امتیاز داده‌شده'] + (float) $a['کیف پول داده‌شده'] + (int) $a['امتیاز برگشتی'] + (float) $a['کیف پول برگشتی']);
            $sumB = ((int) $b['امتیاز داده‌شده'] + (float) $b['کیف پول داده‌شده'] + (int) $b['امتیاز برگشتی'] + (float) $b['کیف پول برگشتی']);
            return $sumB <=> $sumA;
        });

        return array_slice($rows, 0, 30);
    }
}

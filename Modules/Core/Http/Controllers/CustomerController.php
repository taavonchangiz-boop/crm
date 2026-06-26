<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Entities\Customer;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = Customer::query();
        if ($s = $request->get('search')) {
            $q->where(function ($w) use ($s) {
                $w->where('full_name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }
        return $q->latest()->paginate(20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:191',
            'email'     => 'nullable|email|unique:customers,email',
            'phone'     => 'nullable|string|max:32|unique:customers,phone',
        ]);
        $data['source'] = 'manual';
        return response()->json(Customer::create($data), 201);
    }

    /** نمای ۳۶۰ درجه مشتری */
    public function show360(Customer $customer)
    {
        $customer->load(['addresses', 'orders.items']);

        $timeline = $customer->orders->map(fn ($o) => [
            'type' => 'order',
            'at'   => optional($o->placed_at)->toDateString(),
            'desc' => "سفارش #{$o->number} - وضعیت: {$o->status} - مبلغ: {$o->total}",
        ])->values();

        return response()->json([
            'customer' => $customer,
            'orders'   => $customer->orders,
            'tickets'  => [], // در گام تیکتینگ پر می‌شود
            'timeline' => $timeline,
            'stats'    => [
                'lifetime_value' => $customer->lifetime_value,
                'orders_count'   => $customer->orders->count(),
                'aov'            => $customer->orders->count()
                    ? round($customer->orders->sum('total') / $customer->orders->count())
                    : 0,
            ],
        ]);
    }
}

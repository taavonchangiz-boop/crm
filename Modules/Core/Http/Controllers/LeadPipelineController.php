<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Entities\Lead;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Activity;

class LeadPipelineController extends Controller
{
    /** نمای قیف فروش (Kanban) */
    public function board()
    {
        $statuses = DB::table('lead_statuses')->orderBy('order')->get();
        $leads = Lead::orderByDesc('id')->get()->groupBy('status_id');

        // جمع ارزش هر ستون
        $totals = [];
        foreach ($statuses as $st) {
            $col = $leads->get($st->id, collect());
            $totals[$st->id] = ['count' => $col->count(), 'value' => $col->sum('value')];
        }

        return view('app.pipeline', compact('statuses', 'leads', 'totals'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:191',
            'phone'     => 'nullable|string|max:32',
            'email'     => 'nullable|email',
            'value'     => 'nullable|numeric',
            'status_id' => 'nullable|integer',
            'source'    => 'nullable|string|max:50',
        ]);
        $data['source'] = $data['source'] ?? 'manual';
        $data['status_id'] = $data['status_id'] ?? DB::table('lead_statuses')->orderBy('order')->value('id');
        Lead::create($data);

        return back()->with('status', 'سرنخ جدید ثبت شد.');
    }

    /** جابه‌جایی سرنخ بین مراحل قیف */
    public function move(Request $request, Lead $lead)
    {
        $data = $request->validate(['status_id' => 'required|integer']);
        $lead->update(['status_id' => $data['status_id']]);

        return back()->with('status', 'مرحلهٔ سرنخ تغییر کرد.');
    }

    public function show(Lead $lead)
    {
        $statuses = DB::table('lead_statuses')->orderBy('order')->get();
        $activities = Activity::where('subject_type', 'lead')->where('subject_id', $lead->id)
            ->latest('id')->get();

        return view('app.lead_show', compact('lead', 'statuses', 'activities'));
    }

    /** تبدیل سرنخ به مشتری */
    public function convert(Lead $lead)
    {
        if ($lead->converted_customer_id) {
            return back()->with('status', 'این سرنخ قبلاً به مشتری تبدیل شده است.');
        }

        $customer = Customer::firstOrCreate(
            ['email' => $lead->email ?: null],
            [
                'full_name' => $lead->name,
                'phone'     => $lead->phone,
                'source'    => 'lead',
            ]
        );
        if (! $customer->wasRecentlyCreated && ! $customer->phone && $lead->phone) {
            $customer->update(['phone' => $lead->phone]);
        }

        $lead->update(['converted_customer_id' => $customer->id]);

        return redirect(url('/app/customers/'.$customer->id))
            ->with('status', 'سرنخ با موفقیت به مشتری تبدیل شد.');
    }
}

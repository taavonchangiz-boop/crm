<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Entities\Activity;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Lead;
use Modules\Core\Support\Jalali;

class ActivityController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_type' => 'required|in:customer,lead',
            'subject_id'   => 'required|integer',
            'type'         => 'required|in:note,call,meeting,task,email,sms',
            'body'         => 'nullable|string',
            'due'          => 'nullable|string',  // تاریخ شمسی یادآوری
        ]);

        Activity::create([
            'subject_type' => $data['subject_type'],
            'subject_id'   => $data['subject_id'],
            'type'         => $data['type'],
            'body'         => $data['body'] ?? null,
            'user_id'      => optional($request->user())->id,
            'due_at'       => ! empty($data['due']) ? Jalali::parse($data['due']) : null,
        ]);

        return back()->with('status', 'فعالیت ثبت شد.');
    }

    public function toggle(Activity $activity)
    {
        $activity->update(['done' => ! $activity->done]);
        return back();
    }

    /** فهرست یادآوری‌های سررسیدشده (برای داشبورد/اعلان) */
    public function reminders()
    {
        $items = Activity::where('done', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->latest('due_at')->limit(50)->get();

        $customers = Customer::orderBy('full_name')->limit(200)->get(['id', 'full_name', 'phone']);
        $leads = Lead::latest('id')->limit(200)->get(['id', 'name', 'phone']);

        return view('app.reminders', compact('items', 'customers', 'leads'));
    }
}

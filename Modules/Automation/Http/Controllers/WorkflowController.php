<?php

namespace Modules\Automation\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Automation\Entities\Workflow;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = Workflow::latest('id')->get();
        return view('app.workflows', [
            'workflows' => $workflows,
            'events'    => Workflow::EVENTS,
            'actions'   => Workflow::ACTIONS,
            'channels'  => Workflow::CHANNELS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'description' => 'nullable|string|max:191',
            'event'       => 'required|string|max:50',
            'action'      => 'required|string|max:30',
            'channel'     => 'nullable|string|max:30',
            'delay_min'   => 'nullable|integer|min:0|max:10080',
            'template'    => 'nullable|string',
        ]);
        $data['is_active'] = true;
        Workflow::create($data);

        return back()->with('status', 'قانون اتوماسیون ایجاد شد.');
    }

    public function toggle(Workflow $workflow)
    {
        $workflow->update(['is_active' => ! $workflow->is_active]);
        return back();
    }

    public function destroy(Workflow $workflow)
    {
        $workflow->delete();
        return back()->with('status', 'قانون حذف شد.');
    }
}

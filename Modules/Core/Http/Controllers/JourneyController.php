<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Automation\Entities\Workflow;
use Modules\Core\Entities\Segment;
use Modules\Core\Support\Num;
use Modules\Core\Support\Jalali;
use Modules\Core\Support\Money;

class JourneyController extends Controller
{
    public function index()
    {
        $workflows = Workflow::with('steps')
            ->withCount([
                'executions as active_executions_count' => fn($q) => $q->where('status', 'active'),
                'executions as completed_executions_count' => fn($q) => $q->where('status', 'completed'),
            ])
            ->orderByDesc('id')
            ->get();
        $html = $this->buildIndexHtml($workflows);
        return view('app.journeys.index', ['content' => $html, 'heading' => 'سفر مشتری', 'subtitle' => 'سناریوهای خودکار چندمرحله‌ای برای ارتباط هدفمند با مشتریان']);
    }

    public function create()
    {
        $segments = Segment::where('is_active', true)->get();
        $html = $this->buildFormHtml(null, $segments);
        return view('app.journeys.index', ['content' => $html, 'heading' => 'ساخت سفر جدید', 'subtitle' => 'تعریف مسیر خودکار برای مشتریان']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'trigger_segment_id' => 'nullable|exists:segments,id',
            'trigger_event' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.type' => 'required|in:wait,condition,action',
            'steps.*.label' => 'nullable|string',
            'steps.*.wait_hours' => 'nullable|integer',
            'steps.*.condition_field' => 'nullable|string',
            'steps.*.condition_value' => 'nullable|string',
            'steps.*.action_type' => 'nullable|string',
            'steps.*.action_template' => 'nullable|string',
        ]);

        $workflow = Workflow::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'type' => 'journey',
            'trigger_segment_id' => $validated['trigger_segment_id'] ?? null,
            'trigger_event' => $validated['trigger_event'] ?? null,
            'is_active' => true,
        ]);

        foreach ($validated['steps'] as $i => $step) {
            $workflow->steps()->create([
                'step_order' => $i,
                'type' => $step['type'],
                'label' => $step['label'] ?? '',
                'wait_hours' => $step['wait_hours'] ?? null,
                'condition_field' => $step['condition_field'] ?? null,
                'condition_value' => $step['condition_value'] ?? null,
                'action_type' => $step['action_type'] ?? null,
                'action_template' => $step['action_template'] ?? null,
                'action_channel' => $step['action_channel'] ?? null,
            ]);
        }

        return redirect('/app/journeys')->with('status', 'سفر مشتری با موفقیت ساخته شد.');
    }

    public function show(Workflow $workflow)
    {
        $workflow->load(['steps', 'executions.customer']);
        $html = $this->buildShowHtml($workflow);
        return view('app.journeys.index', ['content' => $html, 'heading' => $workflow->name, 'subtitle' => 'جزئیات سفر مشتری']);
    }

    public function edit(Workflow $workflow)
    {
        $workflow->load('steps');
        $segments = Segment::where('is_active', true)->get();
        $html = $this->buildFormHtml($workflow, $segments);
        return view('app.journeys.index', ['content' => $html, 'heading' => 'ویرایش سفر مشتری', 'subtitle' => $workflow->name]);
    }

    public function update(Request $request, Workflow $workflow)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'trigger_segment_id' => 'nullable|exists:segments,id',
            'trigger_event' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.type' => 'required|in:wait,condition,action',
            'steps.*.label' => 'nullable|string',
            'steps.*.wait_hours' => 'nullable|integer',
            'steps.*.condition_field' => 'nullable|string',
            'steps.*.condition_value' => 'nullable|string',
            'steps.*.action_type' => 'nullable|string',
            'steps.*.action_template' => 'nullable|string',
        ]);

        $workflow->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'trigger_segment_id' => $validated['trigger_segment_id'] ?? null,
            'trigger_event' => $validated['trigger_event'] ?? null,
        ]);

        $workflow->steps()->delete();
        foreach ($validated['steps'] as $i => $step) {
            $workflow->steps()->create([
                'step_order' => $i,
                'type' => $step['type'],
                'label' => $step['label'] ?? '',
                'wait_hours' => $step['wait_hours'] ?? null,
                'condition_field' => $step['condition_field'] ?? null,
                'condition_value' => $step['condition_value'] ?? null,
                'action_type' => $step['action_type'] ?? null,
                'action_template' => $step['action_template'] ?? null,
                'action_channel' => $step['action_channel'] ?? null,
            ]);
        }

        return redirect('/app/journeys')->with('status', 'سفر مشتری با موفقیت بروزرسانی شد.');
    }

    public function destroy(Workflow $workflow)
    {
        $workflow->delete();
        return redirect('/app/journeys')->with('status', 'سفر مشتری حذف شد.');
    }

    public function toggle(Workflow $workflow)
    {
        $workflow->update(['is_active' => !$workflow->is_active]);
        $label = $workflow->is_active ? 'فعال' : 'غیرفعال';
        return redirect('/app/journeys')->with('status', "سفر مشتری {$label} شد.");
    }

    // ─────── HTML Builders ───────

    private function buildIndexHtml($workflows): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fa = fn($v) => Num::fa($v);
        $u = fn($p) => url($p);

        $html = '';

        // هدر
        $html .= '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">';
        $html .= '<div><p class="muted" style="margin:0;font-size:.88rem;">سفر مشتری یک مسیر خودکار است که با یک رویداد شروع می‌شود، منتظر می‌ماند، بررسی می‌کند و اقدام می‌کند. مثل: «وقتی مشتری ۴۵ روز خرید نکرد ← پیامک بفرست ← ۷ روز صبر کن ← اگر خرید نکرد ← کد تخفیف بفرست».</p></div>';
        $html .= '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/workflows').'">⚙️ گردش‌کارهای ساده</a>';
        $html .= '<a class="btn" href="'.$u('/app/journeys/create').'">➕ ساخت سفر جدید</a>';
        $html .= '</div></div>';

        if ($workflows->isEmpty()) {
            $html .= '<div class="card" style="text-align:center;padding:60px 20px;">';
            $html .= '<div style="font-size:3rem;margin-bottom:16px;">🗺️</div>';
            $html .= '<h3 style="margin:0 0 8px;">هنوز هیچ سفری ساخته نشده</h3>';
            $html .= '<p class="muted" style="margin-bottom:20px;">با ساخت سفر مشتری، ارتباط خودکار و هدفمند با مشتریان را شروع کنید.</p>';
            $html .= '<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">';
            $html .= '<a class="btn" href="'.$u('/app/journeys/create?template=welcome').'">👋 خوش‌آمدگویی</a>';
            $html .= '<a class="btn" href="'.$u('/app/journeys/create?template=cart').'">🛒 سبد رها شده</a>';
            $html .= '<a class="btn" href="'.$u('/app/journeys/create?template=reengage').'">🔄 بازگشت مشتری</a>';
            $html .= '</div></div>';
            return $html;
        }

        $html .= '<div class="seg-list" style="display:grid;gap:10px;">';
        foreach ($workflows as $wf) {
            $stepCount = $wf->steps ? $wf->steps->count() : 0;
            $isJourney = $wf->type === 'journey';
            $typeBadge = $isJourney ? '<span class="badge b-ok">سفر مشتری</span>' : '<span class="badge b-mut">گردش‌کار ساده</span>';
            $activeBadge = $wf->is_active ? '<span class="badge b-ok">فعال</span>' : '<span class="badge b-mut">غیرفعال</span>';

            $html .= '<div class="card" style="margin-bottom:0;padding:18px 20px;">';
            $html .= '<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">';
            $html .= '<div style="flex:1;min-width:200px;">';
            $html .= '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:4px;">';
            $html .= '<a href="'.$u('/app/journeys/'.$wf->id).'" style="font-weight:900;font-size:1.1rem;color:var(--acc);text-decoration:none;">'.$h($wf->name).'</a>';
            $html .= $typeBadge.$activeBadge;
            $html .= '</div>';
            if ($wf->description) $html .= '<p class="muted" style="margin:0 0 6px;font-size:.82rem;">'.$h($wf->description).'</p>';
            $detail = [];
            if ($wf->trigger_event) $detail[] = 'رویداد: <b style="color:var(--txt);">'.$h($wf->trigger_event).'</b>';
            if ($isJourney) $detail[] = $fa($stepCount).' مرحله';
            if ($isJourney) $detail[] = 'در حال اجرا: <b style="color:var(--txt);">'.$fa($wf->active_executions_count ?? 0).'</b>';
            if ($isJourney) $detail[] = 'به پایان رسیده: <b style="color:var(--txt);">'.$fa($wf->completed_executions_count ?? 0).'</b>';
            $html .= '<div style="font-size:.78rem;color:var(--mut);">'.implode(' · ', $detail).'</div>';
            $html .= '</div>';
            $html .= '<div style="display:flex;gap:6px;flex-wrap:wrap;">';
            $html .= '<a class="btn btn-ghost" style="padding:6px 12px;font-size:.8rem;" href="'.$u('/app/journeys/'.$wf->id.'/toggle').'">'.($wf->is_active?'⏸️':'▶️').'</a>';
            $html .= '<a class="btn btn-ghost" style="padding:6px 12px;font-size:.8rem;" href="'.$u('/app/journeys/'.$wf->id.'/edit').'">✏️</a>';
            $html .= '<form method="post" action="'.$u('/app/journeys/'.$wf->id).'" onsubmit="return confirm(\'حذف شود؟\')" style="display:inline;"><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="'.csrf_token().'"><button class="btn btn-ghost" style="padding:6px 12px;font-size:.8rem;color:var(--bad);">🗑️</button></form>';
            $html .= '</div></div></div>';
        }
        $html .= '</div>';

        return $html;
    }

    private function buildFormHtml(?Workflow $workflow = null, $segments = null): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $u = fn($p) => url($p);
        $isEdit = $workflow !== null;
        $action = $isEdit ? $u('/app/journeys/'.$workflow->id) : $u('/app/journeys');
        $method = $isEdit ? 'PUT' : 'POST';

        $html = '';
        $html .= '<form method="post" action="'.$action.'" class="card" style="margin-bottom:20px;">';
        $html .= '<input type="hidden" name="_token" value="'.csrf_token().'">';
        if ($isEdit) $html .= '<input type="hidden" name="_method" value="PUT">';

        // نام
        $html .= '<div style="margin-bottom:14px;"><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">نام سفر <span style="color:var(--bad);">*</span></label>';
        $html .= '<input name="name" value="'.($isEdit?$h($workflow->name):'').'" placeholder="مثلاً: بازگشت مشتریان غیرفعال" required style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;"></div>';

        // توضیحات
        $html .= '<div style="margin-bottom:14px;"><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">توضیحات</label>';
        $html .= '<textarea name="description" rows="2" placeholder="توضیح کوتاه..." style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;">'.($isEdit?$h($workflow->description):'').'</textarea></div>';

        // تریگر
        $html .= '<div style="margin-bottom:14px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">';
        // رویداد
        $html .= '<div><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">رویداد شروع</label>';
        $html .= '<select name="trigger_event" style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;">';
        $html .= '<option value="">-- دستی (با Cron اجرا می‌شود) --</option>';
        $events = Workflow::EVENTS;
        if (!isset($events['rfm.changed'])) {
            $events['rfm.changed'] = 'تغییر گروه رفتاری مشتری';
        }
        $selEvent = $isEdit ? $workflow->trigger_event : '';
        foreach ($events as $k => $lbl) {
            $html .= '<option value="'.$k.'"'.($selEvent===$k?' selected':'').'>'.$lbl.'</option>';
        }
        $html .= '</select></div>';
        // سگمنت
        $html .= '<div><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">محدود به گروه (اختیاری)</label>';
        $html .= '<select name="trigger_segment_id" style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;">';
        $html .= '<option value="">-- همه مشتریان --</option>';
        $selSeg = $isEdit ? $workflow->trigger_segment_id : '';
        if ($segments) foreach ($segments as $seg) {
            $html .= '<option value="'.$seg->id.'"'.($selSeg==$seg->id?' selected':'').'>'.$h($seg->name).' ('.$seg->members_count.' نفر)</option>';
        }
        $html .= '</select></div></div>';

        // مراحل
        $html .= '<div style="margin-bottom:14px;">';
        $html .= '<label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">مراحل سفر <span style="color:var(--bad);">*</span></label>';
        $html .= '<div id="stepsContainer" style="display:grid;gap:10px;">';

        $existingSteps = $isEdit ? $workflow->steps()->orderBy('step_order')->get() : collect([]);
        if ($existingSteps->isEmpty()) {
            $html .= $this->renderStepRow(0);
        } else {
            foreach ($existingSteps as $i => $st) {
                $html .= $this->renderStepRow($i, $st);
            }
        }

        $html .= '</div>';
        $html .= '<div style="display:flex;gap:8px;margin-top:10px;">';
        $html .= '<button type="button" class="btn btn-ghost" onclick="addStep(\'wait\')" style="font-size:.82rem;">⏱️ افزودن انتظار</button>';
        $html .= '<button type="button" class="btn btn-ghost" onclick="addStep(\'condition\')" style="font-size:.82rem;">🔍 افزودن بررسی</button>';
        $html .= '<button type="button" class="btn btn-ghost" onclick="addStep(\'action\')" style="font-size:.82rem;">⚡ افزودن اقدام</button>';
        $html .= '</div></div>';

        $html .= '<div style="display:flex;gap:10px;">';
        $html .= '<button type="submit" class="btn">'.($isEdit?'💾 بروزرسانی سفر':'✅ ساخت سفر').'</button>';
        $html .= '<a href="'.$u('/app/journeys').'" class="btn btn-ghost">انصراف</a>';
        $html .= '</div>';
        $html .= '</form>';

        // JS
        $html .= '<script>
let stepIdx = '.($existingSteps->count()?:1).';
function addStep(type) {
    var container = document.getElementById("stepsContainer");
    var row = document.createElement("div");
    row.innerHTML = '.json_encode($this->renderStepRow(999, null, 'wait')).'.replace(/999/g, stepIdx).replace(/\"wait\"/g, JSON.stringify(type));
    container.appendChild(row.firstElementChild);
    stepIdx++;
}
function removeStep(btn) {
    var rows = document.querySelectorAll("#stepsContainer > div");
    if (rows.length > 1) btn.closest("#stepsContainer > div").remove();
}
</script>';
        return $html;
    }

    private function renderStepRow(int $idx, $step = null, string $forceType = ''): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $type = $forceType ?: ($step ? $step->type : 'action');

        $colors = ['wait'=>'#f59e0b','condition'=>'#a78bfa','action'=>'#10b981'];
        $icons = ['wait'=>'⏱️','condition'=>'🔍','action'=>'⚡'];
        $labels = ['wait'=>'انتظار','condition'=>'بررسی','action'=>'اقدام'];
        $color = $colors[$type] ?? '#10b981';

        $html = '<div class="journey-step" style="background:var(--panel2);border:2px solid '.$color.'33;border-radius:14px;padding:14px;position:relative;">';
        $html .= '<div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">';
        $html .= '<span style="background:'.$color.';color:#fff;border-radius:999px;padding:4px 12px;font-size:.78rem;font-weight:800;">'.($icons[$type]??'⚡').' '.($labels[$type]??'اقدام').'</span>';
        $html .= '<span style="font-size:.78rem;color:var(--mut);">مرحله '.($idx+1).'</span>';
        $html .= '<input type="hidden" name="steps['.$idx.'][type]" value="'.$type.'">';
        $html .= '<div style="flex:1;"></div>';
        $html .= '<button type="button" class="btn btn-ghost" onclick="removeStep(this)" style="padding:4px 8px;font-size:.75rem;color:var(--bad);">✕</button>';
        $html .= '</div>';

        if ($type === 'wait') {
            $html .= '<div style="display:flex;align-items:center;gap:8px;">';
            $html .= '<span style="font-size:.82rem;color:var(--txt);">منتظر بمان به مدت</span>';
            $html .= '<input name="steps['.$idx.'][wait_hours]" value="'.($step?$step->wait_hours:'24').'" type="number" min="1" style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;width:80px;font-family:inherit;font-size:13px;">';
            $html .= '<span style="font-size:.82rem;color:var(--txt);">ساعت</span>';
            $html .= '</div>';
        } elseif ($type === 'condition') {
            $html .= '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">';
            $html .= '<span style="font-size:.82rem;color:var(--txt);">بررسی کن آیا</span>';
            $html .= '<select name="steps['.$idx.'][condition_field]" style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;font-family:inherit;font-size:13px;">';
            $selF = $step ? $step->condition_field : 'bought_after_trigger';
            foreach (['bought_after_trigger'=>'بعد از شروع سفر خرید کرده','in_segment'=>'در گروه خاصی قرار دارد','rfm_group'=>'گروه رفتاری مشخص'] as $k => $lbl) {
                $html .= '<option value="'.$k.'"'.($selF===$k?' selected':'').'>'.$lbl.'</option>';
            }
            $html .= '</select>';
            $html .= '<input name="steps['.$idx.'][condition_value]" value="'.($step?$h($step->condition_value):'').'" placeholder="مقدار..." style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;width:140px;font-family:inherit;font-size:13px;">';
            $html .= '</div>';
        } elseif ($type === 'action') {
            $html .= '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">';
            $html .= '<select name="steps['.$idx.'][action_type]" style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;font-family:inherit;font-size:13px;max-width:160px;">';
            $selA = $step ? $step->action_type : 'sms';
            foreach (['sms'=>'ارسال پیامک','email'=>'ارسال ایمیل','messenger'=>'ارسال در پیام‌رسان','coupon'=>'ارسال کد تخفیف','add_segment'=>'افزودن به گروه','notify_admin'=>'اطلاع به مدیر'] as $k => $lbl) {
                $html .= '<option value="'.$k.'"'.($selA===$k?' selected':'').'>'.$lbl.'</option>';
            }
            $html .= '</select>';
            $html .= '<textarea name="steps['.$idx.'][action_template]" rows="2" placeholder="متن پیام... (می‌توانید از {نام}، {برند}، {امتیاز} استفاده کنید)" style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;flex:1;min-width:200px;font-family:inherit;font-size:13px;">'.($step?$h($step->action_template):'').'</textarea>';
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    private function buildShowHtml(Workflow $workflow): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fa = fn($v) => Num::fa($v);
        $u = fn($p) => url($p);

        $html = '';
        $html .= '<div class="card" style="margin-bottom:20px;">';
        $html .= '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">';
        $html .= '<div><h3 style="margin:0;">'.$h($workflow->name).'</h3>';
        if ($workflow->description) $html .= '<p class="muted" style="margin:4px 0 0;font-size:.85rem;">'.$h($workflow->description).'</p>';
        $html .= '</div>';
        $html .= '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/journeys/'.$workflow->id.'/toggle').'">'.($workflow->is_active?'⏸️ غیرفعال کردن':'▶️ فعال کردن').'</a>';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/journeys/'.$workflow->id.'/edit').'">✏️ ویرایش</a>';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/journeys').'">بازگشت</a>';
        $html .= '</div></div>';

        if ($workflow->trigger_event) {
            $events = Workflow::EVENTS;
        if (!isset($events['rfm.changed'])) {
            $events['rfm.changed'] = 'تغییر گروه رفتاری مشتری';
        }
            $html .= '<div style="font-size:.82rem;color:var(--mut);margin-bottom:12px;">شروع با: <b style="color:var(--acc);">'.($events[$workflow->trigger_event]??$workflow->trigger_event).'</b></div>';
        }
        $html .= '</div>';

        // نمایش مراحل به صورت زنجیره
        $steps = $workflow->steps()->orderBy('step_order')->get();
        if ($steps->isNotEmpty()) {
            $html .= '<div class="card" style="margin-bottom:14px;">';
            $html .= '<h3 style="margin:0 0 14px;">مسیر سفر</h3>';

            $colors = ['wait'=>'#f59e0b','condition'=>'#a78bfa','action'=>'#10b981'];
            $icons = ['wait'=>'⏱️','condition'=>'🔍','action'=>'⚡'];
            $labels = ['wait'=>'انتظار','condition'=>'بررسی','action'=>'اقدام'];
            $actionLabels = ['sms'=>'پیامک','email'=>'ایمیل','messenger'=>'پیام‌رسان','coupon'=>'کد تخفیف','add_segment'=>'افزودن به گروه','notify_admin'=>'اطلاع به مدیر'];

            foreach ($steps as $i => $st) {
                $color = $colors[$st->type] ?? '#10b981';
                $html .= '<div style="display:flex;gap:12px;align-items:stretch;margin-bottom:8px;">';
                $html .= '<div style="display:flex;flex-direction:column;align-items:center;">';
                $html .= '<div style="width:36px;height:36px;border-radius:50%;background:'.$color.';color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.85rem;">'.($i+1).'</div>';
                if ($i < $steps->count()-1) {
                    $html .= '<div style="width:2px;flex:1;background:'.$color.'33;margin:4px 0;"></div>';
                }
                $html .= '</div>';
                $html .= '<div style="flex:1;background:var(--panel2);border:1px solid '.$color.'33;border-radius:12px;padding:12px 14px;margin-bottom:4px;">';
                $html .= '<div style="font-weight:800;font-size:.85rem;color:'.$color.';margin-bottom:4px;">'.($icons[$st->type]??'').' '.($labels[$st->type]??'').(!empty($st->label)?': '.$h($st->label):'').'</div>';
                if ($st->type === 'wait') {
                    $html .= '<div class="muted" style="font-size:.8rem;">منتظر بمان به مدت <b style="color:var(--txt);">'.$fa($st->wait_hours ?? 24).' ساعت</b></div>';
                } elseif ($st->type === 'condition') {
                    $condLabels = ['bought_after_trigger'=>'بررسی خرید بعد از شروع','in_segment'=>'عضویت در گروه','rfm_group'=>'گروه رفتاری'];
                    $html .= '<div class="muted" style="font-size:.8rem;">'.($condLabels[$st->condition_field]??$st->condition_field).' = <b style="color:var(--txt);">'.$h($st->condition_value).'</b></div>';
                } elseif ($st->type === 'action') {
                    $html .= '<div class="muted" style="font-size:.8rem;">'.($actionLabels[$st->action_type]??$st->action_type);
                    if ($st->action_template) $html .= ': <b style="color:var(--txt);">'.$h(mb_substr($st->action_template,0,80)).'...</b>';
                    $html .= '</div>';
                }
                $html .= '</div></div>';
            }
            $html .= '</div>';

            $html .= '<div class="card" style="margin-bottom:14px;background:rgba(56,189,248,.04);border-color:rgba(56,189,248,.12);">';
            $html .= '<div style="font-size:.82rem;color:var(--mut);">📝 <b style="color:var(--txt);">جای خالی‌های قابل استفاده در متن پیام:</b> {نام} نام مشتری · {برند} نام برند · {امتیاز} امتیاز · {کیف_پول} کیف پول · {لینک_دعوت} لینک معرفی · {گروه} گروه رفتاری · {سفارش} شماره سفارش · {مبلغ} مبلغ · {وضعیت} وضعیت</div>';
            $html .= '</div>';
        }

        $executions = $workflow->executions()->with('customer')->latest('id')->limit(12)->get();
        $html .= '<div class="card" style="margin-bottom:14px;">';
        $html .= '<h3 style="margin:0 0 10px;">اجرای واقعی این سفر</h3>';
        if ($executions->isEmpty()) {
            $html .= '<div class="empty">هنوز اجرای ثبت‌شده‌ای برای این سفر وجود ندارد.</div>';
        } else {
            $html .= '<div class="table-wrap"><table><thead><tr><th>مشتری</th><th>وضعیت</th><th>مرحله فعلی</th><th>نوبت بعدی</th><th>زمان شروع</th></tr></thead><tbody>';
            foreach ($executions as $ex) {
                $statusLabel = ['active'=>'در حال اجرا','completed'=>'به پایان رسیده','cancelled'=>'متوقف شده'][$ex->status] ?? $ex->status;
                $html .= '<tr>';
                $html .= '<td>'.htmlspecialchars((string) ($ex->customer?->full_name ?? '—'), ENT_QUOTES, 'UTF-8').'</td>';
                $html .= '<td>'.$statusLabel.'</td>';
                $html .= '<td>'.Num::fa($ex->current_step_order).'</td>';
                $html .= '<td>'.($ex->next_run_at ? Jalali::datetime($ex->next_run_at) : '—').'</td>';
                $html .= '<td>'.Jalali::datetime($ex->created_at).'</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></div>';
        }
        $html .= '</div>';

        return $html;
    }
}

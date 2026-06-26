<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Entities\Segment;
use Modules\Core\Entities\SegmentCondition;
use Modules\Core\Services\SegmentEvaluator;
use Modules\Core\Support\Num;
use Modules\Core\Support\Jalali;
use Modules\Core\Support\Money;

class SegmentController extends Controller
{
    public function index()
    {
        $segments = Segment::with('conditions')->orderByDesc('id')->get();
        $html = $this->buildIndexHtml($segments);
        return view('app.segments.index', ['content' => $html, 'heading' => 'بخش‌بندی مشتریان', 'subtitle' => 'گروه‌بندی هوشمند مشتریان برای کمپین‌ها و اقدامات هدفمند']);
    }

    public function create()
    {
        $html = $this->buildFormHtml();
        return view('app.segments.index', ['content' => $html, 'heading' => 'ساخت گروه جدید', 'subtitle' => 'تعریف گروه جدید از مشتریان']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'logic' => 'required|in:and,or',
            'description' => 'nullable|string',
            'conditions' => 'required|array|min:1',
            'conditions.*.field' => 'required|string',
            'conditions.*.operator' => 'required|string',
            'conditions.*.value' => 'required|string',
        ]);

        $segment = Segment::create([
            'name' => $validated['name'],
            'type' => 'dynamic',
            'logic' => $validated['logic'],
            'description' => $validated['description'] ?? '',
            'is_active' => true,
        ]);

        foreach ($validated['conditions'] as $i => $cond) {
            $segment->conditions()->create([
                'field' => $cond['field'],
                'operator' => $cond['operator'],
                'value' => $cond['value'],
                'value2' => $cond['value2'] ?? null,
                'sort_order' => $i,
            ]);
        }

        try {
            $evaluator = new SegmentEvaluator();
        try { $evaluator->evaluate($segment); } catch (\Throwable $e) { \Log::warning('Segment update evaluate: ' . $e->getMessage()); }
        } catch (\Throwable $e) {
            // Prevent 500 on shared hosting - evaluation can be done later
            \Log::warning('Segment auto-evaluate failed: ' . $e->getMessage());
        }

        return redirect('/app/segments')->with('status', 'گروه با موفقیت ساخته شد.');
    }

    public function show(Segment $segment, Request $request)
    {
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $customers = $segment->customers()
            ->withCount('orders')
            ->orderByDesc('lifetime_value')
            ->skip(($page - 1) * $perPage)
            ->take($perPage + 1)
            ->get();

        $hasNext = $customers->count() > $perPage;
        $customers = $customers->take($perPage);

        $html = $this->buildShowHtml($segment, $customers, $page, $hasNext);
        return view('app.segments.index', ['content' => $html, 'heading' => $segment->name, 'subtitle' => $segment->description ?: 'اعضای این گروه']);
    }

    public function edit(Segment $segment)
    {
        $segment->load('conditions');
        $html = $this->buildFormHtml($segment);
        return view('app.segments.index', ['content' => $html, 'heading' => 'ویرایش گروه', 'subtitle' => $segment->name]);
    }

    public function update(Request $request, Segment $segment)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'logic' => 'required|in:and,or',
            'description' => 'nullable|string',
            'conditions' => 'required|array|min:1',
            'conditions.*.field' => 'required|string',
            'conditions.*.operator' => 'required|string',
            'conditions.*.value' => 'required|string',
        ]);

        $segment->update([
            'name' => $validated['name'],
            'logic' => $validated['logic'],
            'description' => $validated['description'] ?? '',
        ]);

        $segment->conditions()->delete();
        foreach ($validated['conditions'] as $i => $cond) {
            $segment->conditions()->create([
                'field' => $cond['field'],
                'operator' => $cond['operator'],
                'value' => $cond['value'],
                'value2' => $cond['value2'] ?? null,
                'sort_order' => $i,
            ]);
        }

        $evaluator = new SegmentEvaluator();
        try { $evaluator->evaluate($segment); } catch (\Throwable $e) { \Log::warning('Segment update evaluate: ' . $e->getMessage()); }

        return redirect('/app/segments')->with('status', 'گروه با موفقیت بروزرسانی شد.');
    }

    public function destroy(Segment $segment)
    {
        $segment->delete();
        return redirect('/app/segments')->with('status', 'گروه حذف شد.');
    }

    public function evaluate(Segment $segment)
    {
        try {
            $evaluator = new SegmentEvaluator();
            $count = $evaluator->evaluate($segment);
            return redirect('/app/segments/'.$segment->id)->with('status', "ارزیابی انجام شد. {$count} مشتری در این گروه قرار دارند.");
        } catch (\Throwable $e) {
            \Log::warning('SEGMENT EVALUATE 500: ' . $e->getMessage());
            return redirect('/app/segments/'.$segment->id)->with('status', 'ارزیابی با مشکل مواجه شد. گروه ساخته شد. بعداً دوباره امتحان کنید.');
        }
    }

    public function evaluateAll()
    {
        $segments = Segment::where('is_active', true)->get();
        $evaluator = new SegmentEvaluator();
        $total = 0;
        foreach ($segments as $seg) { try { $total += $evaluator->evaluate($seg); } catch (\Throwable $e) { \Log::warning('evaluateAll: ' . $e->getMessage()); } }
        return redirect('/app/segments')->with('status', "همه گروه‌ها بروزرسانی شدند. مجموع اعضا: {$total}");
    }

    // ─────── HTML Builders ───────

    private function buildIndexHtml($segments): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fa = fn($v) => Num::fa($v);
        $u = fn($p) => url($p);
        $unit = Money::unitLabel();

        $html = '';
        $html .= '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">';
        $html .= '<div><p class="muted" style="margin:0;font-size:.88rem;">با بخش‌بندی پویا می‌توانید گروه‌های هدفمندی از مشتریان بسازید و برای کمپین‌ها و اقدامات بازاریابی استفاده کنید. واحد پول: <b style="color:var(--acc);">'.$unit.'</b></p></div>';
        $html .= '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/segments/evaluate-all').'" onclick="return confirm(\'همه گروه‌ها دوباره ارزیابی شوند؟\')">🔄 بروزرسانی همه</a>';
        $html .= '<a class="btn" href="'.$u('/app/segments/create').'">➕ ساخت گروه جدید</a>';
        $html .= '</div></div>';

        if ($segments->isEmpty()) {
            $html .= '<div class="card" style="text-align:center;padding:60px 20px;">';
            $html .= '<div style="font-size:3rem;margin-bottom:16px;">🎯</div>';
            $html .= '<h3 style="margin:0 0 8px;">هنوز هیچ گروهی ساخته نشده</h3>';
            $html .= '<p class="muted" style="margin-bottom:20px;">با ساخت اولین گروه مشتریان، می‌توانید کمپین‌های هدفمند راه‌اندازی کنید.</p>';
            $html .= '<a class="btn" href="'.$u('/app/segments/create').'">➕ ساخت اولین گروه</a>';
            $html .= '</div>';
            return $html;
        }

        $html .= '<div class="seg-list" style="display:grid;gap:10px;">';
        foreach ($segments as $seg) {
            $condCount = $seg->conditions->count();
            $logicLabel = $seg->logic === 'and' ? 'همه شرط‌ها' : 'حداقل یکی';
            $evalTime = $seg->evaluated_at ? Jalali::datetime($seg->evaluated_at) : 'هنوز ارزیابی نشده';
            $activeClass = $seg->is_active ? 'b-ok' : 'b-mut';
            $activeLabel = $seg->is_active ? 'فعال' : 'غیرفعال';

            $html .= '<div class="card" style="margin-bottom:0;padding:18px 20px;">';
            $html .= '<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">';
            $html .= '<div style="flex:1;min-width:200px;">';
            $html .= '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:4px;">';
            $html .= '<a href="'.$u('/app/segments/'.$seg->id).'" style="font-weight:900;font-size:1.1rem;color:var(--acc);text-decoration:none;">'.$h($seg->name).'</a>';
            $html .= '<span class="badge '.$activeClass.'">'.$activeLabel.'</span>';
            $html .= '<span class="badge b-mut">'.$logicLabel.'</span>';
            $html .= '</div>';
            if ($seg->description) $html .= '<p class="muted" style="margin:0 0 6px;font-size:.82rem;">'.$h($seg->description).'</p>';
            $html .= '<div style="font-size:.78rem;color:var(--mut);">'.$condCount.' شرط · آخرین ارزیابی: '.$evalTime.'</div>';
            $html .= '</div>';
            $html .= '<div style="text-align:center;min-width:80px;">';
            $html .= '<div style="font-size:1.5rem;font-weight:900;color:var(--acc);">'.$fa($seg->members_count).'</div>';
            $html .= '<div class="muted" style="font-size:.72rem;">نفر</div>';
            $html .= '</div>';
            $html .= '<div style="display:flex;gap:6px;flex-wrap:wrap;">';
            $html .= '<a class="btn btn-ghost" style="padding:6px 12px;font-size:.8rem;" href="'.$u('/app/segments/'.$seg->id.'/evaluate').'">🔄</a>';
            $html .= '<a class="btn btn-ghost" style="padding:6px 12px;font-size:.8rem;" href="'.$u('/app/segments/'.$seg->id.'/edit').'">✏️</a>';
            $html .= '<form method="post" action="'.$u('/app/segments/'.$seg->id).'" onsubmit="return confirm(\'حذف شود؟\')" style="display:inline;"><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="'.csrf_token().'"><button class="btn btn-ghost" style="padding:6px 12px;font-size:.8rem;color:var(--bad);">🗑️</button></form>';
            $html .= '</div></div></div>';
        }
        $html .= '</div>';
        return $html;
    }

    private function buildFormHtml(?Segment $segment = null): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $u = fn($p) => url($p);
        $isEdit = $segment !== null;
        $action = $isEdit ? $u('/app/segments/'.$segment->id) : $u('/app/segments');
        $method = $isEdit ? 'PUT' : 'POST';
        $unit = Money::unitLabel();

        $html = '';
        $html .= '<form method="post" action="'.$action.'" class="card" style="margin-bottom:20px;">';
        $html .= '<input type="hidden" name="_token" value="'.csrf_token().'">';
        if ($isEdit) $html .= '<input type="hidden" name="_method" value="PUT">';

        // توضیح واحد پول
        $html .= '<div class="card" style="margin-bottom:16px;padding:14px 18px;background:rgba(56,189,248,.06);border-color:rgba(56,189,248,.15);">';
        $html .= '<span style="color:var(--txt);font-size:.88rem;">💰 واحد پول فعال: <b style="color:var(--acc);">'.$unit.'</b> — همه مبالغ بر اساس این واحد محاسبه و نمایش داده می‌شوند.</span>';
        $html .= '</div>';

        // نام
        $html .= '<div style="margin-bottom:14px;"><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">نام گروه <span style="color:var(--bad);">*</span></label>';
        $html .= '<input name="name" value="'.($isEdit ? $h($segment->name) : '').'" placeholder="مثلاً: تهرانی‌های پولدار در خطر ریزش" required style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;"></div>';

        // توضیحات
        $html .= '<div style="margin-bottom:14px;"><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">توضیحات</label>';
        $html .= '<textarea name="description" rows="2" placeholder="توضیح کوتاه درباره این گروه..." style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;">'.($isEdit ? $h($segment->description) : '').'</textarea></div>';

        // منطق
        $html .= '<div style="margin-bottom:14px;"><label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">روش ترکیب شرط‌ها</label>';
        $html .= '<select name="logic" style="background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;width:100%;font-family:inherit;font-size:14px;">';
        $html .= '<option value="and"'.(($isEdit && $segment->logic==='and')?' selected':'').'>همه شرط‌ها با هم — مشتری باید تمام شرط‌ها را داشته باشد</option>';
        $html .= '<option value="or"'.(($isEdit && $segment->logic==='or')?' selected':'').'>حداقل یکی — مشتری باید یکی از شرط‌ها را داشته باشد</option>';
        $html .= '</select></div>';

        // شرط‌ها
        $html .= '<div style="margin-bottom:14px;">';
        $html .= '<label style="display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem;">شرط‌ها <span style="color:var(--bad);">*</span></label>';
        $html .= '<div id="conditionsContainer" style="display:grid;gap:10px;">';

        $existingConditions = $isEdit ? $segment->conditions : collect([]);
        if ($existingConditions->isEmpty()) {
            $html .= $this->renderConditionRow(0);
        } else {
            foreach ($existingConditions as $i => $cond) {
                $html .= $this->renderConditionRow($i, $cond);
            }
        }

        $html .= '</div>';
        $html .= '<button type="button" class="btn btn-ghost" onclick="addCondition()" style="margin-top:10px;font-size:.85rem;">➕ افزودن شرط</button>';
        $html .= '</div>';

        $html .= '<div style="display:flex;gap:10px;">';
        $html .= '<button type="submit" class="btn">'.($isEdit ? '💾 بروزرسانی گروه' : '✅ ساخت گروه').'</button>';
        $html .= '<a href="'.$u('/app/segments').'" class="btn btn-ghost">انصراف</a>';
        $html .= '</div>';
        $html .= '</form>';

        // JS
        $html .= '<script>
let condIdx = '.($existingConditions->count() ?: 1).';
function addCondition() {
    var container = document.getElementById("conditionsContainer");
    var row = document.createElement("div");
    row.innerHTML = '.json_encode($this->renderConditionRow(999)).'.replace(/999/g, condIdx);
    container.appendChild(row.firstElementChild);
    condIdx++;
}
function removeCondition(btn) {
    var rows = document.querySelectorAll("#conditionsContainer > div");
    if (rows.length > 1) btn.closest("#conditionsContainer > div").remove();
}
</script>';
        return $html;
    }

    private function renderConditionRow(int $idx, $cond = null): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fields = SegmentEvaluator::fieldLabels(); // ← پویا از روی تنظیمات
        $operators = SegmentEvaluator::OPERATOR_LABELS;

        $selField = $cond ? $cond->field : 'total_spent';
        $selOp = $cond ? $cond->operator : '>=';
        $selVal = $cond ? $cond->value : '';
        $selVal2 = $cond ? ($cond->value2 ?? '') : '';

        $html = '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:10px;">';

        $html .= '<select name="conditions['.$idx.'][field]" style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;font-family:inherit;font-size:13px;max-width:180px;">';
        foreach ($fields as $k => $lbl) {
            $html .= '<option value="'.$k.'"'.($selField===$k?' selected':'').'>'.$h($lbl).'</option>';
        }
        $html .= '</select>';

        $html .= '<select name="conditions['.$idx.'][operator]" style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;font-family:inherit;font-size:13px;max-width:160px;">';
        foreach ($operators as $k => $lbl) {
            $html .= '<option value="'.$k.'"'.($selOp===$k?' selected':'').'>'.$h($lbl).'</option>';
        }
        $html .= '</select>';

        $html .= '<input name="conditions['.$idx.'][value]" value="'.$h($selVal).'" placeholder="مقدار..." style="background:var(--bg);border:1px solid var(--line);color:var(--txt);border-radius:8px;padding:8px;font-family:inherit;font-size:13px;max-width:150px;">';

        $html .= '<button type="button" class="btn btn-ghost" onclick="removeCondition(this)" style="padding:6px 10px;font-size:.8rem;color:var(--bad);">✕</button>';
        $html .= '</div>';

        return $html;
    }

    private function buildShowHtml(Segment $segment, $customers, int $page, bool $hasNext): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fa = fn($v) => Num::fa($v);
        $u = fn($p) => url($p);
        $unit = Money::unitLabel();

        $html = '';

        $html .= '<div class="card" style="margin-bottom:20px;">';
        $html .= '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">';
        $html .= '<div><h3 style="margin:0;">'.$h($segment->name).'</h3>';
        if ($segment->description) $html .= '<p class="muted" style="margin:4px 0 0;font-size:.85rem;">'.$h($segment->description).'</p>';
        $html .= '</div>';
        $html .= '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/segments/'.$segment->id.'/evaluate').'">🔄 بروزرسانی اعضا</a>';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/segments/'.$segment->id.'/edit').'">✏️ ویرایش</a>';
        $html .= '<a class="btn btn-ghost" href="'.$u('/app/segments').'">بازگشت</a>';
        $html .= '</div></div>';

        // شرط‌ها
        $html .= '<div style="font-size:.82rem;color:var(--mut);">';
        $glue = $segment->logic === 'and' ? ' <b style="color:var(--txt);">و</b> ' : ' <b style="color:var(--txt);">یا</b> ';
        $condParts = [];
        $fields = SegmentEvaluator::fieldLabels();
        foreach ($segment->conditions as $cond) {
            $fieldLabel = $fields[$cond->field] ?? $cond->field;
            $opLabel = SegmentEvaluator::OPERATOR_LABELS[$cond->operator] ?? $cond->operator;
            $val = $cond->field === 'rfm_group' ? (SegmentEvaluator::RFM_GROUPS[$cond->value] ?? $cond->value) : $cond->value;
            $condParts[] = '<span style="background:var(--panel2);padding:4px 10px;border-radius:8px;display:inline-block;">'.$fieldLabel.' '.$opLabel.' <b style="color:var(--acc);">'.$h($val).'</b></span>';
        }
        $html .= implode($glue, $condParts);
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="card">';
        $html .= '<h3 style="margin:0 0 4px;">اعضای گروه ('.$fa($segment->members_count).' نفر)</h3>';
        $html .= '<p class="muted" style="font-size:.78rem;margin-bottom:4px;">واحد پول: <b style="color:var(--acc);">'.$unit.'</b></p>';

        if ($customers->isEmpty()) {
            $html .= '<div class="empty" style="padding:30px;">هنوز عضوی در این گروه قرار ندارد. روی «بروزرسانی اعضا» کلیک کنید.</div>';
        } else {
            $html .= '<div class="table-wrap" style="margin-top:12px;"><table>';
            $html .= '<thead><tr><th>نام</th><th>موبایل</th><th>تعداد خرید</th><th>مجموع خرید ('.$unit.')</th><th>آخرین خرید</th></tr></thead><tbody>';
            foreach ($customers as $c) {
                $html .= '<tr>';
                $html .= '<td><a href="'.$u('/app/customers/'.$c->id).'" style="color:var(--acc);">'.$h($c->full_name ?: '—').'</a></td>';
                $html .= '<td>'.$h($c->phone ?: '—').'</td>';
                $html .= '<td>'.$fa($c->orders_count).'</td>';
                $html .= '<td>'.Money::show($c->lifetime_value ?? 0).'</td>';
                $lastOrder = $c->orders()->latest('placed_at')->first();
                $html .= '<td>'.($lastOrder?Jalali::date($lastOrder->placed_at):'—').'</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></div>';

            $html .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:14px;padding-top:12px;border-top:1px solid var(--line);">';
            $html .= '<div>'.($page>1?'<a class="btn btn-ghost" href="'.$u('/app/segments/'.$segment->id.'?page='.($page-1)).'">→ قبلی</a>':'').'</div>';
            $html .= '<div class="muted">صفحه '.$fa($page).'</div>';
            $html .= '<div>'.($hasNext?'<a class="btn btn-ghost" href="'.$u('/app/segments/'.$segment->id.'?page='.($page+1)).'">بعدی ←</a>':'').'</div>';
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }
}

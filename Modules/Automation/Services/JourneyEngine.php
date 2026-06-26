<?php

namespace Modules\Automation\Services;

use Illuminate\Support\Facades\Mail;
use Modules\Automation\Entities\JourneyExecution;
use Modules\Automation\Entities\JourneyStep;
use Modules\Automation\Entities\Workflow;
use Modules\Automation\Jobs\RunJourneyExecution;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Order;
use Modules\Core\Entities\Segment;
use Modules\Core\Services\Insights;
use Modules\Core\Support\Money;
use Modules\Core\Support\Num;
use Modules\IranPack\Managers\SmsManager;
use Modules\IranPack\Messaging\MessagingChannels;
use Modules\Loyalty\Entities\LoyaltyMember;

class JourneyEngine
{
    public function startForEvent(string $event, Customer $customer, ?Order $order = null): void
    {
        $journeys = Workflow::where('type', 'journey')
            ->where('is_active', true)
            ->where('trigger_event', $event)
            ->with('steps')
            ->get();

        foreach ($journeys as $journey) {
            if (!$this->customerMatchesTriggerSegment($journey, $customer)) {
                continue;
            }

            if ($this->hasActiveExecution($journey, $customer)) {
                continue;
            }

            $firstStepOrder = optional($journey->steps->sortBy('step_order')->first())->step_order;
            if ($firstStepOrder === null) continue;

            $execution = JourneyExecution::create([
                'workflow_id' => $journey->id,
                'customer_id' => $customer->id,
                'current_step_order' => $firstStepOrder,
                'status' => 'active',
                'context' => [
                    'event' => $event,
                    'order_id' => $order?->id,
                    'started_at' => now()->toDateTimeString(),
                    'done_steps' => [],
                ],
                'next_run_at' => now(),
            ]);

            RunJourneyExecution::dispatch($execution->id);
        }
    }

    public function scanNoPurchaseJourneys(): int
    {
        $started = 0;
        $events = ['no_purchase_30d', 'no_purchase_45d', 'no_purchase_60d'];
        $daysMap = ['no_purchase_30d' => 30, 'no_purchase_45d' => 45, 'no_purchase_60d' => 60];

        foreach ($events as $event) {
            $journeys = Workflow::where('type', 'journey')
                ->where('is_active', true)
                ->where('trigger_event', $event)
                ->with('steps')
                ->get();

            if ($journeys->isEmpty()) continue;

            $days = $daysMap[$event];

            $customers = Customer::whereDoesntHave('orders', function ($q) use ($days) {
                $q->whereIn('status', ['processing', 'completed'])
                  ->where('placed_at', '>=', now()->subDays($days));
            })->whereHas('orders', function ($q) {
                $q->whereIn('status', ['processing', 'completed']);
            })->get();

            foreach ($customers as $customer) {
                $lastOrder = $customer->orders()
                    ->whereIn('status', ['processing', 'completed'])
                    ->latest('placed_at')
                    ->first();

                if (!$lastOrder) continue;

                $daysSince = now()->diffInDays($lastOrder->placed_at);

                if ($daysSince >= $days) {
                    foreach ($journeys as $journey) {
                        if ($this->customerMatchesTriggerSegment($journey, $customer) 
                            && !$this->hasActiveExecution($journey, $customer)) {
                            $this->startTimeBasedJourney($journey, $customer);
                            $started++;
                        }
                    }
                }
            }
        }
        return $started;
    }

    public function scanBirthdayJourneys(): int
    {
        $started = 0;
        $journeys = Workflow::where('type', 'journey')
            ->where('is_active', true)
            ->where('trigger_event', 'birthday_soon')
            ->with('steps')
            ->get();

        if ($journeys->isEmpty()) return 0;

        $customers = Customer::whereNotNull('meta')->get()->filter(function ($c) {
            $meta = is_array($c->meta) ? $c->meta : [];
            $birth = $meta['birth_date'] ?? $meta['birthday'] ?? null;
            if (!$birth) return false;

            try {
                $d = \Carbon\Carbon::parse($birth);
                $y = now()->copy()->month($d->month)->day($d->day);
                if ($y->isPast()) $y->addYear();
                $diff = now()->diffInDays($y);
                return $diff <= 7 && $diff >= 0;
            } catch (\Exception $e) {
                return false;
            }
        });

        foreach ($customers as $customer) {
            foreach ($journeys as $journey) {
                if ($this->customerMatchesTriggerSegment($journey, $customer) 
                    && !$this->hasActiveExecution($journey, $customer)) {
                    $this->startTimeBasedJourney($journey, $customer);
                    $started++;
                }
            }
        }
        return $started;
    }

    public function scanAbandonedCarts(): int
    {
        return 0;
    }

    public function scanRfmChanges(): int
    {
        $started = 0;

        $journeys = Workflow::where('type', 'journey')
            ->where('is_active', true)
            ->where('trigger_event', 'rfm.changed')
            ->with('steps')
            ->get();

        if ($journeys->isEmpty()) return 0;

        $customers = Customer::with(['orders' => function ($q) {
            $q->whereIn('status', ['processing', 'completed']);
        }])->get();

        foreach ($customers as $customer) {
            try {
                $rfm = Insights::rfm($customer);
                $segmentResult = Insights::segment($rfm);
                $current = $segmentResult[0] ?? 'عادی';

                $meta = is_array($customer->meta) ? $customer->meta : [];
                $last = $meta['last_rfm_segment'] ?? null;

                if ($last === null) {
                    $meta['last_rfm_segment'] = $current;
                    $meta['last_rfm_check'] = now()->toDateTimeString();
                    $customer->meta = $meta;
                    $customer->save();
                    continue;
                }

                if ($last !== $current) {
                    foreach ($journeys as $journey) {
                        if ($this->customerMatchesTriggerSegment($journey, $customer) 
                            && !$this->hasActiveExecution($journey, $customer)) {

                            $this->startTimeBasedJourney($journey, $customer);

                            $meta['last_rfm_segment'] = $current;
                            $meta['last_rfm_check'] = now()->toDateTimeString();
                            $customer->meta = $meta;
                            $customer->save();

                            $started++;
                            break;
                        }
                    }

                    if ($started === 0 || !isset($meta['last_rfm_segment']) || $meta['last_rfm_segment'] !== $current) {
                        $meta['last_rfm_segment'] = $current;
                        $meta['last_rfm_check'] = now()->toDateTimeString();
                        $customer->meta = $meta;
                        $customer->save();
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return $started;
    }

    public function startTimeBasedJourney(Workflow $journey, Customer $customer): void
    {
        if ($this->hasActiveExecution($journey, $customer)) return;

        $first = optional($journey->steps->sortBy('step_order')->first())->step_order;
        if ($first === null) return;

        $ex = JourneyExecution::create([
            'workflow_id' => $journey->id,
            'customer_id' => $customer->id,
            'current_step_order' => $first,
            'status' => 'active',
            'context' => [
                'event' => $journey->trigger_event, 
                'started_at' => now()->toDateTimeString(), 
                'done_steps' => [], 
                'is_time_based' => true
            ],
            'next_run_at' => now(),
        ]);

        RunJourneyExecution::dispatch($ex->id);
    }

    private function hasActiveExecution(Workflow $journey, Customer $customer): bool
    {
        return JourneyExecution::where('workflow_id', $journey->id)
            ->where('customer_id', $customer->id)
            ->where('status', 'active')
            ->exists();
    }

    public function processExecution(JourneyExecution $execution): void
    {
        if ($execution->status !== 'active') return;

        $execution->loadMissing(['workflow.steps', 'customer']);

        $steps = $execution->workflow?->steps?->sortBy('step_order')->values() ?? collect();
        if ($steps->isEmpty()) {
            $execution->update(['status' => 'completed', 'next_run_at' => null]);
            return;
        }

        $step = $steps->firstWhere('step_order', $execution->current_step_order) ?: $steps->first();
        if (!$step) {
            $execution->update(['status' => 'completed', 'next_run_at' => null]);
            return;
        }

        $context = is_array($execution->context) ? $execution->context : [];
        $done = $context['done_steps'] ?? [];
        $next = $this->nextStepOrder($steps, $step->step_order);

        if ($step->type === 'wait') {
            $h = max(1, (int)($step->wait_hours ?: 1));
            $execution->update([
                'current_step_order' => $next ?? $step->step_order, 
                'next_run_at' => now()->addHours($h)
            ]);
            if ($next) {
                RunJourneyExecution::dispatch($execution->id)->delay(now()->addHours($h));
            } else {
                $execution->update(['status' => 'completed', 'next_run_at' => null]);
            }
            return;
        }

        if ($step->type === 'condition') {
            $pass = $this->evaluateCondition($execution, $step);
            $target = $pass 
                ? ($step->branch_yes_step_order ?? $next) 
                : ($step->branch_no_step_order ?? null);

            if ($target === null) {
                $execution->update(['status' => 'completed', 'next_run_at' => null]);
            } else {
                $execution->update(['current_step_order' => $target, 'next_run_at' => now()]);
                RunJourneyExecution::dispatch($execution->id);
            }
            return;
        }

        if ($step->type === 'action') {
            if (!isset($done[$step->step_order])) {
                $this->runAction($execution, $step);
                $done[$step->step_order] = now()->toDateTimeString();
                $context['done_steps'] = $done;
                $execution->context = $context;
                $execution->save();
            }

            if ($next === null) {
                $execution->update(['status' => 'completed', 'next_run_at' => null]);
            } else {
                $execution->update(['current_step_order' => $next, 'next_run_at' => now()]);
                RunJourneyExecution::dispatch($execution->id);
            }
            return;
        }

        $execution->update(['status' => 'completed', 'next_run_at' => null]);
    }

    private function nextStepOrder($steps, int $current): ?int
    {
        return $steps->first(fn($s) => $s->step_order > $current)?->step_order;
    }

    private function evaluateCondition(JourneyExecution $ex, JourneyStep $step): bool
    {
        $c = $ex->customer;
        $ctx = is_array($ex->context) ? $ex->context : [];
        $o = !empty($ctx['order_id']) ? Order::find($ctx['order_id']) : null;

        $field = $step->condition_field;
        $value = (string)($step->condition_value ?? '');

        return match ($field) {
            'in_segment' => $this->conditionInSegment($c, $value),
            'rfm_group' => $this->conditionRfmGroup($c, $value),
            'bought_after_trigger' => $this->conditionBoughtAfterTrigger($c, $o),
            'days_since_last_purchase' => $this->conditionDaysSinceLastPurchase($c, $value),
            'birthday_within' => $this->conditionBirthdayWithin($c, (int)($step->condition_value ?: 7)),
            default => true,
        };
    }

    private function conditionInSegment(Customer $c, string $v): bool
    {
        if (empty($v)) return true;
        if (ctype_digit($v)) {
            return $c->segments()->where('segments.id', (int)$v)->exists();
        }
        return $c->segments()->where('name', $v)->exists();
    }

    private function conditionRfmGroup(Customer $c, string $v): bool
    {
        if (empty($v)) return true;
        try {
            $rfm = Insights::rfm($c);
            [$seg] = Insights::segment($rfm);
            $normalized = strtolower(trim($v));
            return strtolower($seg) === $normalized || $seg === $v;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function conditionBoughtAfterTrigger(Customer $c, ?Order $o): bool
    {
        if (!$o) {
            return $c->orders()->where('placed_at', '>=', now()->subDays(90))->exists();
        }
        return $c->orders()
            ->where('id', '>', $o->id)
            ->whereIn('status', ['processing', 'completed'])
            ->exists();
    }

    private function conditionDaysSinceLastPurchase(Customer $c, string $v): bool
    {
        $days = (int)$v;
        if ($days <= 0) return true;

        $last = $c->orders()
            ->whereIn('status', ['processing', 'completed'])
            ->latest('placed_at')
            ->first();

        if (!$last) return false;

        return now()->diffInDays($last->placed_at) >= $days;
    }

    private function conditionBirthdayWithin(Customer $c, int $d): bool
    {
        $meta = is_array($c->meta) ? $c->meta : [];
        $birth = $meta['birth_date'] ?? $meta['birthday'] ?? null;
        if (!$birth) return false;

        try {
            $bd = \Carbon\Carbon::parse($birth);
            $next = now()->copy()->month($bd->month)->day($bd->day);
            if ($next->isPast()) $next->addYear();
            return now()->diffInDays($next) <= $d;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function customerMatchesTriggerSegment(Workflow $j, Customer $c): bool
    {
        if (!$j->trigger_segment_id) return true;
        return $c->segments()->where('segments.id', $j->trigger_segment_id)->exists();
    }

    private function runAction(JourneyExecution $ex, JourneyStep $step): void
    {
        $c = $ex->customer;
        if (!$c) return;

        $ctx = is_array($ex->context) ? $ex->context : [];
        $o = !empty($ctx['order_id']) ? Order::with('customer')->find($ctx['order_id']) : null;

        $m = LoyaltyMember::where('customer_id', $c->id)->first();

        $txt = $this->renderTemplate($step->action_template ?: '', $c, $o, $m);

        if ($step->action_type === 'sms' && $c->phone) {
            try { app(SmsManager::class)->send($c->phone, $txt); } catch (\Exception $e) {}
            return;
        }

        if ($step->action_type === 'email' && $c->email) {
            try {
                Mail::raw($txt, function ($mm) use ($c) {
                    $mm->to($c->email)->subject(config('brand.name', 'همدم'));
                });
            } catch (\Exception $e) {}
            return;
        }

        if ($step->action_type === 'messenger' && $c->phone) {
            try {
                $ch = $step->action_channel ?: 'all';
                ($ch === 'all') ? MessagingChannels::broadcast($c->phone, $txt) : MessagingChannels::sendVia($ch, $c->phone, $txt);
            } catch (\Exception $e) {}
            return;
        }

        if ($step->action_type === 'coupon') {
            try {
                $m = $m ?? app(\Modules\Loyalty\Services\LoyaltyService::class)->ensureMember($c);
                $p = $this->parseCouponFromText($step->action_template ?: '');
                app(\Modules\Loyalty\Services\LoyaltyService::class)->createCoupon($m, $step->label ?: 'هدیه سفر', $p['type'], $p['value'], 'journey');
            } catch (\Exception $e) {}
            return;
        }

        if ($step->action_type === 'add_segment') {
            try {
                $t = trim((string)($step->action_template ?: ''));
                if ($t) {
                    $seg = ctype_digit($t) ? Segment::find((int)$t) : Segment::where('name', $t)->first();
                    if ($seg) $seg->customers()->syncWithoutDetaching([$c->id]);
                }
            } catch (\Exception $e) {}
            return;
        }

        if ($step->action_type === 'notify_admin') {
            try {
                \Modules\Core\Entities\Ticket::create([
                    'customer_id' => $c->id,
                    'subject' => 'یادآوری سفر: ' . ($step->label ?: 'سفر خودکار'),
                    'priority' => 'normal',
                    'department' => 'پشتیبانی',
                    'status' => 'open',
                    'last_reply_at' => now()
                ]);
            } catch (\Exception $e) {}
        }
    }

    private function renderTemplate(string $tpl, Customer $c, ?Order $o, ?LoyaltyMember $m): string
    {
        $map = [
            '{name}' => $c->full_name ?? $c->name ?? '',
            '{نام}' => $c->full_name ?? $c->name ?? '',
            '{brand}' => config('brand.name', 'همدم'),
            '{برند}' => config('brand.name', 'همدم'),
            '{points}' => $m ? Num::fa($m->points_lifetime ?? 0) : '۰',
            '{امتیاز}' => $m ? Num::fa($m->points_lifetime ?? 0) : '۰',
            '{wallet}' => $m ? Money::show($m->wallet_balance ?? 0) : '۰',
            '{کیف_پول}' => $m ? Money::show($m->wallet_balance ?? 0) : '۰',
            '{referral_link}' => $m?->referral_link ?: route('club.register', [], false),
            '{لینک_دعوت}' => $m?->referral_link ?: route('club.register', [], false),
            '{phone}' => $c->phone ?? '',
            '{email}' => $c->email ?? '',
        ];

        if ($o) {
            $map['{order_id}'] = $o->id;
            $map['{مبلغ}'] = Money::show($o->total ?? 0);
            $map['{total}'] = Money::show($o->total ?? 0);
        }

        $out = strtr($tpl, $map);
        return trim($out) ?: 'پیام خودکار از طرف فروشگاه';
    }

    private function parseCouponFromText(string $t): array
    {
        $t = str_replace('٪', '%', $t);
        if (preg_match('/(\d+)\s*%/u', $t, $m)) {
            return ['type' => 'percent', 'value' => (int)$m[1]];
        }
        if (preg_match('/(\d+)\s*(تومان|ریال)/u', $t, $m)) {
            return ['type' => 'fixed', 'value' => (int)$m[1]];
        }
        if (preg_match('/(\d+)/u', $t, $m)) {
            return ['type' => 'percent', 'value' => (int)$m[1]];
        }
        return ['type' => 'percent', 'value' => 10];
    }
}

@extends('layouts.app')
@section('title', $product->name)
@section('heading', $product->name)
@section('subtitle', 'جزئیات کالا، موجودی و ثبت سفارش سریع')

@section('content')
@php
    $isMetal = in_array($product->formula_type, ['gold_jewelry', 'silver_jewelry'], true);
    $isSilver = $product->formula_type === 'silver_jewelry';
    $isFormula = $product->is_formula_based && !empty($product->formula);
    $metalName = $isSilver ? 'نقره' : 'طلا';
    $liveRate = $isSilver ? $liveSilverPrice : $liveGoldPrice;
    $metalTaxRate = (float) data_get($product->meta, 'metal_tax_rate', 0.10);
    $fixedUnitPrice = (float) $product->price;
@endphp

@if($isMetal)
    <div style="background:linear-gradient(135deg,#090d16,#101c2e);border:2px solid {{ $isSilver ? '#10b981' : '#f59e0b' }};border-radius:22px;padding:24px;margin-bottom:24px;box-shadow:0 10px 30px rgba(15,23,42,.25);">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
            <div style="display:flex;align-items:center;gap:14px;">
                <div style="font-size:2.4rem;">{{ $isSilver ? '🥈' : '👑' }}</div>
                <div>
                    <span style="display:inline-block;background:rgba(255,255,255,.08);color:#fff;padding:4px 12px;border-radius:999px;font-weight:900;font-size:.8rem;margin-bottom:4px;">محاسبه خودکار قیمت {{ $metalName }}</span>
                    <h3 style="margin:0;font-size:1.3rem;color:#ffffff;font-weight:900;">ماشین‌حساب قیمت {{ $metalName }}</h3>
                    <small class="muted" style="display:block;margin-top:6px;">روش گرفتن نرخ روز: {{ $priceSourceLabel }}</small>
                </div>
            </div>
            <div style="background:#000000;border:1px solid {{ $isSilver ? '#10b981' : '#f59e0b' }};padding:12px 22px;border-radius:16px;text-align:center;">
                <span class="muted" style="font-size:.78rem;display:block;">نرخ روز هر گرم {{ $metalName }}</span>
                <b style="font-size:1.35rem;color:{{ $isSilver ? '#10b981' : '#f59e0b' }};font-weight:1000;">@money($liveRate) <small style="font-size:.75rem;">@unit</small></b>
            </div>
        </div>

        <div style="background:var(--panel2);border:1px solid var(--line);padding:24px;border-radius:18px;margin-top:20px;">
            <div class="grid grid-4" style="gap:14px;margin-bottom:20px;">
                <div>
                    <label style="font-weight:800;color:var(--txt);">وزن {{ $metalName }} (گرم)</label>
                    <input id="calcWeight" type="number" step="0.001" value="{{ $product->live_gold_weight ?? 1.0 }}" oninput="runMetalCalculator()" class="ltr" style="font-size:1.15rem;font-weight:900;color:#38bdf8;text-align:right;">
                </div>
                <div>
                    <label style="font-weight:800;color:var(--txt);">اجرت ساخت (به @unit)</label>
                    <input id="calcAjrat" type="number" value="{{ $product->live_gold_ajrat ?? 0 }}" oninput="runMetalCalculator()" class="ltr" style="font-size:1.15rem;font-weight:900;color:#10b981;text-align:right;">
                </div>
                <div>
                    <label style="font-weight:800;color:var(--txt);">سود فروشگاه</label>
                    <input id="calcProfit" type="number" step="0.01" value="{{ $product->live_gold_profit ?? 0.07 }}" oninput="runMetalCalculator()" class="ltr" style="font-size:1.15rem;font-weight:900;color:#f59e0b;text-align:right;">
                </div>
                <div>
                    <label style="font-weight:800;color:var(--txt);">مالیات</label>
                    <input id="calcTax" type="number" step="0.01" value="{{ $metalTaxRate }}" oninput="runMetalCalculator()" class="ltr" style="font-size:1.15rem;font-weight:900;color:#a78bfa;text-align:right;">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;background:var(--panel);padding:20px;border-radius:16px;border:1px solid var(--line);">
                <div style="text-align:center;">
                    <span class="muted" style="font-size:.78rem;">ارزش {{ $metalName }} خام</span>
                    <b id="lblRawMetal" style="display:block;font-size:1.2rem;color:#38bdf8;font-weight:900;margin-top:2px;">—</b>
                </div>
                <div style="text-align:center;">
                    <span class="muted" style="font-size:.78rem;">مجموع اجرت</span>
                    <b id="lblAjrat" style="display:block;font-size:1.2rem;color:#10b981;font-weight:900;margin-top:2px;">—</b>
                </div>
                <div style="text-align:center;">
                    <span class="muted" style="font-size:.78rem;">سود فروشگاه</span>
                    <b id="lblProfit" style="display:block;font-size:1.2rem;color:#f59e0b;font-weight:900;margin-top:2px;">—</b>
                </div>
                <div style="text-align:center;">
                    <span class="muted" style="font-size:.78rem;">مالیات</span>
                    <b id="lblTax" style="display:block;font-size:1.2rem;color:#a78bfa;font-weight:900;margin-top:2px;">—</b>
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;margin-top:22px;padding-top:20px;border-top:1px solid var(--line);">
                <div>
                    <span style="font-size:.95rem;color:var(--txt);font-weight:700;">مبلغ نهایی یک واحد</span>
                    <b id="lblGrandTotal" style="display:block;font-size:2.2rem;color:{{ $isSilver ? '#10b981' : '#f59e0b' }};font-weight:1000;">—</b>
                </div>
                <div class="muted" style="font-size:.85rem;">این مبلغ هنگام ثبت سفارش، همان لحظه قفل می‌شود و بعداً با تغییر نرخ روز به‌هم نمی‌ریزد.</div>
            </div>
        </div>
    </div>
@elseif($isFormula)
    <div style="background:linear-gradient(135deg,#090d16,#101c2e);border:2px solid #10b981;border-radius:22px;padding:24px;margin-bottom:24px;box-shadow:0 10px 30px rgba(16,185,129,.15);">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;border-bottom:1px solid rgba(255,255,255,.1);padding-bottom:18px;margin-bottom:20px;">
            <div style="display:flex;align-items:center;gap:14px;">
                <div style="font-size:2.4rem;">🧮</div>
                <div>
                    <span style="display:inline-block;background:rgba(16,185,129,.2);color:#10b981;padding:4px 12px;border-radius:999px;font-weight:900;font-size:.8rem;margin-bottom:4px;">محاسبه قیمت با فرمول دلخواه</span>
                    <h3 style="margin:0;font-size:1.3rem;color:#ffffff;font-weight:900;">ماشین‌حساب فرمولی</h3>
                </div>
            </div>
            <div style="background:#000000;border:1px solid #10b981;padding:12px 22px;border-radius:16px;text-align:right;">
                <span class="muted" style="font-size:.78rem;display:block;">فرمول ثبت‌شده</span>
                <code style="font-size:1.05rem;color:#10b981;font-weight:bold;background:transparent;">{{ $product->formula }}</code>
            </div>
        </div>

        <div style="background:var(--panel2);border:1px solid var(--line);padding:24px;border-radius:18px;">
            <label style="font-size:.95rem;font-weight:900;color:var(--acc);margin-bottom:14px;display:block;">مقدارهای لازم را وارد کنید</label>
            <div id="mathInputsContainer" class="grid grid-4" style="gap:14px;margin-bottom:20px;">
                @if($product->formula_variables)
                    @foreach($product->formula_variables as $fieldName => $fieldValue)
                        <div>
                            <label style="font-weight:800;color:var(--txt);">{{ $fieldName }}</label>
                            <input data-math-var="{{ $fieldName }}" type="number" step="any" value="{{ $fieldValue }}" oninput="runMathCalculator()" class="ltr" style="font-size:1.15rem;font-weight:900;color:#10b981;text-align:right;">
                        </div>
                    @endforeach
                @else
                    @foreach(array_slice($customFormulaFields, 0, 2) as $fieldName)
                        <div>
                            <label style="font-weight:800;color:var(--txt);">{{ $fieldName }}</label>
                            <input data-math-var="{{ $fieldName }}" type="number" step="any" value="1" oninput="runMathCalculator()" class="ltr" style="font-size:1.15rem;font-weight:900;color:#10b981;text-align:right;">
                        </div>
                    @endforeach
                @endif
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;background:var(--panel);padding:22px;border-radius:16px;border:1px solid var(--line);">
                <div>
                    <span style="font-size:.95rem;color:var(--txt);font-weight:700;">مبلغ نهایی یک واحد</span>
                    <b id="lblMathResult" style="display:block;font-size:2.2rem;color:#10b981;font-weight:1000;">—</b>
                </div>
                <div class="muted" style="font-size:.85rem;">وقتی سفارش را ثبت کنید، همین مبلغ همراه با جزئیات ورودی‌ها داخل سفارش ذخیره می‌شود.</div>
            </div>
        </div>
    </div>
@else
    <div class="card" style="border-radius:20px;padding:24px;margin-bottom:24px;">
        <h3 style="margin-top:0">قیمت ثابت این کالا</h3>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <div class="muted">مبلغ هر واحد</div>
                <b id="lblFixedPrice" style="font-size:2rem;color:var(--ok);">@money($fixedUnitPrice) @unit</b>
            </div>
            <div class="muted" style="font-size:.85rem;">این کالا قیمت ثابت دارد و همان مبلغ وارد سفارش می‌شود.</div>
        </div>
    </div>
@endif

<div class="card" style="border-radius:22px;padding:24px;margin-bottom:24px;">
    <h3 style="margin-top:0">ثبت سفارش سریع</h3>
    <p class="muted" style="margin-top:0;">در این بخش می‌توانید مبلغی که همین حالا حساب شده را برای مشتری ثبت کنید تا بعداً با تغییر نرخ‌ها عوض نشود.</p>

    <form method="post" action="{{ url('/app/products/'.$product->id.'/sell') }}" id="quickOrderForm">
        @csrf
        <div class="grid grid-2" style="gap:14px;">
            <div>
                <label>انتخاب مشتری از فهرست</label>
                <select name="customer_id">
                    <option value="">یک مشتری را انتخاب کنید</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->full_name }} @if($customer->phone) — {{ $customer->phone }} @endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>تعداد</label>
                <input type="number" name="qty" id="saleQty" min="1" value="1" oninput="updateSaleSummary()" class="ltr">
            </div>
            <div>
                <label>اگر مشتری در فهرست نبود، نام او را بنویسید</label>
                <input type="text" name="customer_name" placeholder="مثال: علی رضایی">
            </div>
            <div>
                <label>شماره مشتری</label>
                <input type="text" name="customer_phone" placeholder="مثال: 0912..." class="ltr">
            </div>
        </div>

        <input type="hidden" name="weight" id="saleWeightInput">
        <input type="hidden" name="ajrat" id="saleAjratInput">
        <input type="hidden" name="profit_rate" id="saleProfitInput">
        <input type="hidden" name="tax_rate" id="saleTaxInput">
        <input type="hidden" name="formula_inputs_json" id="saleFormulaInputsJson">

        <div style="margin-top:18px;background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
            <div>
                <div class="muted" style="font-size:.8rem;">مبلغ یک واحد</div>
                <b id="saleUnitPriceLabel" style="font-size:1.2rem;color:var(--acc);">—</b>
            </div>
            <div>
                <div class="muted" style="font-size:.8rem;">تعداد</div>
                <b id="saleQtyLabel" style="font-size:1.2rem;color:var(--txt);">۱</b>
            </div>
            <div>
                <div class="muted" style="font-size:.8rem;">مبلغ کل سفارش</div>
                <b id="saleTotalLabel" style="font-size:1.3rem;color:var(--ok);">—</b>
            </div>
            <div>
                <div class="muted" style="font-size:.8rem;">مالیات ثبت‌شده</div>
                <b id="saleTaxLabel" style="font-size:1.2rem;color:#a78bfa;">—</b>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:18px;">
            <button type="submit" class="btn btn-primary" style="padding:12px 28px;font-size:1rem;font-weight:900;">ثبت سفارش و قفل کردن مبلغ</button>
        </div>
    </form>
</div>

<div class="grid grid-2" style="gap:16px;margin-bottom:24px;">
    <div class="card" style="border-radius:20px;padding:26px;">
        <h3 style="margin-top:0;font-size:1.25rem;font-weight:900;color:var(--acc);">مشخصات کالا</h3>
        <div style="display:grid;gap:12px;margin-top:16px;font-size:.95rem;">
            <div>کد کالا: <b class="ltr" style="color:var(--acc);display:inline-block;direction:ltr;">{{ $product->sku ?? 'بدون کد' }}</b></div>
            <div>دسته‌بندی: <b style="color:var(--txt);">{{ $product->category ?? 'ثبت نشده' }}</b></div>
            <div>قیمت فروش: <b style="color:var(--ok);">@money($product->price) @unit</b> | قیمت خرید: <b style="color:var(--mut);">@money($product->cost_price) @unit</b></div>
            <div>موجودی: <span style="font-size:1.15rem;font-weight:900;color:{{ $product->isLowStock() ? 'var(--bad)' : 'var(--txt)' }}">@fa($product->stock ?? 0) عدد</span> | حداقل موجودی: @fa($product->min_stock ?? 0)</div>
            @if($product->isLowStock())
                <div style="margin-top:6px;"><span class="badge b-bad" style="padding:6px 14px;font-size:.85rem;">موجودی رو به اتمام است</span></div>
            @endif
        </div>
    </div>

    <div class="card" style="border-radius:20px;padding:26px;">
        <h3 style="margin-top:0;font-size:1.25rem;font-weight:900;color:var(--ok);">ثبت حرکت انبار</h3>
        <form method="post" action="{{ url('/app/products/'.$product->id.'/move') }}">
            @csrf
            <div class="grid" style="gap:12px;">
                <div>
                    <label style="font-weight:bold;color:var(--txt);">نوع حرکت</label>
                    <select name="type" style="background:var(--panel2);border-radius:12px;padding:12px;">
                        <option value="in">ورود کالا</option>
                        <option value="out">خروج کالا</option>
                        <option value="adjust">اصلاح موجودی</option>
                    </select>
                </div>
                <div>
                    <label style="font-weight:bold;color:var(--txt);">تعداد <span style="color:var(--bad);">*</span></label>
                    <input name="qty" class="ltr" type="number" required placeholder="مثال: 20" style="background:var(--panel2);border-radius:12px;padding:12px;text-align:right;">
                </div>
                <div>
                    <label style="font-weight:bold;color:var(--txt);">توضیح</label>
                    <input name="reason" placeholder="مثال: رسید خرید یا فاکتور فروش" style="background:var(--panel2);border-radius:12px;padding:12px;">
                </div>
                <button type="submit" class="btn btn-primary" style="padding:12px;border-radius:12px;font-size:1rem;font-weight:900;">ثبت حرکت</button>
            </div>
        </form>
    </div>
</div>

<div class="card" style="border-radius:22px;padding:24px;">
    <h3 style="margin-top:0;font-size:1.2rem;font-weight:900;">سابقه حرکات انبار</h3>
    <div class="table-wrap">
    <table style="width:100%;border-spacing:0 8px;border-collapse:separate;">
        <thead>
            <tr style="color:var(--mut);font-size:.85rem;">
                <th style="padding-bottom:10px;">نوع حرکت</th>
                <th style="padding-bottom:10px;">تعداد</th>
                <th style="padding-bottom:10px;">موجودی بعد از ثبت</th>
                <th style="padding-bottom:10px;">توضیح</th>
                <th style="padding-bottom:10px;text-align:left;">زمان ثبت</th>
            </tr>
        </thead>
        <tbody>
        @forelse($product->movements as $m)
            <tr style="background:var(--panel2);box-shadow:0 4px 10px rgba(0,0,0,.06);">
                <td style="padding:14px;border-radius:0 14px 14px 0;">
                    <b style="color:{{ match($m->type){ 'in'=>'var(--ok)', 'out'=>'var(--bad)', default=>'var(--acc)' } }};font-size:1rem;">
                        {{ match($m->type){ 'in'=>'ورود کالا', 'out'=>'خروج کالا', default=>'اصلاح موجودی' } }}
                    </b>
                </td>
                <td style="padding:14px;" class="ltr"><span style="font-weight:bold;font-size:1.05rem;">{{ $m->type==='out'?'-':'+' }}@fa($m->qty)</span></td>
                <td style="padding:14px;"><span style="font-weight:900;color:var(--txt);font-size:1.05rem;">@fa($m->balance_after)</span></td>
                <td style="padding:14px;" class="muted">{{ $m->reason ?? '—' }}</td>
                <td style="padding:14px;text-align:left;border-radius:14px 0 0 14px;" class="muted ltr">@jdatetime($m->created_at)</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">هنوز حرکتی برای این کالا ثبت نشده است.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

<script>
const نوع_کالا = @json($isMetal ? 'فلز' : ($isFormula ? 'فرمولی' : 'ثابت'));
const نرخ_روز = {{ $liveRate ?? 0 }};
const واحد_پول = @json($unitLabel);
const فرمول_متن = @json((string) $product->formula);
const مبلغ_ثابت = {{ $fixedUnitPrice }};
let مبلغ_واحد_فعلی = مبلغ_ثابت;
let مالیات_واحد_فعلی = 0;

function نمایش_مبلغ(value) {
    return new Intl.NumberFormat('fa-IR').format(Math.round(value)) + ' ' + واحد_پول;
}

function escapeForRegExp(text) {
    return String(text).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function runMetalCalculator() {
    const weight = parseFloat(document.getElementById('calcWeight').value) || 0;
    const ajrat = parseFloat(document.getElementById('calcAjrat').value) || 0;
    const profitRate = parseFloat(document.getElementById('calcProfit').value) || 0.07;
    const taxRate = parseFloat(document.getElementById('calcTax').value) || 0.10;

    const rawMetalValue = weight * نرخ_روز;
    const totalAjrat = weight * ajrat;
    const storeProfit = (rawMetalValue + totalAjrat) * profitRate;
    const taxAmount = (totalAjrat + storeProfit) * taxRate;
    const grandTotal = Math.round(rawMetalValue + totalAjrat + storeProfit + taxAmount);

    document.getElementById('lblRawMetal').textContent = نمایش_مبلغ(rawMetalValue);
    document.getElementById('lblAjrat').textContent = نمایش_مبلغ(totalAjrat);
    document.getElementById('lblProfit').textContent = نمایش_مبلغ(storeProfit);
    document.getElementById('lblTax').textContent = نمایش_مبلغ(taxAmount);
    document.getElementById('lblGrandTotal').textContent = نمایش_مبلغ(grandTotal);

    مبلغ_واحد_فعلی = grandTotal;
    مالیات_واحد_فعلی = taxAmount;

    document.getElementById('saleWeightInput').value = weight;
    document.getElementById('saleAjratInput').value = ajrat;
    document.getElementById('saleProfitInput').value = profitRate;
    document.getElementById('saleTaxInput').value = taxRate;

    updateSaleSummary(grandTotal, taxAmount);
}

function runMathCalculator() {
    let expression = فرمول_متن;
    const values = {};

    document.querySelectorAll('#mathInputsContainer input').forEach(input => {
        const name = input.getAttribute('data-math-var');
        values[name] = parseFloat(input.value) || 0;
    });

    const sortedNames = Object.keys(values).sort((a, b) => b.length - a.length);
    sortedNames.forEach(name => {
        const pattern = new RegExp(escapeForRegExp(name), 'g');
        expression = expression.replace(pattern, values[name]);
    });

    try {
        const cleanExpression = expression.replace(/[^0-9\+\-\*\/\(\)\.\s]/g, '');
        const result = Math.round(Function('return (' + cleanExpression + ');')());
        document.getElementById('lblMathResult').textContent = نمایش_مبلغ(result);
        مبلغ_واحد_فعلی = result;
        مالیات_واحد_فعلی = 0;
        document.getElementById('saleFormulaInputsJson').value = JSON.stringify(values);
        updateSaleSummary(result, 0);
    } catch (error) {
        document.getElementById('lblMathResult').textContent = '—';
        مبلغ_واحد_فعلی = 0;
        مالیات_واحد_فعلی = 0;
        document.getElementById('saleFormulaInputsJson').value = JSON.stringify(values);
        updateSaleSummary(0, 0);
    }
}

function updateSaleSummary(forcedUnitPrice = null, forcedTax = null) {
    const qty = Math.max(1, parseInt(document.getElementById('saleQty').value || '1', 10));
    let unitPrice = 0;
    let unitTax = 0;

    if (نوع_کالا === 'فلز') {
        unitPrice = forcedUnitPrice !== null ? forcedUnitPrice : مبلغ_واحد_فعلی;
        unitTax = forcedTax !== null ? forcedTax : مالیات_واحد_فعلی;
    } else if (نوع_کالا === 'فرمولی') {
        unitPrice = forcedUnitPrice !== null ? forcedUnitPrice : مبلغ_واحد_فعلی;
        unitTax = 0;
    } else {
        unitPrice = مبلغ_ثابت;
        unitTax = 0;
    }

    const total = unitPrice * qty;
    const totalTax = unitTax * qty;

    document.getElementById('saleQtyLabel').textContent = new Intl.NumberFormat('fa-IR').format(qty);
    document.getElementById('saleUnitPriceLabel').textContent = نمایش_مبلغ(unitPrice);
    document.getElementById('saleTotalLabel').textContent = نمایش_مبلغ(total);
    document.getElementById('saleTaxLabel').textContent = نمایش_مبلغ(totalTax);
}

window.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('calcWeight')) {
        runMetalCalculator();
    } else if (document.getElementById('lblMathResult')) {
        runMathCalculator();
    } else {
        updateSaleSummary(مبلغ_ثابت, 0);
    }
});
</script>
@endsection

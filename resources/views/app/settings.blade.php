@extends('layouts.app')
@section('title','تنظیمات')
@section('heading','تنظیمات')
@section('subtitle','پیکربندی کامل برنامه')

@section('content')
<form method="post" action="{{ url('/app/settings') }}" enctype="multipart/form-data">
    @csrf

    {{-- برند --}}
    <div class="card">
        <h3 style="margin-top:0">🏷️ مشخصات برند</h3>
        <div class="grid grid-2">
            <div><label>نام برنامه</label><input name="brand_name" value="{{ $values['brand_name'] ?? '' }}"></div>
            <div><label>شعار</label><input name="brand_tagline" value="{{ $values['brand_tagline'] ?? '' }}"></div>
            <div><label>نام شرکت/برند مادر</label><input name="brand_owner" value="{{ $values['brand_owner'] ?? '' }}"></div>
            <div><label>نشانی سایت</label><input name="brand_url" value="{{ $values['brand_url'] ?? '' }}" class="ltr"></div>
            <div><label>ایمیل پشتیبانی</label><input name="brand_support_email" value="{{ $values['brand_support_email'] ?? '' }}" class="ltr"></div>
            <div><label>شمارهٔ تماس پشتیبانی</label><input name="support_phone" value="{{ $values['support_phone'] ?? '' }}" class="ltr"></div>
        </div>
    </div>

    {{-- واحد پول --}}
    <div class="card">
        <h3 style="margin-top:0">💰 واحد پول</h3>
        <div class="grid grid-2">
            <div><label>همهٔ مبلغ‌ها با کدام واحد نشان داده شوند؟</label>
                <select name="currency_unit">
                    <option value="toman" @selected(($values['currency_unit'] ?? 'toman')==='toman')>تومان</option>
                    <option value="rial" @selected(($values['currency_unit'] ?? '')==='rial')>ریال</option>
                </select>
            </div>
            <div><label>ضریب تبدیل قدیمی (برای سازگاری؛ در نمایش جدید استفاده نمی‌شود)</label><input name="currency_divisor" value="{{ $values['currency_divisor'] ?? '1' }}" class="ltr"></div>
        </div>
        <p class="muted" style="font-size:.8rem;margin-bottom:0">عددهای ذخیره‌شده همان‌طور که هستند نمایش داده می‌شوند؛ اگر فروشگاه ووکامرس تومان ارسال می‌کند، در همین سامانه هم همان تومان نمایش داده می‌شود.</p>
    </div>

    {{-- تنظیمات قیمت‌گذاری کالاها --}}
    <div class="card">
        <h3 style="margin-top:0">🧮 تنظیمات قیمت‌گذاری کالاها</h3>
        <div class="grid grid-2">
            <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
                <h4 style="margin:0 0 10px;">گرفتن نرخ روز طلا و نقره</h4>
                <div style="display:grid;gap:12px;">
                    <div>
                        <label>روش گرفتن نرخ روز</label>
                        @php $priceMode = $values['metal_price_source_mode'] ?? 'api_then_json'; @endphp
                        <select name="metal_price_source_mode">
                            <option value="api" @selected($priceMode==='api')>فقط از ای‌پی‌آی</option>
                            <option value="json" @selected($priceMode==='json')>فقط از جیسون</option>
                            <option value="api_then_json" @selected($priceMode==='api_then_json')>اول ای‌پی‌آی، اگر نشد جیسون</option>
                            <option value="json_then_api" @selected($priceMode==='json_then_api')>اول جیسون، اگر نشد ای‌پی‌آی</option>
                            <option value="manual" @selected($priceMode==='manual')>فقط نرخ دستی</option>
                        </select>
                    </div>
                    <div><label>نشانی جیسون نرخ‌ها</label><input name="metal_price_json_url" value="{{ $values['metal_price_json_url'] ?? '' }}" class="ltr" placeholder="https://example.com/prices.json"></div>
                    <div class="grid grid-2" style="gap:12px;">
                        <div><label>مسیر قیمت طلا در جیسون</label><input name="metal_price_json_gold_path" value="{{ $values['metal_price_json_gold_path'] ?? 'gold' }}" class="ltr" placeholder="data.gold"></div>
                        <div><label>مسیر قیمت نقره در جیسون</label><input name="metal_price_json_silver_path" value="{{ $values['metal_price_json_silver_path'] ?? 'silver' }}" class="ltr" placeholder="data.silver"></div>
                    </div>
                    <div>
                        <label>واحد مبلغ در جیسون</label>
                        @php $jsonUnit = $values['metal_price_json_unit'] ?? 'toman'; @endphp
                        <select name="metal_price_json_unit">
                            <option value="toman" @selected($jsonUnit==='toman')>تومان</option>
                            <option value="rial" @selected($jsonUnit==='rial')>ریال</option>
                        </select>
                    </div>
                </div>
                <p class="muted" style="font-size:.8rem;margin:12px 0 0;">اگر نشانی جیسون وارد شود، برنامه می‌تواند از آن هم نرخ روز را بخواند. مسیرها را به شکل نقطه‌ای بنویسید؛ مثل <span class="ltr">data.gold</span>.</p>
            </div>

            <div style="display:grid;gap:14px;">
                <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
                    <h4 style="margin:0 0 10px;">نرخ پشتیبان</h4>
                    <div class="grid grid-2" style="gap:12px;">
                        <div><label>نرخ پشتیبان طلا (بر پایه واحد پول فعال)</label><input name="fintech_live_gold_fallback_price" value="{{ $values['fintech_live_gold_fallback_price'] ?? '' }}" class="ltr" placeholder="مثال: 4580000"></div>
                        <div><label>نرخ پشتیبان نقره (بر پایه واحد پول فعال)</label><input name="fintech_live_silver_fallback_price" value="{{ $values['fintech_live_silver_fallback_price'] ?? '' }}" class="ltr" placeholder="مثال: 85000"></div>
                    </div>
                </div>
                <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
                    <h4 style="margin:0 0 10px;">پیش‌فرض‌های طلا و نقره</h4>
                    <div class="grid grid-2" style="gap:12px;">
                        <div><label>سود پیش‌فرض طلا</label><input name="gold_default_profit" value="{{ $values['gold_default_profit'] ?? '0.07' }}" class="ltr"></div>
                        <div><label>مالیات پیش‌فرض طلا</label><input name="gold_default_tax" value="{{ $values['gold_default_tax'] ?? ($values['vat_rate'] ?? '0.10') }}" class="ltr"></div>
                        <div><label>سود پیش‌فرض نقره</label><input name="silver_default_profit" value="{{ $values['silver_default_profit'] ?? '0.07' }}" class="ltr"></div>
                        <div><label>مالیات پیش‌فرض نقره</label><input name="silver_default_tax" value="{{ $values['silver_default_tax'] ?? ($values['vat_rate'] ?? '0.10') }}" class="ltr"></div>
                    </div>
                </div>
            </div>
        </div>

        <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;margin-top:14px;">
            <h4 style="margin:0 0 10px;">نام‌های آماده برای کالاهای محاسباتی</h4>
            <label>هر نام را در یک خط بنویسید</label>
            <textarea name="product_formula_fields" rows="6" placeholder="هر نام را در یک خط بنویسید">{{ $values['product_formula_fields'] ?? "طول\nعرض\nارتفاع\nتعداد\nمساحت" }}</textarea>
            <p class="muted" style="font-size:.8rem;margin:12px 0 0;">این نام‌ها در فرم ثبت کالا و صفحه محاسبه نشان داده می‌شوند تا کار با کالاهای محاسباتی ساده‌تر شود.</p>
        </div>
    </div>

    {{-- تنظیمات فاکتور --}}
    <div class="card">
        <h3 style="margin-top:0">🧾 تنظیمات فاکتور</h3>
        <div class="grid grid-2">
            <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
                <h4 style="margin:0 0 10px;">مشخصات فروشگاه در فاکتور</h4>
                <div class="grid grid-2" style="gap:12px;">
                    <div><label>نام فروشگاه در فاکتور</label><input id="invoiceStoreName" name="invoice_store_name" value="{{ $values['invoice_store_name'] ?? ($values['brand_name'] ?? '') }}"></div>
                    <div><label>شماره تماس در فاکتور</label><input id="invoicePhone" name="invoice_phone" value="{{ $values['invoice_phone'] ?? ($values['support_phone'] ?? '') }}" class="ltr"></div>
                    <div style="grid-column:1/-1;"><label>نشانی فروشگاه</label><textarea id="invoiceAddress" name="invoice_address" rows="3">{{ $values['invoice_address'] ?? '' }}</textarea></div>
                    <div style="grid-column:1/-1;"><label>یادداشت داخل فاکتور</label><textarea id="invoiceNote" name="invoice_note" rows="3">{{ $values['invoice_note'] ?? 'این فاکتور بر اساس اطلاعات ثبت‌شده در سامانه ساخته شده است.' }}</textarea></div>
                    <div style="grid-column:1/-1;"><label>متن پایین فاکتور</label><textarea id="invoiceFooter" name="invoice_footer" rows="2">{{ $values['invoice_footer'] ?? 'سپاس از خرید شما' }}</textarea></div>
                </div>
            </div>

            <div style="display:grid;gap:14px;">
                <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
                    <h4 style="margin:0 0 10px;">ظاهر فاکتور</h4>
                    <div class="grid grid-2" style="gap:12px;">
                        <div>
                            <label>اندازه کاغذ</label>
                            @php $invoicePaper = $values['invoice_paper_size'] ?? 'a4'; @endphp
                            <select id="invoicePaperSize" name="invoice_paper_size">
                                <option value="a4" @selected($invoicePaper==='a4')>برگه بزرگ</option>
                                <option value="a5" @selected($invoicePaper==='a5')>برگه کوچک</option>
                            </select>
                        </div>
                        <div><label>رنگ اصلی فاکتور</label><input id="invoicePrimaryColor" name="invoice_primary_color" value="{{ $values['invoice_primary_color'] ?? '#0ea5e9' }}" class="ltr"></div>
                        <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0"><input id="invoiceLogoEnabled" type="checkbox" name="invoice_logo_enabled" value="1" style="width:auto" @checked(($values['invoice_logo_enabled'] ?? '1')=='1')> نمایش لوگو</label>
                        <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0"><input id="invoiceSellerInfoEnabled" type="checkbox" name="invoice_seller_info_enabled" value="1" style="width:auto" @checked(($values['invoice_seller_info_enabled'] ?? '1')=='1')> نمایش اطلاعات فروشگاه</label>
                        <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0"><input id="invoiceCustomerPhoneEnabled" type="checkbox" name="invoice_customer_phone_enabled" value="1" style="width:auto" @checked(($values['invoice_customer_phone_enabled'] ?? '1')=='1')> نمایش شماره مشتری</label>
                        <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0"><input id="invoiceTaxDetailsEnabled" type="checkbox" name="invoice_tax_details_enabled" value="1" style="width:auto" @checked(($values['invoice_tax_details_enabled'] ?? '1')=='1')> نمایش جزئیات مالیات</label>
                    </div>
                </div>

                <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
                    <h4 style="margin:0 0 10px;">لوگوی فاکتور</h4>
                    <input type="file" name="invoice_logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-hint="لوگوی فاکتور؛ بهتر است مربع یا افقی و سبک باشد.">
                    <input id="invoiceLogoPath" name="invoice_logo" value="{{ $values['invoice_logo'] ?? '' }}" class="ltr" placeholder="یا نشانی لوگو را وارد کنید" style="margin-top:10px;">
                    <p class="muted" style="font-size:.8rem;margin:10px 0 0;">اگر خالی بماند، از لوگوی اصلی برنامه استفاده می‌شود.</p>
                </div>
            </div>
        </div>

        <div style="margin-top:16px;background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <h4 style="margin:0;">پیش‌نمایش فاکتور قبل از ذخیره</h4>
                <span class="badge b-ok">نمای زنده</span>
            </div>
            <div id="invoicePreviewBox" style="background:#ffffff;color:#111827;border-radius:16px;padding:20px;max-width:900px;margin:auto;transition:.2s;">
                <div id="invoicePreviewInner" style="max-width:820px;margin:auto;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;border-bottom:2px solid {{ $values['invoice_primary_color'] ?? '#0ea5e9' }};padding-bottom:14px;margin-bottom:14px;" id="invoicePreviewHead">
                        <div style="display:flex;gap:12px;align-items:flex-start;">
                            <img id="invoicePreviewLogo" src="{{ !empty($values['invoice_logo']) ? (str_starts_with($values['invoice_logo'], 'http://') || str_starts_with($values['invoice_logo'], 'https://') ? $values['invoice_logo'] : asset($values['invoice_logo'])) : asset(config('brand.logo')) }}" style="max-width:90px;max-height:90px;object-fit:contain;{{ (($values['invoice_logo_enabled'] ?? '1')=='1') ? '' : 'display:none;' }}">
                            <div>
                                <div style="font-size:1.5rem;font-weight:900;color:{{ $values['invoice_primary_color'] ?? '#0ea5e9' }};" id="invoicePreviewTitle">فاکتور فروش</div>
                                <div style="margin-top:6px;font-weight:900;" id="invoicePreviewStoreName">{{ $values['invoice_store_name'] ?? ($values['brand_name'] ?? 'نام فروشگاه') }}</div>
                                <div id="invoicePreviewSellerInfo" style="margin-top:6px;line-height:1.9;{{ (($values['invoice_seller_info_enabled'] ?? '1')=='1') ? '' : 'display:none;' }}">
                                    <div id="invoicePreviewAddress">{{ $values['invoice_address'] ?? 'نشانی فروشگاه' }}</div>
                                    <div id="invoicePreviewPhone">{{ $values['invoice_phone'] ?? ($values['support_phone'] ?? 'شماره تماس') }}</div>
                                </div>
                            </div>
                        </div>
                        <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:12px;min-width:220px;">
                            <div>شماره سفارش: <b>۱۴۰۵۰۳۰۰۱</b></div>
                            <div>تاریخ ثبت: <b>{{ \Modules\Core\Support\Jalali::datetime(now()) }}</b></div>
                            <div>وضعیت: <b>در حال آماده‌سازی</b></div>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;" id="invoicePreviewGrid">
                        <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:12px;">
                            <div style="font-weight:800;margin-bottom:8px;color:{{ $values['invoice_primary_color'] ?? '#0ea5e9' }};">مشخصات خریدار</div>
                            <div>نام خریدار: <b>مشتری نمونه</b></div>
                            <div id="invoicePreviewCustomerPhoneRow" style="{{ (($values['invoice_customer_phone_enabled'] ?? '1')=='1') ? '' : 'display:none;' }}">شماره تماس: <b>۰۹۱۲۳۴۵۶۷۸۹</b></div>
                            <div>واحد پول: <b>{{ ($values['currency_unit'] ?? 'toman') === 'rial' ? 'ریال' : 'تومان' }}</b></div>
                        </div>
                        <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:12px;">
                            <div style="font-weight:800;margin-bottom:8px;color:{{ $values['invoice_primary_color'] ?? '#0ea5e9' }};">خلاصه مبلغ</div>
                            <div>جمع مبلغ کالاها: <b>۱۲٬۵۰۰٬۰۰۰ {{ ($values['currency_unit'] ?? 'toman') === 'rial' ? 'ریال' : 'تومان' }}</b></div>
                            <div id="invoicePreviewTaxRow" style="{{ (($values['invoice_tax_details_enabled'] ?? '1')=='1') ? '' : 'display:none;' }}">جمع مالیات: <b>۲۵۰٬۰۰۰ {{ ($values['currency_unit'] ?? 'toman') === 'rial' ? 'ریال' : 'تومان' }}</b></div>
                            <div style="margin-top:6px;font-size:1.05rem;">مبلغ نهایی قابل پرداخت: <b id="invoicePreviewPayable" style="color:{{ $values['invoice_primary_color'] ?? '#0ea5e9' }};">۱۲٬۷۵۰٬۰۰۰ {{ ($values['currency_unit'] ?? 'toman') === 'rial' ? 'ریال' : 'تومان' }}</b></div>
                        </div>
                    </div>
                    <div style="margin-top:14px;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
                        <div style="display:grid;grid-template-columns:60px 1fr 120px 140px 140px;background:#f1f5f9;font-weight:800;">
                            <div style="padding:10px;">ردیف</div><div style="padding:10px;">شرح</div><div style="padding:10px;">تعداد</div><div style="padding:10px;">مبلغ واحد</div><div style="padding:10px;">جمع</div>
                        </div>
                        <div style="display:grid;grid-template-columns:60px 1fr 120px 140px 140px;">
                            <div style="padding:10px;border-top:1px solid #e5e7eb;">۱</div><div style="padding:10px;border-top:1px solid #e5e7eb;">کالای نمونه</div><div style="padding:10px;border-top:1px solid #e5e7eb;">۱</div><div style="padding:10px;border-top:1px solid #e5e7eb;">۱۲٬۵۰۰٬۰۰۰</div><div style="padding:10px;border-top:1px solid #e5e7eb;">۱۲٬۷۵۰٬۰۰۰</div>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 280px;gap:12px;margin-top:14px;" id="invoicePreviewBottomGrid">
                        <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:12px;white-space:pre-wrap;" id="invoicePreviewNote">{{ $values['invoice_note'] ?? 'این فاکتور بر اساس اطلاعات ثبت‌شده در سامانه ساخته شده است.' }}</div>
                        <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:12px;">
                            <div style="display:flex;justify-content:space-between;gap:8px;"><span>جمع مبلغ کالاها</span><b>۱۲٬۵۰۰٬۰۰۰</b></div>
                            <div id="invoicePreviewTaxTotalRow" style="display:flex;justify-content:space-between;gap:8px;{{ (($values['invoice_tax_details_enabled'] ?? '1')=='1') ? '' : 'display:none;' }}"><span>مالیات</span><b>۲۵۰٬۰۰۰</b></div>
                            <div style="display:flex;justify-content:space-between;gap:8px;font-size:1.05rem;border-top:1px solid #e5e7eb;padding-top:8px;margin-top:8px;"><span>قابل پرداخت</span><b style="color:{{ $values['invoice_primary_color'] ?? '#0ea5e9' }};">۱۲٬۷۵۰٬۰۰۰</b></div>
                        </div>
                    </div>
                    <div id="invoicePreviewFooter" style="margin-top:14px;padding-top:10px;border-top:1px dashed #cbd5e1;text-align:center;color:#475569;">{{ $values['invoice_footer'] ?? 'سپاس از خرید شما' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- درگاه پرداخت --}}
    <div class="card">
        <h3 style="margin-top:0">💳 درگاه پرداخت</h3>
        <label>کدام درگاه پرداخت فعال باشد؟</label>
        @php $pg = $values['payment_default'] ?? 'zarinpal'; @endphp
        <select name="payment_default" id="pgSel" style="max-width:320px" onchange="pgBox()">
            <option value="zarinpal" @selected($pg==='zarinpal')>زرین‌پال</option>
            <option value="zibal" @selected($pg==='zibal')>زیبال</option>
            <option value="idpay" @selected($pg==='idpay')>آیدی‌پی</option>
            <option value="nextpay" @selected($pg==='nextpay')>نکست‌پی</option>
            <option value="payping" @selected($pg==='payping')>پی‌پینگ</option>
            <option value="sadad" @selected($pg==='sadad')>سداد (بانک ملی)</option>
            <option value="behpardakht" @selected($pg==='behpardakht')>به‌پرداخت (بانک ملت)</option>
            <option value="saman" @selected($pg==='saman')>سامان (بانک سامان)</option>
            <option value="parsian" @selected($pg==='parsian')>پارسیان (بانک پارسیان)</option>
        </select>

        <div class="pgbox" data-pg="zarinpal" style="margin-top:14px"><label>کد مرچنت زرین‌پال</label><input name="zarinpal_merchant_id" class="ltr" placeholder="کد ۳۶ کاراکتری زرین‌پال را وارد کنید"></div>
        <div class="pgbox" data-pg="zibal" style="margin-top:14px"><label>کد مرچنت زیبال</label><input name="zibal_merchant" class="ltr" placeholder="کد مرچنت زیبال را وارد کنید"></div>
        <div class="pgbox" data-pg="idpay" style="margin-top:14px"><label>کلید دسترسی آیدی‌پی</label><input name="idpay_api_key" class="ltr" placeholder="کلید دسترسی آیدی‌پی"></div>
        <div class="pgbox" data-pg="nextpay" style="margin-top:14px"><label>کلید دسترسی نکست‌پی</label><input name="nextpay_api_key" class="ltr" placeholder="کلید دسترسی نکست‌پی"></div>
        <div class="pgbox" data-pg="payping" style="margin-top:14px"><label>توکن پی‌پینگ</label><input name="payping_token" class="ltr" placeholder="توکن پی‌پینگ"></div>
        <div class="pgbox" data-pg="sadad" style="margin-top:14px"><div class="grid grid-2"><div><label>شمارهٔ ترمینال سداد</label><input name="sadad_terminal" value="{{ $values['sadad_terminal'] ?? '' }}" class="ltr"></div><div><label>کلید سداد</label><input name="sadad_key" class="ltr" placeholder="برای تغییر وارد کنید"></div></div></div>
        <div class="pgbox" data-pg="behpardakht" style="margin-top:14px"><div class="grid grid-2"><div><label>شمارهٔ ترمینال به‌پرداخت</label><input name="mellat_terminal" value="{{ $values['mellat_terminal'] ?? '' }}" class="ltr"></div><div><label>کلید به‌پرداخت</label><input name="mellat_key" class="ltr" placeholder="برای تغییر وارد کنید"></div></div></div>
        <div class="pgbox" data-pg="saman" style="margin-top:14px"><div class="grid grid-2"><div><label>شمارهٔ ترمینال سامان</label><input name="saman_terminal" value="{{ $values['saman_terminal'] ?? '' }}" class="ltr"></div><div><label>کلید سامان</label><input name="saman_key" class="ltr" placeholder="برای تغییر وارد کنید"></div></div></div>
        <div class="pgbox" data-pg="parsian" style="margin-top:14px"><div class="grid grid-2"><div><label>شمارهٔ ترمینال پارسیان</label><input name="parsian_terminal" value="{{ $values['parsian_terminal'] ?? '' }}" class="ltr"></div><div><label>کلید پارسیان</label><input name="parsian_key" class="ltr" placeholder="برای تغییر وارد کنید"></div></div></div>
    </div>

    {{-- پنل پیامک --}}
    <div class="card">
        <h3 style="margin-top:0">✉️ سامانهٔ پیامک</h3>
        <label>کدام سامانهٔ پیامک فعال باشد؟</label>
        @php $sp = $values['sms_default'] ?? 'smsir'; @endphp
        <select name="sms_default" id="smsSel" style="max-width:320px" onchange="smsBox()">
            <option value="smsir" @selected($sp==='smsir')>پیامک اس‌ام‌اس‌دات‌آی‌آر</option>
            <option value="melipayamak" @selected($sp==='melipayamak')>ملی‌پیامک</option>
            <option value="kavenegar" @selected($sp==='kavenegar')>کاوه‌نگار</option>
        </select>

        <div class="smsbox" data-sms="smsir" style="margin-top:14px"><div class="grid grid-2"><div><label>کلید دسترسی پیامک اس‌ام‌اس‌دات‌آی‌آر</label><input name="smsir_api_key" class="ltr" placeholder="کلید دسترسی"></div><div><label>شمارهٔ خط</label><input name="smsir_line_number" value="{{ $values['smsir_line_number'] ?? '' }}" class="ltr"></div></div></div>
        <div class="smsbox" data-sms="melipayamak" style="margin-top:14px"><div class="grid grid-2"><div><label>نام کاربری ملی‌پیامک</label><input name="melipayamak_username" value="{{ $values['melipayamak_username'] ?? '' }}" class="ltr"></div><div><label>رمز عبور ملی‌پیامک</label><input type="password" name="melipayamak_password" placeholder="برای تغییر وارد کنید"></div><div><label>شمارهٔ خط ملی‌پیامک</label><input name="melipayamak_from" value="{{ $values['melipayamak_from'] ?? '' }}" class="ltr"></div></div></div>
        <div class="smsbox" data-sms="kavenegar" style="margin-top:14px"><div class="grid grid-2"><div><label>کلید دسترسی کاوه‌نگار</label><input name="kavenegar_api_key" class="ltr" placeholder="کلید دسترسی کاوه‌نگار"></div><div><label>شمارهٔ خط کاوه‌نگار</label><input name="kavenegar_sender" value="{{ $values['kavenegar_sender'] ?? '' }}" class="ltr"></div></div></div>
    </div>

    {{-- پنل مشتریان --}}
    <div class="card">
        <h3 style="margin-top:0">👤 پنل اختصاصی مشتریان</h3>
        <div class="grid grid-2">
            <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0">
                <input type="checkbox" name="portal_enabled" value="1" style="width:auto" @checked(($values['portal_enabled'] ?? '1')=='1')>
                فعال‌سازی پنل مشتریان
            </label>
            <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0">
                <input type="checkbox" name="portal_referral_enabled" value="1" style="width:auto" @checked(($values['portal_referral_enabled'] ?? '1')=='1')>
                فعال‌سازی رفرال و زیرمجموعه‌گیری
            </label>
            <div><label>راه ارسال کد ورود</label><select name="portal_otp_channel">
                @php $oc=$values['portal_otp_channel'] ?? 'sms'; @endphp
                <option value="sms" @selected($oc==='sms')>فقط پیامک</option>
                <option value="whatsapp" @selected($oc==='whatsapp')>فقط واتساپ</option>
                <option value="both" @selected($oc==='both')>پیامک و واتساپ</option>
            </select></div>
            <div><label>اعتبار کد ورود (دقیقه)</label><input name="portal_otp_ttl_minutes" value="{{ $values['portal_otp_ttl_minutes'] ?? '5' }}" class="ltr"></div>
            <div><label>فاصله درخواست مجدد کد (ثانیه)</label><input name="portal_otp_resend_seconds" value="{{ $values['portal_otp_resend_seconds'] ?? '60' }}" class="ltr"></div>
            <div><label>حداکثر تلاش اشتباه</label><input name="portal_otp_max_attempts" value="{{ $values['portal_otp_max_attempts'] ?? '5' }}" class="ltr"></div>
            <div><label>عمق رفرال چندسطحی</label><input name="portal_referral_depth" value="{{ $values['portal_referral_depth'] ?? '1' }}" class="ltr" placeholder="1 تا 5"></div>
            <div><label>اعتبار پیش‌فرض کوپن‌ها (روز)</label><input name="portal_coupon_days" value="{{ $values['portal_coupon_days'] ?? '30' }}" class="ltr"></div>
        </div>
        <label style="margin-top:10px">متن پیام کد ورود</label>
        <textarea name="portal_otp_message" rows="3" class="ltr">{{ $values['portal_otp_message'] ?? 'کد ورود شما به باشگاه مشتریان: {code}\nاین کد تا {minutes} دقیقه معتبر است.' }}</textarea>
        <p class="muted" style="font-size:.8rem;margin-bottom:0">می‌توانید از این دو جای خالی استفاده کنید: <code>{code}</code> و <code>{minutes}</code></p>
    </div>

    {{-- تنظیمات ویجت دستیار --}}
    <div class="card">
        <h3 style="margin-top:0">🤖 تنظیمات ویجت دستیار</h3>
        <div class="grid grid-2">
            <div><label>عنوان ویجت</label><input name="assistant_widget_title" value="{{ $values['assistant_widget_title'] ?? 'دستیار مشتری‌یار' }}"></div>
            <div><label>رنگ اصلی</label><input name="assistant_widget_color" value="{{ $values['assistant_widget_color'] ?? '#0ea5e9' }}" class="ltr"></div>
            <div>
                <label>لوگوی ویجت، اختیاری</label>
                <input type="file" name="assistant_widget_logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-hint="لوگوی مربع با فرمت عکس یا برداری؛ اندازه پیشنهادی ۱۲۸×۱۲۸ یا ۲۵۶×۲۵۶؛ حداکثر ۱ مگابایت.">
                <input name="assistant_widget_logo" value="{{ $values['assistant_widget_logo'] ?? '' }}" class="ltr" placeholder="یا نشانی لوگو را وارد کنید" style="margin-top:8px">
                <p class="muted" style="font-size:.78rem;margin:.35rem 0 0">پیشنهاد: لوگوی مربع، اندازه ۱۲۸×۱۲۸ یا ۲۵۶×۲۵۶، حداکثر ۱ مگابایت.</p>
            </div>
            <div><label>متن کوتاه کنار آیکن</label><input name="assistant_widget_label" value="{{ $values['assistant_widget_label'] ?? 'چت هوشمند' }}"></div>
            <label style="display:flex;align-items:center;gap:8px;color:var(--txt);font-weight:700;margin:0">
                <input type="checkbox" name="assistant_widget_label_enabled" value="1" style="width:auto" @checked(($values['assistant_widget_label_enabled'] ?? '1')=='1')>
                نمایش متن کنار آیکن
            </label>
        </div>
        <label style="margin-top:10px">پیام خوش‌آمد</label>
        <textarea name="assistant_widget_welcome" rows="3">{{ $values['assistant_widget_welcome'] ?? 'سلام! من دستیار مشتری‌یار هستم. سوال خود را بپرسید.' }}</textarea>
        <div class="grid grid-2" style="margin-top:14px">
            <div style="background:var(--panel2);border:1px solid var(--line);border-radius:14px;padding:14px">
                <b>پیش‌نمایش آیکن</b>
                <div style="display:flex;align-items:center;gap:10px;margin-top:12px">
                    <span style="background:#0f172a;color:#fff;border:1px solid var(--line);border-radius:14px;padding:8px 11px">{{ $values['assistant_widget_label'] ?? 'چت هوشمند' }}</span>
                    <span style="display:inline-grid;place-items:center;width:58px;height:58px;border-radius:20px;background:linear-gradient(135deg,{{ $values['assistant_widget_color'] ?? '#0ea5e9' }},#10b981);font-size:26px">🤖</span>
                </div>
            </div>
            <div>
                <label>کد نصب ویجت روی سایت</label>
                <input class="ltr" readonly onclick="this.select()" value="<script src='{{ url('/widget/assistant.js') }}'></script>">
                <p class="muted" style="font-size:.8rem">این کد را در سایت یا وردپرس قرار دهید تا پنجره گفت‌وگو نمایش داده شود.</p>
            </div>
        </div>
    </div>

    {{-- پیام‌رسان‌ها --}}
    <div class="card">
        <h3 style="margin-top:0">💬 اتصال پیام‌رسان‌ها</h3>
        <p class="muted" style="margin-top:0">می‌توانید چند پیام‌رسان را با هم روشن کنید؛ پیام‌ها بدون اختلال از کانال‌های فعال ارسال می‌شوند. برای هر کانال، اطلاعات اتصال همان سرویس را وارد کنید.</p>
        @php
            $chHelp = [
                'whatsapp' => 'برای واتساپ به نشانی سرویس، توکن و شماره مقصد نیاز دارید.',
                'telegram' => 'توکن ربات و شناسه گفت‌وگو را وارد کنید.',
                'bale'     => 'توکن ربات بله و شناسه گفت‌وگو را وارد کنید.',
                'rubika'   => 'برای روبیکا نشانی سرویس، توکن و شناسه گفت‌وگو را وارد کنید.',
                'eitaa'    => 'توکن و شناسه گفت‌وگو را وارد کنید.',
            ];
        @endphp
        @foreach(['whatsapp'=>'واتساپ','telegram'=>'تلگرام','bale'=>'بله','rubika'=>'روبیکا','eitaa'=>'ایتا'] as $ck=>$cl)
            <div style="border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px">
                <label style="display:flex;align-items:center;gap:8px;margin:0;color:var(--txt);font-weight:700">
                    <input type="checkbox" name="channel_{{ $ck }}_enabled" value="1" style="width:auto" @checked(($values['channel_'.$ck.'_enabled'] ?? '0')=='1')>
                    روشن کردن {{ $cl }}
                </label>
                <p class="muted" style="font-size:.78rem;margin:8px 0 6px">{{ $chHelp[$ck] }}</p>
                <div class="grid grid-2">
                    <div><label>توکن یا کلید {{ $cl }}</label><input name="channel_{{ $ck }}_token" placeholder="برای تغییر وارد کنید" class="ltr"></div>
                    @if($ck==='whatsapp')
                        <div><label>نشانی سرویس واتساپ</label><input name="channel_whatsapp_endpoint" value="{{ $values['channel_whatsapp_endpoint'] ?? '' }}" class="ltr" placeholder="https://..."></div>
                        <div><label>شماره مقصد پیش‌فرض واتساپ</label><input name="channel_whatsapp_to" value="{{ $values['channel_whatsapp_to'] ?? '' }}" class="ltr" placeholder="98912..."></div>
                    @elseif($ck==='telegram')
                        <div><label>شناسه گفت‌وگو</label><input name="channel_telegram_chatid" value="{{ $values['channel_telegram_chatid'] ?? '' }}" class="ltr"></div>
                    @elseif($ck==='bale')
                        <div><label>شناسه گفت‌وگو</label><input name="channel_bale_chatid" value="{{ $values['channel_bale_chatid'] ?? '' }}" class="ltr"></div>
                    @elseif($ck==='rubika')
                        <div><label>نشانی سرویس روبیکا</label><input name="channel_rubika_endpoint" value="{{ $values['channel_rubika_endpoint'] ?? '' }}" class="ltr" placeholder="https://..."></div>
                        <div><label>شناسه گفت‌وگو</label><input name="channel_rubika_chatid" value="{{ $values['channel_rubika_chatid'] ?? '' }}" class="ltr"></div>
                    @elseif($ck==='eitaa')
                        <div><label>شناسه گفت‌وگو</label><input name="channel_eitaa_chatid" value="{{ $values['channel_eitaa_chatid'] ?? '' }}" class="ltr"></div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- مالیات --}}
    <div class="card">
        <h3 style="margin-top:0">🧾 مالیات و سامانهٔ مودیان</h3>
        <div class="grid grid-2">
            <div><label>نرخ مالیات بر ارزش افزوده (مثلاً ۰.۱۰)</label><input name="vat_rate" value="{{ $values['vat_rate'] ?? '' }}" class="ltr"></div>
            <div><label>شناسهٔ حافظهٔ مالیاتی</label><input name="moadian_memory_id" class="ltr" placeholder="برای تغییر وارد کنید"></div>
            <div><label>نشانی سامانهٔ مودیان</label><input name="moadian_base_url" value="{{ $values['moadian_base_url'] ?? '' }}" class="ltr"></div>
        </div>
    </div>

    <div class="card" style="display:flex;gap:12px;justify-content:space-between;align-items:center;flex-wrap:wrap">
        <button class="btn" type="submit">💾 ذخیرهٔ تنظیمات</button>
        <a class="btn btn-ghost" href="{{ url('/app/settings/export') }}">⬇ گرفتن نسخهٔ پشتیبان</a>
    </div>
</form>

<script>
function pgBox(){var v=document.getElementById('pgSel').value;document.querySelectorAll('.pgbox').forEach(function(b){b.style.display=b.getAttribute('data-pg')===v?'block':'none';});}
function smsBox(){var v=document.getElementById('smsSel').value;document.querySelectorAll('.smsbox').forEach(function(b){b.style.display=b.getAttribute('data-sms')===v?'block':'none';});}

function updateInvoicePreview(){
    const storeName = document.getElementById('invoiceStoreName');
    const address = document.getElementById('invoiceAddress');
    const phone = document.getElementById('invoicePhone');
    const note = document.getElementById('invoiceNote');
    const footer = document.getElementById('invoiceFooter');
    const paperSize = document.getElementById('invoicePaperSize');
    const primaryColor = document.getElementById('invoicePrimaryColor');
    const logoPath = document.getElementById('invoiceLogoPath');
    const logoEnabled = document.getElementById('invoiceLogoEnabled');
    const sellerInfoEnabled = document.getElementById('invoiceSellerInfoEnabled');
    const customerPhoneEnabled = document.getElementById('invoiceCustomerPhoneEnabled');
    const taxDetailsEnabled = document.getElementById('invoiceTaxDetailsEnabled');

    document.getElementById('invoicePreviewStoreName').textContent = storeName.value || 'نام فروشگاه';
    document.getElementById('invoicePreviewAddress').textContent = address.value || 'نشانی فروشگاه';
    document.getElementById('invoicePreviewPhone').textContent = phone.value || 'شماره تماس';
    document.getElementById('invoicePreviewNote').textContent = note.value || 'این فاکتور بر اساس اطلاعات ثبت‌شده در سامانه ساخته شده است.';
    document.getElementById('invoicePreviewFooter').textContent = footer.value || 'سپاس از خرید شما';

    document.getElementById('invoicePreviewHead').style.borderBottomColor = primaryColor.value || '#0ea5e9';
    document.getElementById('invoicePreviewTitle').style.color = primaryColor.value || '#0ea5e9';
    document.getElementById('invoicePreviewPayable').style.color = primaryColor.value || '#0ea5e9';

    document.querySelectorAll('#invoicePreviewBox [data-preview-color]').forEach(function(el){
        el.style.color = primaryColor.value || '#0ea5e9';
    });

    document.getElementById('invoicePreviewLogo').style.display = logoEnabled.checked ? '' : 'none';
    document.getElementById('invoicePreviewSellerInfo').style.display = sellerInfoEnabled.checked ? '' : 'none';
    document.getElementById('invoicePreviewCustomerPhoneRow').style.display = customerPhoneEnabled.checked ? '' : 'none';
    document.getElementById('invoicePreviewTaxRow').style.display = taxDetailsEnabled.checked ? '' : 'none';
    document.getElementById('invoicePreviewTaxTotalRow').style.display = taxDetailsEnabled.checked ? 'flex' : 'none';

    const box = document.getElementById('invoicePreviewBox');
    box.style.maxWidth = paperSize.value === 'a5' ? '620px' : '900px';

    if (logoPath.value.trim() !== '') {
        document.getElementById('invoicePreviewLogo').src = logoPath.value.trim();
    }
}

pgBox(); smsBox();
['invoiceStoreName','invoiceAddress','invoicePhone','invoiceNote','invoiceFooter','invoicePaperSize','invoicePrimaryColor','invoiceLogoPath','invoiceLogoEnabled','invoiceSellerInfoEnabled','invoiceCustomerPhoneEnabled','invoiceTaxDetailsEnabled'].forEach(function(id){
    var el=document.getElementById(id);
    if(!el) return;
    el.addEventListener('input', updateInvoicePreview);
    el.addEventListener('change', updateInvoicePreview);
});
var invoiceLogoFileInput = document.querySelector('input[name="invoice_logo_file"]');
if(invoiceLogoFileInput){
    invoiceLogoFileInput.addEventListener('change', function(){
        if(this.files && this.files[0]){
            var reader = new FileReader();
            reader.onload = function(e){
                document.getElementById('invoicePreviewLogo').src = e.target.result;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
}
updateInvoicePreview();
</script>
@endsection

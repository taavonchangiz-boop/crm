@extends('layouts.app')
@section('title','کمپین‌های پیشرفته')
@section('heading','کمپین‌های پیشرفته و همه‌جانبه')
@section('subtitle','ارسال پیام هدفمند همراه با تولید خودکار لینک دعوت اختصاصی و جدول پاداش')

@section('content')
@php
    $statusMap = [
        'draft'   => ['پیش‌نویس', 'b-mut', 'در انتظار ارسال یا تنظیم نهایی'],
        'queued'  => ['در صف پردازش', 'b-warn', 'در حال آماده‌سازی برای ارسال دسته‌ای'],
        'sending' => ['در حال ارسال', 'b-warn', 'ارسال فعال توسط سرور'],
        'sent'    => ['ارسال‌شده', 'b-ok', 'تمام پیام‌ها با موفقیت ارسال شدند'],
    ];
@endphp

<!-- نوار آماری بالای صفحه -->
<div style="background:linear-gradient(135deg,rgba(56,189,248,.12),rgba(16,185,129,.08),rgba(245,158,11,.05));border:1px solid var(--line);border-radius:22px;padding:26px 24px;margin-bottom:24px;box-shadow:0 10px 30px rgba(0,0,0,.15);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:18px;">
        <div>
            <h2 style="margin:0 0 6px;font-size:1.4rem;font-weight:900;color:var(--txt);">مرکز فرماندهی کمپین‌ها و بازاریابی بازگشتی</h2>
            <p class="muted" style="margin:0;font-size:.9rem;line-height:1.8;max-width:700px;">
                در این بخش می‌توانید پیام‌های بازاریابی خود را به‌صورت کاملاً هدفمند بر اساس <b style="color:#38bdf8;">رفتار و سوابق خرید مشتریان</b> یا <b style="color:#10b981;">گروه‌های دلخواه</b> از طریق پیامک، ایمیل و پیام‌رسان‌ها (واتس‌اپ، بله، ایتا و تلگرام) ارسال کنید. هر کمپین به‌طور خودکار یک <b style="color:#f59e0b;">لینک دعوت اختصاصی</b> و <b style="color:#a78bfa;">جدول پاداش</b> برای مخاطبان می‌سازد.
            </p>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <button class="btn btn-primary" onclick="switchTab('creatorTab')" style="padding:10px 20px;font-size:.95rem;font-weight:800;border-radius:14px;box-shadow:0 6px 20px rgba(56,189,248,.25);">➕ ساخت کمپین جدید</button>
        </div>
    </div>

    <!-- ۳ کارت آماری کوچک -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;margin-top:22px;padding-top:20px;border-top:1px solid rgba(255,255,255,.08);">
        <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;display:flex;align-items:center;gap:14px;">
            <div style="font-size:2.2rem;background:rgba(56,189,248,.12);padding:10px;border-radius:14px;color:#38bdf8;">📈</div>
            <div>
                <div class="muted" style="font-size:.78rem;font-weight:600;">درآمد به‌دست‌آمده از کمپین‌ها</div>
                <div style="font-size:1.35rem;font-weight:900;color:#38bdf8;margin-top:2px;">@money($totalRevenue)</div>
            </div>
        </div>
        <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;display:flex;align-items:center;gap:14px;">
            <div style="font-size:2.2rem;background:rgba(245,158,11,.12);padding:10px;border-radius:14px;color:#f59e0b;">🔗</div>
            <div>
                <div class="muted" style="font-size:.78rem;font-weight:600;">کلیک روی لینک‌های دعوت</div>
                <div style="font-size:1.35rem;font-weight:900;color:#f59e0b;margin-top:2px;">@fa(number_format($totalClicks)) <span style="font-size:.8rem;font-weight:500;">بازدیدکننده جدید</span></div>
            </div>
        </div>
        <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;display:flex;align-items:center;gap:14px;">
            <div style="font-size:2.2rem;background:rgba(16,185,129,.12);padding:10px;border-radius:14px;color:#10b981;">⚡</div>
            <div>
                <div class="muted" style="font-size:.78rem;font-weight:600;">تعداد کل کمپین‌ها</div>
                <div style="font-size:1.35rem;font-weight:900;color:#10b981;margin-top:2px;">@fa($campaigns->total()) <span style="font-size:.8rem;font-weight:500;">کمپین ثبت‌شده</span></div>
            </div>
        </div>
    </div>
</div>

<!-- زبانه‌های جابه‌جایی -->
<div class="tabs-header" style="display:flex;gap:10px;margin-bottom:20px;border-bottom:1px solid var(--line);padding-bottom:10px;overflow-x:auto;">
    <button class="tab-btn active" id="btn-listTab" onclick="switchTab('listTab')" style="padding:10px 18px;font-size:.95rem;font-weight:800;background:var(--panel);border:1px solid var(--line);color:var(--txt);border-radius:14px;cursor:pointer;transition:.2s;">📣 فهرست کمپین‌ها و گزارش‌ها</button>
    <button class="tab-btn" id="btn-creatorTab" onclick="switchTab('creatorTab')" style="padding:10px 18px;font-size:.95rem;font-weight:800;background:var(--panel);border:1px solid var(--line);color:var(--txt);border-radius:14px;cursor:pointer;transition:.2s;display:flex;align-items:center;gap:6px;"><span style="color:#38bdf8;">➕</span> ساخت کمپین جدید</button>
    <button class="tab-btn" id="btn-guideTab" onclick="switchTab('guideTab')" style="padding:10px 18px;font-size:.95rem;font-weight:800;background:var(--panel);border:1px solid var(--line);color:var(--txt);border-radius:14px;cursor:pointer;transition:.2s;">🧠 راهنمای افزایش بازدهی کمپین‌ها</button>
</div>

<!-- زبانه ۱: فهرست کمپین‌ها -->
<div id="listTab" class="tab-content">
    <div class="card" style="border-radius:20px;padding:22px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
            <h3 style="margin:0;font-size:1.2rem;font-weight:800;color:var(--txt);">فهرست کمپین‌های بازاریابی</h3>
            <span class="muted" style="font-size:.85rem;">وضعیت ارسال‌ها به‌صورت لحظه‌ای به‌روزرسانی می‌شود</span>
        </div>

        <div class="table-wrap">
        <table style="width:100%;border-collapse:separate;border-spacing:0 8px;">
            <thead>
                <tr style="color:var(--mut);font-size:.85rem;text-align:right;">
                    <th style="padding-bottom:10px;">نام کمپین</th>
                    <th style="padding-bottom:10px;">کانال ارتباطی</th>
                    <th style="padding-bottom:10px;">گروه هدف</th>
                    <th style="padding-bottom:10px;">وضعیت</th>
                    <th style="padding-bottom:10px;">پیشرفت ارسال</th>
                    <th style="padding-bottom:10px;text-align:center;">تحلیل سودآوری و عملکرد</th>
                    <th style="padding-bottom:10px;text-align:left;">عملیات</th>
                </tr>
            </thead>
            <tbody>
            @forelse($campaigns as $c)
                @php 
                    [$lbl, $cls, $tip] = $statusMap[$c->status] ?? [$c->status, 'b-mut', '']; 
                    $pct = $c->total > 0 ? round(($c->sent / $c->total) * 100) : 0;
                @endphp
                <tr style="background:var(--panel2);box-shadow:0 4px 12px rgba(0,0,0,.08);transition:all .2s;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 20px rgba(0,0,0,.15)';" onmouseout="this.style.transform='';this.style.boxShadow='0 4px 12px rgba(0,0,0,.08)';">
                    <td style="padding:16px;border-radius:0 16px 16px 0;">
                        <b style="color:var(--txt);font-size:1.05rem;">{{ $c->name }}</b>
                        <div class="muted" style="font-size:.78rem;margin-top:4px;">نشانی دعوت: <span class="ltr" style="color:var(--acc);display:inline-block;direction:ltr;">/club/c/{{ $c->referral_slug ?: $c->id }}</span></div>
                    </td>
                    <td style="padding:16px;">
                        <span style="display:inline-flex;align-items:center;gap:6px;font-weight:700;font-size:.9rem;color:var(--txt);">
                            <span style="font-size:1.2rem;">
                                {{ match($c->channel){ 'whatsapp'=>'🟢', 'telegram'=>'🔵', 'bale'=>'💬', 'eitaa'=>'🟠', 'email'=>'📧', default=>'📱' } }}
                            </span>
                            {{ $channels[$c->channel] ?? $c->channel }}
                        </span>
                    </td>
                    <td style="padding:16px;">
                        <div style="font-weight:700;font-size:.9rem;color:var(--acc);">{{ $segments[$c->segment] ?? $c->segment }}</div>
                        @if($c->segment === 'custom_segs' && data_get($c->meta,'segment_id'))
                            @php $segName = optional($dynamicSegments->firstWhere('id', data_get($c->meta,'segment_id')))->name; @endphp
                            <div style="font-size:.78rem;color:#38bdf8;margin-top:2px;font-weight:600;">👥 گروه انتخابی: {{ $segName ?: 'گروه ذخیره‌شده' }}</div>
                        @endif
                        @if($c->rfm_group && $c->rfm_group !== 'all')
                            <div style="font-size:.78rem;color:#f59e0b;margin-top:2px;font-weight:600;">🎯 سابقه خرید: {{ $rfmGroups[$c->rfm_group] ?? $c->rfm_group }}</div>
                        @endif
                    </td>
                    <td style="padding:16px;" title="{{ $tip }}">
                        <span class="badge {{ $cls }}" style="padding:6px 12px;font-size:.85rem;">{{ $lbl }}</span>
                    </td>
                    <td style="padding:16px;direction:ltr;text-align:right;" class="ltr">
                        <div style="display:flex;justify-content:space-between;font-size:.8rem;font-weight:800;color:var(--txt);margin-bottom:4px;">
                            <span>@fa($c->sent) / @fa($c->total)</span>
                            <span style="color:var(--acc);">@fa($pct)٪</span>
                        </div>
                        <div style="width:140px;height:8px;background:var(--panel);border-radius:999px;overflow:hidden;border:1px solid var(--line);">
                            <div style="height:100%;width:{{ $pct }}%;background:linear-gradient(90deg,#38bdf8,#10b981);border-radius:999px;transition:width .5s;"></div>
                        </div>
                    </td>
                    <td style="padding:16px;text-align:center;">
                        <a href="{{ url('/app/campaigns/'.$c->id.'/report') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:rgba(56,189,248,.10);border:1px solid rgba(56,189,248,.25);color:#38bdf8;font-weight:800;font-size:.85rem;border-radius:12px;text-decoration:none;transition:.2s;" onmouseover="this.style.background='rgba(56,189,248,.20)'" onmouseout="this.style.background='rgba(56,189,248,.10)'">
                            📊 مشاهده گزارش تحلیلی ←
                        </a>
                    </td>
                    <td style="padding:16px;text-align:left;border-radius:16px 0 0 16px;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                            @if(in_array($c->status, ['draft', 'sent']))
                                <form method="post" action="{{ url('/app/campaigns/'.$c->id.'/send') }}">
                                    @csrf
                                    <button class="btn btn-primary" style="padding:8px 14px;font-size:.85rem;font-weight:800;border-radius:10px;">🚀 ارسال</button>
                                </form>
                            @else
                                <button class="btn btn-ghost disabled" disabled style="padding:8px 14px;font-size:.85rem;opacity:0.5;">در حال ارسال</button>
                            @endif
                            <form method="post" action="{{ url('/app/campaigns/'.$c->id) }}" onsubmit="return confirm('آیا از حذف دائم این کمپین اطمینان دارید؟')">
                                @csrf @method('DELETE')
                                <button class="btn btn-ghost" style="padding:8px 12px;font-size:.85rem;color:var(--bad);border-radius:10px;" title="حذف کمپین">🗑️</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty" style="padding:60px;background:var(--panel2);border-radius:18px;">
                        <div style="font-size:3rem;margin-bottom:10px;">📢</div>
                        <h4 style="margin:0 0 6px;color:var(--txt);">هنوز هیچ کمپینی ساخته نشده است</h4>
                        <p class="muted" style="margin:0 0 18px;font-size:.9rem;">برای ارسال اولین کمپین و تولید خودکار لینک‌های دعوت، روی دکمهٔ زیر کلیک کنید.</p>
                        <button class="btn btn-primary" onclick="switchTab('creatorTab')">➕ ساخت اولین کمپین</button>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:20px;">{{ $campaigns->links() }}</div>
    </div>
</div>

<!-- زبانه ۲: فرم ساخت کمپین جدید -->
<div id="creatorTab" class="tab-content" style="display:none;">
    <div class="card" style="border-radius:22px;padding:28px;background:var(--panel);box-shadow:0 10px 40px rgba(0,0,0,.20);max-width:1100px;margin:0 auto;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;border-bottom:1px solid var(--line);padding-bottom:16px;">
            <div style="font-size:2rem;">✨</div>
            <div>
                <h3 style="margin:0 0 4px;font-size:1.35rem;font-weight:900;color:var(--txt);">ساخت کمپین هدفمند با پاداش و لینک معرفی خودکار</h3>
                <p class="muted" style="margin:0;font-size:.88rem;">مشخصات پیام، مخاطبان هدف و پاداش‌های معرفی دوستان را به زبان ساده تعیین کنید.</p>
            </div>
        </div>

        <form method="post" action="{{ url('/app/campaigns') }}">
            @csrf

            <!-- بخش ۱: عمومی -->
            <h4 style="margin:0 0 12px;color:var(--acc);font-size:1.05rem;">۱. مشخصات کلی و کانال ارتباطی</h4>
            <div class="grid grid-3" style="gap:16px;margin-bottom:24px;">
                <div>
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">نام کمپین <span style="color:var(--bad);">*</span></label>
                    <input name="name" required placeholder="مثال: جشواره بهاره ویژه مشتریان" style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;">
                </div>
                <div>
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">عبارت دلخواه در آدرس لینک معرفی</label>
                    <input name="referral_slug" class="ltr" placeholder="مثال: spring-fest" style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;text-align:right;">
                    <small class="muted" style="font-size:.75rem;">اگر خالی باشد، از روی نام کمپین ساخته می‌شود</small>
                </div>
                <div>
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">ارسال از طریق <span style="color:var(--bad);">*</span></label>
                    <select name="channel" style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;">
                        @foreach($channels as $k => $v)
                            <option value="{{ $k }}" @selected($k==='whatsapp')>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- بخش ۲: مخاطبان هدف -->
            <h4 style="margin:0 0 12px;color:var(--acc);font-size:1.05rem;">۲. انتخاب هوشمند مخاطبان هدف</h4>
            <div class="grid grid-2" style="gap:16px;margin-bottom:24px;background:var(--panel2);padding:20px;border-radius:18px;border:1px solid var(--line);">
                <div>
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">گروه اصلی مشتریان <span style="color:var(--bad);">*</span></label>
                    <select id="campaignSegmentSelect" name="segment" onchange="toggleCampaignSegmentBox()" style="width:100%;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;">
                        @foreach($segments as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">فیلتر بر اساس سوابق و رفتار خرید <span style="color:#f59e0b;">⭐ بسیار مؤثر</span></label>
                    <select name="rfm_group" style="width:100%;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;">
                        @foreach($rfmGroups as $k => $v)
                            <option value="{{ $k }}" @selected($k==='all')>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="campaignSegmentBox" style="display:none;grid-column:1/-1;">
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">کدام گروه ذخیره‌شده؟</label>
                    <select name="segment_id" style="width:100%;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;">
                        <option value="">یک گروه را انتخاب کنید</option>
                        @foreach($dynamicSegments as $seg)
                            <option value="{{ $seg->id }}">{{ $seg->name }} (@fa($seg->members_count) نفر)</option>
                        @endforeach
                    </select>
                    <small class="muted" style="display:block;margin-top:6px;">اگر «اعضای یک گروه ذخیره‌شده» را انتخاب کنید، کمپین فقط برای همان گروه فرستاده می‌شود.</small>
                </div>
            </div>

            <!-- بخش ۳: پاداش‌ها -->
            <h4 style="margin:0 0 12px;color:var(--acc);font-size:1.05rem;">۳. تعیین پاداش معرفی دوستان (اختیاری)</h4>
            <div style="background:linear-gradient(135deg,rgba(16,185,129,.08),rgba(56,189,248,.05));padding:20px;border-radius:18px;border:1px solid rgba(16,185,129,.20);margin-bottom:24px;">
                <p class="muted" style="margin:0 0 14px;font-size:.85rem;line-height:1.6;">
                    اگر می‌خواهید مشتریان با ارسال لینک دعوت خود پاداش بگیرند، موارد زیر را تنظیم کنید. در صورت لغو عضویت یا تقلب، پاداش‌ها به‌صورت هوشمند مسدود یا بازپس گرفته می‌شوند.
                </p>
                <div class="grid grid-2" style="gap:16px;">
                    <div>
                        <label style="font-size:.85rem;font-weight:700;color:var(--txt);">زمان اهدای پاداش</label>
                        <select name="reward_event" style="width:100%;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;">
                            <option value="referral_registered">به محض ثبت‌نام دوست جدید با لینک دعوت</option>
                            <option value="referral_purchase">پس از اولین خرید موفقیت‌آمیزِ فرد دعوت‌شده</option>
                            <option value="campaign_click">به ازای هر کلیک و بازدید از طریق لینک دعوت</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:.85rem;font-weight:700;color:var(--txt);">مقدار پاداش (به امتیاز باشگاه یا اعتبار کیف پول)</label>
                        <input name="reward_value" type="number" value="100" class="ltr" style="width:100%;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:12px;color:#10b981;font-size:1.1rem;font-weight:900;text-align:right;">
                    </div>
                </div>
            </div>

            <!-- بخش ۴: متن پیام -->
            <h4 style="margin:0 0 12px;color:var(--acc);font-size:1.05rem;">۴. متن پیام و متغیرهای خودکار</h4>
            <div style="margin-bottom:24px;">
                <div>
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">موضوع پیام (فقط برای ارسال از طریق ایمیل)</label>
                    <input name="subject" placeholder="مثال: هدیه و اعتبار ویژه مخصوص شما" style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:12px;color:var(--txt);font-size:.95rem;margin-bottom:14px;">
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:10px;">
                    <label style="font-size:.85rem;font-weight:700;color:var(--txt);">متن اصلی پیام <span style="color:var(--bad);">*</span></label>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                        <span class="muted" style="font-size:.78rem;">جای‌گذاری خودکار با کلیک:</span>
                        <button type="button" class="badge b-ok placeholder-tag" onclick="insertTag('{نام}')" title="نام کامل مشتری">🧑 {نام}</button>
                        <button type="button" class="badge b-ok placeholder-tag" onclick="insertTag('{برند}')" title="نام فروشگاه یا کسب‌وکار">🏢 {برند}</button>
                        <button type="button" class="badge b-warn placeholder-tag" onclick="insertTag('{لینک_دعوت}')" title="لینک دعوت انحصاری کاربر">🔗 {لینک_دعوت}</button>
                        <button type="button" class="badge b-warn placeholder-tag" onclick="insertTag('{امتیاز}')" title="مجموع امتیازات وفاداری">⭐ {امتیاز}</button>
                        <button type="button" class="badge b-warn placeholder-tag" onclick="insertTag('{کیف_پول}')" title="موجودی کیف پول">💳 {کیف_پول}</button>
                        <button type="button" class="badge b-mut placeholder-tag" onclick="insertTag('{گروه_رفتاری}')" title="عنوان گروه رفتاری">🎯 {گروه_رفتاری}</button>
                    </div>
                </div>

                <textarea id="campaignMessageInput" name="message" rows="5" required style="width:100%;background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:16px;color:var(--txt);font-size:1rem;line-height:1.9;font-family:inherit;" placeholder="سلام {نام} عزیز!&#10;شما در حال حاضر {امتیاز} امتیاز و {کیف_پول} اعتبار در باشگاه {برند} دارید.&#10;با دعوت از دوستانتان از طریق لینک زیر، به ازای هر نفر ۱۰۰ امتیاز هدیه بگیرید:&#10;{لینک_دعوت}"></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:20px;padding-top:20px;border-top:1px solid var(--line);">
                <button type="button" class="btn btn-ghost" onclick="switchTab('listTab')" style="padding:12px 24px;">انصراف</button>
                <button type="submit" class="btn btn-primary" style="padding:12px 36px;font-size:1.05rem;font-weight:900;border-radius:14px;box-shadow:0 8px 25px rgba(56,189,248,.30);">✨ ذخیره و آماده‌سازی کمپین</button>
            </div>
        </form>
    </div>
</div>

<!-- زبانه ۳: راهنمای استراتژیک -->
<div id="guideTab" class="tab-content" style="display:none;">
    <div class="card" style="border-radius:22px;padding:28px;max-width:1000px;margin:0 auto;background:var(--panel);">
        <h3 style="margin-top:0;font-size:1.4rem;color:var(--acc);margin-bottom:12px;">💡 راهنمای استراتژیک افزایش بازدهی و سودآوری کمپین‌ها</h3>
        <p class="muted" style="line-height:1.8;font-size:.95rem;">
            برای اینکه کمپین‌های شما بالاترین میزان فروش و جذب مخاطب را به همراه داشته باشند، پیشنهاد می‌کنیم ۳ اصل طلایی زیر را در متن و تنظیمات خود رعایت کنید:
        </p>

        <div style="display:grid;gap:16px;margin-top:20px;">
            <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:20px;border-right:4px solid #38bdf8;">
                <h4 style="margin:0 0 8px;color:#38bdf8;font-size:1.1rem;">۱. استفاده حداکثری از جای خالی لینک دعوت اختصاصی <code>{لینک_دعوت}</code></h4>
                <p class="muted" style="margin:0;font-size:.9rem;line-height:1.7;">
                    سیستم به‌صورت خودکار برای تک‌تک مخاطبان کمپین، یک لینک اختصاصی می‌سازد. وقتی مشتری این لینک را در واتس‌اپ یا تلگرام برای دوستانش می‌فرستد، علاوه بر معرفی برند شما، خودش نیز پاداش می‌گیرد. حتماً این جای خالی را در پایان پیام‌های خود قرار دهید.
                </p>
            </div>

            <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:20px;border-right:4px solid #10b981;">
                <h4 style="margin:0 0 8px;color:#10b981;font-size:1.1rem;">۲. ارائه پیشنهادهای جذاب بر اساس رفتار خرید مشتری</h4>
                <p class="muted" style="margin:0;font-size:.9rem;line-height:1.7;">
                    اگر گیرندگان را روی گروه <b style="color:#ef4444;">«در آستانه ریزش»</b> تنظیم می‌کنید، به آن‌ها یادآوری کنید که چقدر اعتبار در کیف پولشان دارند <code>{کیف_پول}</code> تا برای استفاده از آن ترغیب شوند. اگر گیرندگان <b style="color:#f59e0b;">«قهرمانان و مشتریان وفادار»</b> هستند، به آن‌ها حس ویژه بدهید و به چرخش گردونهٔ شانس دعوتشان کنید.
                </p>
            </div>

            <div style="background:var(--panel2);border:1px solid var(--line);border-radius:16px;padding:20px;border-right:4px solid #f59e0b;">
                <h4 style="margin:0 0 8px;color:#f59e0b;font-size:1.1rem;">۳. سیستم محافظت از پاداش‌ها و جلوگیری از تقلب</h4>
                <p class="muted" style="margin:0;font-size:.9rem;line-height:1.7;">
                    پلتفرم شما دارای محافظت هوشمند ضدتقلب است. اگر کاربری با لینک دعوت ثبت‌نام کند تا معرف پاداش بگیرد، ولی بلافاصله حسابش را پاک کند یا خریدش را لغو نماید، سیستم با شناسایی این موضوع، امتیاز معرف را به‌صورت خودکار مسدود می‌کند تا هیج‌گونه سوءاستفاده‌ای رخ ندهد.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
.tab-btn{background:transparent;border:none;color:var(--mut);font-size:.95rem;font-weight:700;padding:12px 20px;border-radius:14px;cursor:pointer;transition:all .2s;}
.tab-btn:hover:not(.active){color:var(--txt);background:var(--panel2);}
.tab-btn.active{color:var(--acc)!important;background:var(--panel2)!important;border:2px solid var(--acc)!important;box-shadow:0 0 15px rgba(56,189,248,.15);}
.placeholder-tag{cursor:pointer;transition:transform .15s;}
.placeholder-tag:hover{transform:scale(1.05);}
</style>

<script>
function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    document.getElementById(tabId).style.display = 'block';
    document.getElementById('btn-' + tabId).classList.add('active');
}

function insertTag(tag) {
    const txt = document.getElementById('campaignMessageInput');
    const start = txt.selectionStart;
    const end = txt.selectionEnd;
    txt.value = txt.value.substring(0, start) + tag + txt.value.substring(end);
    txt.selectionStart = txt.selectionEnd = start + tag.length;
    txt.focus();
}
function toggleCampaignSegmentBox(){
    var seg=document.getElementById('campaignSegmentSelect');
    var box=document.getElementById('campaignSegmentBox');
    if(!seg || !box) return;
    box.style.display = seg.value === 'custom_segs' ? 'block' : 'none';
}
toggleCampaignSegmentBox();
</script>
@endsection

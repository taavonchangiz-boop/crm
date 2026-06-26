<?php
/** قالب‌های نمایشی نصاب (RTL، برند مشتری‌یار). */

function layout(string $title, string $body, int $stepNum = 0): string
{
    $steps = ['خوش‌آمد', 'پیش‌نیازها', 'دیتابیس', 'مدیر', 'نصب', 'پایان'];
    $nav = '';
    foreach ($steps as $i => $s) {
        $n = $i + 1;
        $cls = $n < $stepNum ? 'done' : ($n === $stepNum ? 'active' : '');
        $nav .= "<div class='st {$cls}'><span>{$n}</span>{$s}</div>";
    }
    $logo = '../img/moshtariyar-logo.svg';
    return <<<HTML
<!DOCTYPE html>
<html lang="fa" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>نصب مشتری‌یار — {$title}</title>
<link rel="stylesheet" href="../css/fonts.css">
<style>
:root{--bg:#0f172a;--panel:#1e293b;--line:#334155;--txt:#e2e8f0;--mut:#aeb9c9;--acc:#38bdf8;--acc2:#0ea5e9;--ok:#10b981;--bad:#ef4444}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;background:radial-gradient(1000px 500px at 50% -10%,rgba(56,189,248,.1),transparent),var(--bg);
     color:var(--txt);font-family:var(--font-fa,Tahoma,sans-serif);display:flex;align-items:flex-start;justify-content:center;padding:30px 16px}
.wrap{width:100%;max-width:680px}
.head{text-align:center;margin-bottom:18px}
.head img{width:64px;height:64px;border-radius:16px}
.head h1{font-size:1.3rem;margin:10px 0 2px}.head p{color:var(--mut);margin:0;font-size:.9rem}
.steps{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;margin:18px 0}
.st{display:flex;align-items:center;gap:6px;color:var(--mut);font-size:.78rem;padding:6px 10px;border:1px solid var(--line);border-radius:999px}
.st span{display:inline-flex;width:20px;height:20px;align-items:center;justify-content:center;border-radius:50%;background:#172033;font-size:.72rem}
.st.active{color:var(--acc);border-color:var(--acc)}.st.active span{background:var(--acc);color:#001018}
.st.done{color:var(--ok);border-color:rgba(16,185,129,.4)}.st.done span{background:var(--ok);color:#001018}
.card{background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:24px}
h2{margin:0 0 14px;font-size:1.1rem}
label{display:block;color:var(--mut);margin:14px 0 6px;font-size:.85rem}
input{background:#172033;border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:11px 12px;width:100%;font-family:inherit;font-size:14px}
.btn{background:var(--acc2);color:#001018;border:none;border-radius:10px;padding:12px 22px;cursor:pointer;font-family:inherit;font-weight:700;font-size:14px;text-decoration:none;display:inline-block}
.btn:hover{background:var(--acc)}
.btn-row{margin-top:22px;display:flex;justify-content:space-between;gap:10px}
.req{display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--line);font-size:.9rem}
.ok{color:var(--ok)}.bad{color:var(--bad)}
.err{background:rgba(239,68,68,.12);border:1px solid var(--bad);color:#fca5a5;border-radius:10px;padding:10px 12px;font-size:.85rem;margin-bottom:14px}
.note{background:rgba(56,189,248,.1);border:1px solid var(--acc2);border-radius:10px;padding:10px 12px;font-size:.85rem;margin-bottom:14px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}
.foot{text-align:center;color:var(--mut);font-size:.75rem;margin-top:16px}
.ltr{direction:ltr}
@media(max-width:520px){.grid{grid-template-columns:1fr}}
</style></head><body><div class="wrap">
<div class="head"><img src="{$logo}" alt="مشتری‌یار"><h1>نصب مشتری‌یار</h1><p>مدیریت هوشمند مشتریان، فروش و وفاداری — محصولی از هومن‌وب</p></div>
<div class="steps">{$nav}</div>
<div class="card">{$body}</div>
<div class="foot">© مشتری‌یار · hoomanweb.ir</div>
</div></body></html>
HTML;
}

function render(string $step, ?string $error, bool $hasVendor): string
{
    $err = $error ? "<div class='err'>{$error}</div>" : '';

    return match ($step) {
        'requirements' => view_requirements($err),
        'database'     => layout('دیتابیس', $err . view_database(), 3),
        'admin'        => layout('حساب مدیر', $err . view_admin(), 4),
        'install'      => layout('نصب', $err . view_install(!!$error), 5),
        'finish'       => layout('پایان', view_finish(), 6),
        default        => layout('خوش‌آمد', view_welcome($hasVendor), 1),
    };
}

function view_welcome(bool $hasVendor): string
{
    $vendorWarn = $hasVendor ? '' :
        "<div class='err'>پوشهٔ <b>vendor</b> یافت نشد. لطفاً نسخهٔ «آمادهٔ نصب» (همراه vendor) را آپلود کنید یا روی سیستم خود <code>composer install</code> را اجرا و سپس آپلود کنید.</div>";
    return layout('خوش‌آمد', "
        <h2>به نصاب مشتری‌یار خوش آمدید</h2>
        {$vendorWarn}
        <p style='color:var(--mut);line-height:2'>این نصاب همه‌چیز را از طریق مرورگر انجام می‌دهد؛ نیازی به ترمینال یا SSH نیست:
        بررسی پیش‌نیازها، ساخت فایل تنظیمات و کلید امنیتی، اتصال دیتابیس، ساخت جداول و حساب مدیر.</p>
        <div class='note'>پیش از شروع، یک «دیتابیس MySQL» و کاربر آن را در بخش MySQL Databases سی‌پنل بسازید و دسترسی کامل بدهید.</div>
        <div class='btn-row'><span></span><a class='btn' href='index.php?step=requirements'>شروع نصب ←</a></div>
    ", 1);
}

function view_requirements(string $err): string
{
    $reqs = requirements();
    $rows = '';
    foreach ($reqs as [$label, $ok, $extra]) {
        $icon = $ok ? "<span class='ok'>✓ " . ($extra ?: 'موجود') . "</span>" : "<span class='bad'>✗ ناموجود</span>";
        $rows .= "<div class='req'><span>{$label}</span>{$icon}</div>";
    }
    $allOk = requirements_ok($reqs);
    $next = $allOk
        ? "<a class='btn' href='index.php?step=database'>مرحلهٔ بعد ←</a>"
        : "<a class='btn' href='index.php?step=requirements' style='opacity:.5'>دوباره بررسی کن</a>";
    return layout('پیش‌نیازها', $err . "
        <h2>بررسی پیش‌نیازها</h2>
        {$rows}
        <div class='btn-row'><a class='btn' style='background:transparent;border:1px solid var(--line);color:var(--txt)' href='index.php'>→ بازگشت</a>{$next}</div>
    ", 2);
}

function view_database(): string
{
    return "
        <h2>اتصال به دیتابیس</h2>
        <form method='post' action='index.php?step=database'>
            <div class='grid'>
                <div><label>هاست</label><input class='ltr' name='db_host' value='127.0.0.1'></div>
                <div><label>پورت</label><input class='ltr' name='db_port' value='3306'></div>
            </div>
            <label>نام دیتابیس</label><input class='ltr' name='db_database' placeholder='cpaneluser_moshtariyar' required>
            <label>نام کاربری دیتابیس</label><input class='ltr' name='db_username' placeholder='cpaneluser_moshtariyar' required>
            <label>رمز دیتابیس</label><input class='ltr' type='password' name='db_password'>
            <div class='btn-row'><a class='btn' style='background:transparent;border:1px solid var(--line);color:var(--txt)' href='index.php?step=requirements'>→ بازگشت</a><button class='btn'>تست و ادامه ←</button></div>
        </form>
    ";
}

function view_admin(): string
{
    $url = base_url();
    return "
        <h2>حساب مدیر و برند</h2>
        <label>نام برند (نمایش در برنامه)</label><input name='brand_name' value='مشتری‌یار'>
        <form method='post' action='index.php?step=admin'>
            <input type='hidden' name='brand_name' value='مشتری‌یار'>
            <label>آدرس برنامه (URL)</label><input class='ltr' name='app_url' value='{$url}'>
            <label>نام مدیر</label><input name='admin_name' placeholder='مدیر سیستم' required>
            <label>ایمیل مدیر</label><input class='ltr' type='email' name='admin_email' required>
            <label>رمز عبور مدیر (حداقل ۶ کاراکتر)</label><input type='password' name='admin_password' required>
            <div class='btn-row'><a class='btn' style='background:transparent;border:1px solid var(--line);color:var(--txt)' href='index.php?step=database'>→ بازگشت</a><button class='btn'>ادامه ←</button></div>
        </form>
    ";
}

function view_install(bool $failed): string
{
    return "
        <h2>آمادهٔ نصب</h2>
        <p style='color:var(--mut);line-height:2'>با کلیک روی دکمهٔ زیر، فایل تنظیمات ساخته می‌شود، جداول دیتابیس ایجاد و حساب مدیر ثبت می‌گردد. این کار ممکن است چند ثانیه طول بکشد.</p>
        <form method='post' action='index.php?step=install'>
            <div class='btn-row'><span></span><button class='btn'>🚀 شروع نصب</button></div>
        </form>
    ";
}

function view_finish(): string
{
    $url = base_url();
    $root = PROJECT_ROOT;
    return "
        <h2 class='ok'>✓ نصب با موفقیت انجام شد</h2>
        <p style='line-height:2'>مشتری‌یار آمادهٔ استفاده است. برای امنیت، <b>پوشهٔ install را حذف کنید</b>.</p>
        <div class='note'>یادآوری: در بخش Cron Jobs سی‌پنل این دو خط را اضافه کنید تا صف و زمان‌بند کار کنند:<br>
        <code class='ltr' style='display:block;margin-top:6px'>* * * * * php {$root}/artisan queue:work --stop-when-empty --max-time=55</code>
        <code class='ltr' style='display:block'>* * * * * php {$root}/artisan schedule:run</code></div>
        <div class='btn-row'><span></span><a class='btn' href='{$url}/login'>ورود به برنامه ←</a></div>
    ";
}

function render_locked(): string
{
    return layout('قفل‌شده', "
        <h2>برنامه قبلاً نصب شده است</h2>
        <p style='color:var(--mut)'>برای امنیت، نصاب غیرفعال است. اگر می‌خواهید دوباره نصب کنید، فایل <code>storage/installed.lock</code> را حذف کنید.</p>
        <div class='btn-row'><span></span><a class='btn' href='" . base_url() . "/login'>ورود به برنامه</a></div>
    ", 6);
}

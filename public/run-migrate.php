<?php
$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';
$app = require_once $projectRoot . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
header('Content-Type: text/html; charset=UTF-8');
echo '<html dir="rtl"><head><meta charset="utf-8"><title>اجرای Migration</title><style>body{font-family:Tahoma;background:#0f172a;color:#e2e8f0;padding:30px;line-height:2}.ok{color:#10b981}.err{color:#ef4444}.card{background:#1e293b;border:1px solid #334155;border-radius:16px;padding:20px;margin-bottom:14px}</style></head><body>';
echo '<div class="card"><h2 style="color:#38bdf8">🚀 اجرای Migration — سفر مشتری</h2></div>';
try { DB::connection()->getPdo(); echo '<div class="card"><span class="ok">✅ اتصال به دیتابیس برقرار است</span></div>'; } catch(\Exception $e) { echo '<div class="card"><span class="err">❌ خطا: '.$e->getMessage().'</span></div>'; die; }
try { Artisan::call('migrate', ['--force'=>true]); echo '<div class="card"><pre style="color:#aeb9c9;background:#0b1220;padding:14px;border-radius:10px;overflow:auto;">'.htmlspecialchars(Artisan::output()).'</pre><span class="ok">✅ Migration با موفقیت اجرا شد.</span></div>'; } catch(\Exception $e) { echo '<div class="card"><span class="err">❌ خطا: '.$e->getMessage().'</span></div>'; }
echo '<div class="card"><span class="err">⚠️ بعد از اتمام، این فایل را حذف کنید.</span></div></body></html>';

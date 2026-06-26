<?php

use Illuminate\Support\Facades\Schedule;

/*
| زمان‌بند مرکزی. روی cPanel با یک Cron زیر هر دقیقه اجرا می‌شود:
|   * * * * * cd /home/USER/crm && php artisan schedule:run >> /dev/null 2>&1
*/

// ری‌تری رکوردهای ناموفق همگام‌سازی
Schedule::command('woobridge:retry-failed')->everyTenMinutes()->withoutOverlapping();

// پیگیری سبدهای رهاشده
Schedule::command('woobridge:recover-carts')->everyFiveMinutes()->withoutOverlapping();

// محاسبهٔ مجدد ارزش طول عمر مشتری (CLV)
Schedule::command('crm:recalc-clv')->hourly()->withoutOverlapping();

// استعلام وضعیت فاکتورهای رسمی از سامانه مودیان
Schedule::command('moadian:inquire')->everyFifteenMinutes()->withoutOverlapping();

// اجرای خودکار سفرهای زمانی (عدم خرید، تولد، سبد رها شده)
Schedule::command('crm:run-time-journeys')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('crm:run-time-journeys')->dailyAt('20:00')->withoutOverlapping();

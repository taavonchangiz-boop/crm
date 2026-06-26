<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Modules\Core\Http\Controllers\DashboardController;
use Modules\Core\Http\Controllers\SettingsController;
use Modules\Core\Http\Controllers\ExportController;
use Modules\Core\Http\Controllers\TicketController;
use Modules\Core\Http\Controllers\SearchController;
use Modules\Core\Http\Controllers\BackupController;
use Modules\Core\Http\Controllers\KnowledgeBaseController;
use Modules\Core\Http\Controllers\RfmController;
use Modules\Core\Http\Controllers\SegmentController;
use Modules\Core\Http\Controllers\JourneyController;

// صفحهٔ خوش‌آمد عمومی
Route::get('/', fn () => view('welcome'));
Route::get('/widget/assistant.js', [\Modules\Core\Http\Controllers\KbChatbotController::class, 'widgetScript']);

// احراز هویت (عمومی)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/forgot-password', [AuthController::class, 'forgotForm']);
Route::post('/forgot-password', [AuthController::class, 'sendResetCode']);
Route::get('/reset-password', [AuthController::class, 'resetForm']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
| رابط کاربری CRM — همه پشت احراز هویت، و هر بخش با مجوز نقش‌محور (RBAC).
*/
Route::middleware('auth')->prefix('app')->group(function () {

    Route::get('/', [DashboardController::class, 'dashboard'])->middleware('can.do:dashboard.view');
    Route::get('/search', [SearchController::class, 'index'])->middleware('can.do:dashboard.view');
    Route::get('/search/advanced', [SearchController::class, 'advanced'])->middleware('can.do:dashboard.view');
    Route::get('/assistant', [\Modules\Core\Http\Controllers\KbChatbotController::class, 'adminPage'])->middleware('can.do:dashboard.view');
    Route::post('/assistant/ask', [\Modules\Core\Http\Controllers\KbChatbotController::class, 'adminAsk'])->middleware('can.do:dashboard.view');
    Route::middleware('can.do:tickets.view')->group(function () {
        Route::get('/kb', [KnowledgeBaseController::class, 'index']);
        Route::get('/kb/create', [KnowledgeBaseController::class, 'create']);
        Route::post('/kb', [KnowledgeBaseController::class, 'store']);
        Route::get('/kb/chat-logs', [\Modules\Core\Http\Controllers\KbChatbotController::class, 'logs']);
        Route::get('/kb/chat-logs/{session}', [\Modules\Core\Http\Controllers\KbChatbotController::class, 'showLog']);
        Route::get('/kb/categories', [KnowledgeBaseController::class, 'categories']);
        Route::post('/kb/categories', [KnowledgeBaseController::class, 'storeCategory']);
        Route::post('/kb/categories/{category}/toggle', [KnowledgeBaseController::class, 'toggleCategory']);
        Route::get('/kb/{article}/edit', [KnowledgeBaseController::class, 'edit']);
        Route::put('/kb/{article}', [KnowledgeBaseController::class, 'update']);
        Route::delete('/kb/{article}', [KnowledgeBaseController::class, 'destroy']);
    });

    // مشتریان
    Route::middleware('can.do:customers.view')->group(function () {
        Route::get('/customers', [DashboardController::class, 'customers']);
        Route::get('/customers/{customer}', [DashboardController::class, 'customer360']);
    });
    Route::get('/customers/export', [ExportController::class, 'customers'])->middleware('can.do:customers.export');

    // سفارش‌ها
    Route::get('/orders', [DashboardController::class, 'orders'])->middleware('can.do:orders.view');
    Route::get('/orders/export', [ExportController::class, 'orders'])->middleware('can.do:orders.view');
    Route::get('/orders/{order}', [DashboardController::class, 'showOrder'])->middleware('can.do:orders.view');
    Route::get('/orders/{order}/invoice', [DashboardController::class, 'showInvoice'])->middleware('can.do:orders.view');
    Route::middleware('can.do:orders.manage')->group(function () {
        Route::post('/orders/{order}/status', [DashboardController::class, 'updateOrderStatus']);
    });
    Route::post('/orders/{order}/tax-invoice', [DashboardController::class, 'issueTaxInvoice'])->middleware('can.do:orders.invoice');

    // قیف فروش و سرنخ‌ها
    Route::middleware('can.do:leads.view')->group(function () {
        Route::get('/pipeline', [\Modules\Core\Http\Controllers\LeadPipelineController::class, 'board']);
        Route::get('/pipeline/{lead}', [\Modules\Core\Http\Controllers\LeadPipelineController::class, 'show']);
    });
    Route::middleware('can.do:leads.manage')->group(function () {
        Route::post('/pipeline', [\Modules\Core\Http\Controllers\LeadPipelineController::class, 'store']);
        Route::post('/pipeline/{lead}/move', [\Modules\Core\Http\Controllers\LeadPipelineController::class, 'move']);
        Route::post('/pipeline/{lead}/convert', [\Modules\Core\Http\Controllers\LeadPipelineController::class, 'convert']);
    });

    // فعالیت‌ها و یادآوری‌ها
    Route::middleware('can.do:customers.view')->group(function () {
        Route::post('/activities', [\Modules\Core\Http\Controllers\ActivityController::class, 'store']);
        Route::post('/activities/{activity}/toggle', [\Modules\Core\Http\Controllers\ActivityController::class, 'toggle']);
        Route::get('/reminders', [\Modules\Core\Http\Controllers\ActivityController::class, 'reminders']);
    });

    // محصولات و انبار
    Route::middleware('can.do:customers.view')->group(function () {
        Route::get('/products', [\Modules\Core\Http\Controllers\ProductController::class, 'index']);
        Route::get('/products/{product}', [\Modules\Core\Http\Controllers\ProductController::class, 'show']);
        Route::post('/products/{product}/calculate', [\Modules\Core\Http\Controllers\ProductController::class, 'calculateAjax']);
    });
    Route::middleware('can.do:orders.manage')->group(function () {
        Route::post('/products', [\Modules\Core\Http\Controllers\ProductController::class, 'store']);
        Route::post('/products/{product}/move', [\Modules\Core\Http\Controllers\ProductController::class, 'move']);
        Route::post('/products/{product}/sell', [\Modules\Core\Http\Controllers\ProductController::class, 'createQuickOrder']);
    });

    // گزارش‌ساز
    Route::get('/reports', [\Modules\Core\Http\Controllers\ReportController::class, 'index'])->middleware('can.do:dashboard.view');
    Route::get('/reports/export', [\Modules\Core\Http\Controllers\ReportController::class, 'export'])->middleware('can.do:dashboard.view');
    Route::get('/reports/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');
    Route::get('/reports/rfm/export', [RfmController::class, 'export'])->middleware('can.do:dashboard.view');

    // مسیر مستقیم RFM (لژیون + راحتی کاربر)
    Route::get('/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');
    Route::get('/app/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');

    // مستقیم برای /app/rfm (لژیون و راحتی کاربر)
    Route::get('/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');
    Route::get('/app/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');

    // هوش مصنوعی / تحلیل هوشمند
    Route::get('/insights', [\Modules\Core\Http\Controllers\InsightsController::class, 'index'])->middleware('can.do:dashboard.view');

    // بخش‌بندی مشتریان
    Route::middleware('can.do:dashboard.view')->group(function () {
        Route::get('/segments', [SegmentController::class, 'index']);
        Route::get('/segments/create', [SegmentController::class, 'create']);
        Route::post('/segments', [SegmentController::class, 'store']);
        Route::get('/segments/evaluate-all', [SegmentController::class, 'evaluateAll']);
        Route::get('/segments/{segment}', [SegmentController::class, 'show']);
        Route::get('/segments/{segment}/edit', [SegmentController::class, 'edit']);
        Route::put('/segments/{segment}', [SegmentController::class, 'update']);
        Route::delete('/segments/{segment}', [SegmentController::class, 'destroy']);
        Route::get('/segments/{segment}/evaluate', [SegmentController::class, 'evaluate']);
    });

    // سفر مشتری
    Route::middleware('can.do:dashboard.view')->group(function () {
        Route::get('/journeys', [JourneyController::class, 'index']);
        Route::get('/journeys/create', [JourneyController::class, 'create']);
        Route::post('/journeys', [JourneyController::class, 'store']);
        Route::get('/journeys/{workflow}', [JourneyController::class, 'show']);
        Route::get('/journeys/{workflow}/edit', [JourneyController::class, 'edit']);
        Route::put('/journeys/{workflow}', [JourneyController::class, 'update']);
        Route::delete('/journeys/{workflow}', [JourneyController::class, 'destroy']);
        Route::get('/journeys/{workflow}/toggle', [JourneyController::class, 'toggle']);
    });

    // فاکتورهای رسمی
    Route::get('/tax-invoices', [DashboardController::class, 'taxInvoices'])->middleware('can.do:tax.view');

    // ووکامرس
    Route::get('/woocommerce', [DashboardController::class, 'woocommerce'])->middleware('can.do:woocommerce.view');
    Route::middleware('can.do:woocommerce.manage')->group(function () {
        Route::post('/woocommerce', [DashboardController::class, 'storeConnection']);
        Route::put('/woocommerce/{connection}', [DashboardController::class, 'updateConnection']);
        Route::delete('/woocommerce/{connection}', [DashboardController::class, 'destroyConnection']);
        Route::post('/woocommerce/bulk-delete', [DashboardController::class, 'bulkDestroyConnections']);
        Route::post('/woocommerce/{connection}/import', [DashboardController::class, 'importConnection']);
        Route::post('/woocommerce/{connection}/pull-test', [DashboardController::class, 'testWooPull']);
        Route::post('/woocommerce/{connection}/pull-now', [DashboardController::class, 'pullImportNow']);
        Route::post('/woocommerce/{connection}/pull-customers-now', [DashboardController::class, 'pullCustomersNow']);
        Route::post('/woocommerce/{connection}/pull-products-now', [DashboardController::class, 'pullProductsNow']);
        Route::post('/woocommerce/{connection}/pull-all-now', [DashboardController::class, 'pullAllNow']);
        Route::post('/woocommerce/{connection}/import-file', [DashboardController::class, 'importWooFile']);
    });

    // لاگ همگام‌سازی (فقط مدیر)
    Route::middleware('can.do:woocommerce.view')->group(function () {
        Route::get('/sync-logs', [DashboardController::class, 'syncLogs']);
        Route::get('/sync-logs/export', [ExportController::class, 'syncLogs']);
        Route::get('/sync-logs/{log}', [DashboardController::class, 'showSyncLog']);
        Route::post('/sync-logs/{log}/resend', [DashboardController::class, 'resendLog']);
    });

    // تیکت‌ها
    Route::middleware('can.do:tickets.view')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::get('/tickets/create', [TicketController::class, 'create']);
        Route::get('/tickets/responses', [TicketController::class, 'responses']);
        Route::get('/tickets/sla', [TicketController::class, 'slaReport']);
        Route::get('/tickets/replies/{reply}/attachment', [TicketController::class, 'downloadAttachment']);
        Route::get('/tickets/{ticket}/modal', [TicketController::class, 'showModal']);
        Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    });
    Route::middleware('can.do:tickets.manage')->group(function () {
        Route::post('/tickets', [TicketController::class, 'store']);
        Route::post('/tickets/responses', [TicketController::class, 'storeResponse']);
        Route::post('/tickets/responses/{response}/toggle', [TicketController::class, 'toggleResponse']);
        Route::delete('/tickets/responses/{response}', [TicketController::class, 'deleteResponse']);
        Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply']);
        Route::post('/tickets/{ticket}/status', [TicketController::class, 'updateStatus']);
        Route::post('/tickets/replies/{reply}/attachment/delete', [TicketController::class, 'deleteAttachment']);
    });

    // تنظیمات سیستم
    Route::middleware('can.do:settings.manage')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index']);
        Route::post('/settings', [SettingsController::class, 'save']);
        Route::get('/settings/export', [SettingsController::class, 'export']);
        Route::get('/backups', [BackupController::class, 'index']);
        Route::get('/backups/database', [BackupController::class, 'database']);
        Route::get('/backups/settings', [BackupController::class, 'settings']);
    });

    // کاربران و نقش‌های سفارشی
    Route::middleware('can.do:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::post('/roles', [UserController::class, 'storeRole']);
        Route::put('/roles/{role}', [UserController::class, 'updateRole']);
        Route::delete('/roles/{role}', [UserController::class, 'destroyRole']);
    });

    // پشتیبانی (همهٔ کاربران واردشده)
    Route::view('/support', 'app.support');
    Route::post('/support', [TicketController::class, 'store']);
});

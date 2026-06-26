<?php

namespace App\Support;

use App\Models\CrmRole;
use Illuminate\Support\Facades\Schema;

/**
 * RBAC مشتری‌یار: نقش‌های سیستمی + نقش‌های سفارشی قابل مدیریت از پنل.
 */
class Roles
{
    public const ADMIN   = 'admin';
    public const SALES   = 'sales';
    public const SUPPORT = 'support';

    public static function catalog(): array
    {
        return [
            'عمومی' => [
                'dashboard.view' => 'مشاهده داشبورد',
                'settings.manage' => 'مدیریت تنظیمات',
                'users.manage' => 'مدیریت کاربران و نقش‌ها',
            ],
            'مشتریان و فروش' => [
                'customers.view' => 'مشاهده مشتریان',
                'customers.export' => 'خروجی مشتریان',
                'leads.view' => 'مشاهده مخاطبان بالقوه',
                'leads.manage' => 'مدیریت مخاطبان بالقوه',
                'orders.view' => 'مشاهده سفارش‌ها',
                'orders.manage' => 'مدیریت سفارش‌ها',
                'orders.invoice' => 'صدور فاکتور سفارش',
            ],
            'باشگاه مشتریان' => [
                'loyalty.view' => 'مشاهده باشگاه مشتریان',
                'loyalty.manage' => 'مدیریت باشگاه، کمپین و پاداش‌ها',
            ],
            'پشتیبانی و دانش' => [
                'tickets.view' => 'مشاهده تیکت‌ها',
                'tickets.manage' => 'مدیریت و پاسخ تیکت‌ها',
                'kb.view' => 'مشاهده پایگاه دانش',
                'kb.manage' => 'مدیریت پایگاه دانش',
            ],
            'فروشگاه و مالی' => [
                'woocommerce.view' => 'مشاهده اتصال ووکامرس',
                'woocommerce.manage' => 'مدیریت اتصال ووکامرس',
                'payments.view' => 'مشاهده پرداخت‌ها',
                'tax.view' => 'مشاهده فاکتورهای رسمی',
                'tax.manage' => 'مدیریت فاکتورهای رسمی',
            ],
            'اتوماسیون' => [
                'automation.view' => 'مشاهده اتوماسیون',
                'automation.manage' => 'مدیریت اتوماسیون و کمپین‌ها',
            ],
        ];
    }

    public static function flatCatalog(): array
    {
        return collect(self::catalog())->flatMap(fn($items) => $items)->all();
    }

    public static function labels(): array
    {
        if (self::dbReady()) {
            return CrmRole::where('is_active', true)->orderBy('id')->pluck('label', 'key')->all();
        }
        return [self::ADMIN=>'مدیر کل', self::SALES=>'کارشناس فروش', self::SUPPORT=>'کارشناس پشتیبانی'];
    }

    public static function permissions(): array
    {
        if (self::dbReady()) {
            $out = [];
            $roles = CrmRole::with('permissions')->where('is_active', true)->get();
            foreach ($roles as $role) $out[$role->key] = $role->permissions->pluck('permission')->all();
            return $out;
        }
        return [
            self::ADMIN => ['*'],
            self::SALES => ['dashboard.view','customers.view','customers.export','orders.view','orders.manage','orders.invoice','leads.view','leads.manage','woocommerce.view','tax.view'],
            self::SUPPORT => ['dashboard.view','customers.view','orders.view','tickets.view','tickets.manage'],
        ];
    }

    public static function can(string $role, string $permission): bool
    {
        $perms = static::permissions()[$role] ?? [];
        if (in_array('*', $perms, true)) return true;
        if (in_array($permission, $perms, true)) return true;

        // نگاشت سازگاری: مجوزهای جدید مدیریتی با مجوزهای قدیمی
        $aliases = [
            'settings.manage' => ['users.manage','loyalty.manage','kb.manage','woocommerce.manage','automation.manage'],
            'customers.view' => ['loyalty.view'],
            'tickets.view' => ['kb.view'],
            'tickets.manage' => ['kb.manage'],
            'woocommerce.view' => ['payments.view'],
            'orders.invoice' => ['tax.manage'],
            'dashboard.view' => ['automation.view'],
        ];
        foreach ($aliases as $base => $also) {
            if (in_array($base, $perms, true) && in_array($permission, $also, true)) return true;
        }
        return false;
    }

    public static function all(): array
    {
        return array_keys(static::labels());
    }

    private static function dbReady(): bool
    {
        try { return Schema::hasTable('crm_roles') && Schema::hasTable('crm_role_permissions'); }
        catch (\Throwable $e) { return false; }
    }
}

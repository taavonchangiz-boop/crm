<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * تا زمانی که برنامه نصب نشده، همهٔ درخواست‌های وب را به نصاب هدایت می‌کند.
 * نصاب خودش (/install) و فایل‌های استاتیک مستثنا هستند.
 */
class RedirectIfNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $installed = file_exists(storage_path('installed.lock'));

        if (! $installed && ! $request->is('install', 'install/*')) {
            return redirect('/install/index.php');
        }

        // اگر نصب شده ولی کسی به نصاب رفت، به برنامه برگردد
        if ($installed && $request->is('install', 'install/*')) {
            return redirect('/login');
        }

        return $next($request);
    }
}

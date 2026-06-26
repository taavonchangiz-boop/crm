<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Entities\Setting;

class SettingsController extends Controller
{
    public static function fields(): array
    {
        return [
            'brand_name' => ['brand', false],
            'brand_tagline' => ['brand', false],
            'brand_owner' => ['brand', false],
            'brand_url' => ['brand', false],
            'brand_support_email' => ['brand', false],
            'support_phone' => ['brand', false],

            'currency_unit' => ['currency', false],
            'currency_divisor' => ['currency', false],

            'product_formula_fields' => ['pricing', false],
            'gold_default_profit' => ['pricing', false],
            'gold_default_tax' => ['pricing', false],
            'silver_default_profit' => ['pricing', false],
            'silver_default_tax' => ['pricing', false],
            'metal_price_source_mode' => ['pricing', false],
            'metal_price_json_url' => ['pricing', false],
            'metal_price_json_gold_path' => ['pricing', false],
            'metal_price_json_silver_path' => ['pricing', false],
            'metal_price_json_unit' => ['pricing', false],
            'fintech_live_gold_fallback_price' => ['pricing', false],
            'fintech_live_silver_fallback_price' => ['pricing', false],

            'invoice_store_name' => ['invoice', false],
            'invoice_address' => ['invoice', false],
            'invoice_phone' => ['invoice', false],
            'invoice_footer' => ['invoice', false],
            'invoice_note' => ['invoice', false],
            'invoice_paper_size' => ['invoice', false],
            'invoice_primary_color' => ['invoice', false],
            'invoice_logo' => ['invoice', false],
            'invoice_logo_enabled' => ['invoice', false],
            'invoice_seller_info_enabled' => ['invoice', false],
            'invoice_customer_phone_enabled' => ['invoice', false],
            'invoice_tax_details_enabled' => ['invoice', false],

            'payment_default' => ['payment', false],
            'zarinpal_merchant_id' => ['payment', true],
            'zibal_merchant' => ['payment', true],
            'idpay_api_key' => ['payment', true],
            'nextpay_api_key' => ['payment', true],
            'payping_token' => ['payment', true],
            'sadad_terminal' => ['payment', false],
            'sadad_key' => ['payment', true],
            'mellat_terminal' => ['payment', false],
            'mellat_key' => ['payment', true],
            'saman_terminal' => ['payment', false],
            'saman_key' => ['payment', true],
            'parsian_terminal' => ['payment', false],
            'parsian_key' => ['payment', true],

            'sms_default' => ['sms', false],
            'smsir_api_key' => ['sms', true],
            'smsir_line_number' => ['sms', false],
            'melipayamak_username' => ['sms', false],
            'melipayamak_password' => ['sms', true],
            'melipayamak_from' => ['sms', false],
            'kavenegar_api_key' => ['sms', true],
            'kavenegar_sender' => ['sms', false],

            'vat_rate' => ['tax', false],
            'moadian_memory_id' => ['tax', true],
            'moadian_base_url' => ['tax', false],

            'portal_enabled' => ['portal', false],
            'portal_referral_enabled' => ['portal', false],
            'portal_otp_channel' => ['portal', false],
            'portal_otp_ttl_minutes' => ['portal', false],
            'portal_otp_resend_seconds' => ['portal', false],
            'portal_otp_max_attempts' => ['portal', false],
            'portal_otp_message' => ['portal', false],
            'portal_referral_depth' => ['portal', false],
            'portal_coupon_days' => ['portal', false],

            'assistant_widget_title' => ['assistant', false],
            'assistant_widget_welcome' => ['assistant', false],
            'assistant_widget_color' => ['assistant', false],
            'assistant_widget_logo' => ['assistant', false],
            'assistant_widget_label' => ['assistant', false],
            'assistant_widget_label_enabled' => ['assistant', false],

            'channel_whatsapp_enabled' => ['channels', false],
            'channel_whatsapp_token' => ['channels', true],
            'channel_whatsapp_endpoint' => ['channels', false],
            'channel_whatsapp_to' => ['channels', false],
            'channel_telegram_enabled' => ['channels', false],
            'channel_telegram_token' => ['channels', true],
            'channel_telegram_chatid' => ['channels', false],
            'channel_bale_enabled' => ['channels', false],
            'channel_bale_token' => ['channels', true],
            'channel_bale_chatid' => ['channels', false],
            'channel_rubika_enabled' => ['channels', false],
            'channel_rubika_token' => ['channels', true],
            'channel_rubika_endpoint' => ['channels', false],
            'channel_rubika_chatid' => ['channels', false],
            'channel_eitaa_enabled' => ['channels', false],
            'channel_eitaa_token' => ['channels', true],
            'channel_eitaa_chatid' => ['channels', false],
        ];
    }

    public function index()
    {
        $values = [];
        foreach (self::fields() as $key => [$group, $secret]) {
            $values[$key] = $secret ? '' : Setting::get($key, env(strtoupper($key)));
        }

        return view('app.settings', compact('values'));
    }

    public function save(Request $request)
    {
        if ($request->hasFile('assistant_widget_logo_file')) {
            $request->validate(['assistant_widget_logo_file' => 'image|max:1024']);
            $dir = base_path('img/assistant');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $request->file('assistant_widget_logo_file');
            $name = 'assistant-logo-' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $name);
            Setting::put('assistant', 'assistant_widget_logo', 'img/assistant/' . $name, false);
        }

        if ($request->hasFile('invoice_logo_file')) {
            $request->validate(['invoice_logo_file' => 'image|max:1024']);
            $dir = base_path('img/invoice');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $request->file('invoice_logo_file');
            $name = 'invoice-logo-' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $name);
            Setting::put('invoice', 'invoice_logo', 'img/invoice/' . $name, false);
        }

        foreach (self::fields() as $key => [$group, $secret]) {
            if (str_ends_with($key, '_enabled')) {
                Setting::put($group, $key, $request->boolean($key) ? '1' : '0', false);
                continue;
            }

            if ($key === 'assistant_widget_logo' && $request->hasFile('assistant_widget_logo_file') && ! $request->filled($key)) {
                continue;
            }
            if ($key === 'invoice_logo' && $request->hasFile('invoice_logo_file') && ! $request->filled($key)) {
                continue;
            }

            $input = $request->input($key);
            if ($secret && ($input === null || $input === '')) {
                continue;
            }

            Setting::put($group, $key, $input, $secret);
        }

        Setting::flush();

        return back()->with('status', 'تنظیمات با موفقیت ذخیره شد.');
    }

    public function export()
    {
        $rows = Setting::where('is_secret', false)->get(['group', 'key', 'value']);

        return response()->json($rows, 200, [
            'Content-Disposition' => 'attachment; filename="settings-backup.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}

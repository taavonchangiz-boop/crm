<?php
/**
 * Plugin Name: MoshtariYar Connector (مشتری‌یار)
 * Description: اتصال ووکامرس به CRM مشتری‌یار + همگام‌سازی سفارش/سبد رهاشده + کیف پول باشگاه مشتریان در checkout.
 * Version: 0.4.0
 * Author: HoomanWeb (hoomanweb.ir)
 * Requires Plugins: woocommerce
 */

if (! defined('ABSPATH')) exit;

class Woo_CRM_Connector
{
    const VERSION = '0.4.0';
    const OPT_URL    = 'wcrm_webhook_url';
    const OPT_SECRET = 'wcrm_webhook_secret';
    const OPT_CLUB_URL = 'wcrm_club_url';
    const OPT_CRM_IP = 'wcrm_crm_ip';
    const SESSION_USE = 'wcrm_use_wallet';
    const SESSION_AMOUNT = 'wcrm_wallet_amount';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_post_wcrm_test_connection', [$this, 'test_connection_action']);
        add_action('admin_post_wcrm_export_orders', [$this, 'export_orders_action']);
        add_action('admin_post_wcrm_import_coupons', [$this, 'import_coupons_action']);
        add_action('woocommerce_order_status_changed', [$this, 'on_order_changed'], 10, 3);
        add_action('woocommerce_new_order', [$this, 'on_order_changed'], 10, 1);
        add_action('woocommerce_add_to_cart', [$this, 'on_cart_updated']);

        // کیف پول در checkout و حساب کاربری
        add_action('woocommerce_review_order_before_payment', [$this, 'wallet_checkout_box']);
        add_action('woocommerce_checkout_update_order_review', [$this, 'capture_wallet_choice']);
        add_action('woocommerce_cart_calculate_fees', [$this, 'apply_wallet_fee']);
        add_action('woocommerce_checkout_create_order', [$this, 'save_wallet_meta'], 20, 2);
        add_action('woocommerce_order_status_processing', [$this, 'debit_wallet_for_order']);
        add_action('woocommerce_order_status_completed', [$this, 'debit_wallet_for_order']);
        add_action('woocommerce_order_status_cancelled', [$this, 'refund_wallet_for_order']);
        add_action('woocommerce_order_status_refunded', [$this, 'refund_wallet_for_order']);
        add_action('woocommerce_order_status_failed', [$this, 'refund_wallet_for_order']);
        add_action('woocommerce_account_dashboard', [$this, 'my_account_wallet']);
        add_shortcode('moshtariyar_club_link', [$this, 'shortcode_club_link']);
        add_shortcode('hamdam_club_link', [$this, 'shortcode_club_link']); // سازگاری با نسخه‌های قبلی
    }

    public function admin_menu(){ add_options_page('مشتری‌یار Connector', 'مشتری‌یار', 'manage_options', 'woo-crm-connector', [$this, 'settings_page']); }
    public function register_settings(){ register_setting('wcrm_group', self::OPT_URL); register_setting('wcrm_group', self::OPT_SECRET); register_setting('wcrm_group', self::OPT_CLUB_URL); register_setting('wcrm_group', self::OPT_CRM_IP); }

    public function settings_page(){ ?>
        <div class="wrap"><h1>اتصال به سامانهٔ مشتری‌یار</h1><form method="post" action="options.php"><?php settings_fields('wcrm_group'); ?>
            <table class="form-table">
                <tr><th>آدرس Webhook در مشتری‌یار</th><td><input type="url" style="width:560px" name="<?php echo self::OPT_URL; ?>" value="<?php echo esc_attr($this->clean_url(get_option(self::OPT_URL))); ?>" placeholder="https://crm.example.ir/api/v1/woobridge/webhook/1"><p class="description">از همین آدرس، API کیف پول هم تشخیص داده می‌شود.</p></td></tr>
                <tr><th>کلید امن</th><td><input type="text" style="width:560px" name="<?php echo self::OPT_SECRET; ?>" value="<?php echo esc_attr(get_option(self::OPT_SECRET)); ?>"></td></tr>
                <tr><th>لینک باشگاه مشتریان</th><td><input type="url" style="width:560px" name="<?php echo self::OPT_CLUB_URL; ?>" value="<?php echo esc_attr($this->clean_url(get_option(self::OPT_CLUB_URL))); ?>" placeholder="https://crm.example.ir/club/login"></td></tr>
                <tr><th>IP مستقیم CRM، اختیاری</th><td><input type="text" style="width:240px;direction:ltr" name="<?php echo self::OPT_CRM_IP; ?>" value="<?php echo esc_attr(get_option(self::OPT_CRM_IP)); ?>" placeholder="مثلاً 185.XX.XX.XX"><p class="description">اگر هاست وردپرس نمی‌تواند دامنه CRM را Resolve کند، IP سرور belitia.ir را اینجا وارد کنید تا DNS دور زده شود.</p></td></tr>
            </table><?php submit_button(); ?></form>
            <hr>
            <h2>تست اتصال</h2>
            <p>بعد از ذخیره تنظیمات، روی دکمه زیر بزنید تا اتصال CRM تست شود.</p>
            <?php if(isset($_GET['wcrm_test'])): ?>
                <div class="notice notice-<?php echo $_GET['wcrm_test']==='ok'?'success':'error'; ?>"><p><?php echo esc_html($_GET['msg'] ?? ''); ?></p></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('wcrm_test_connection'); ?>
                <input type="hidden" name="action" value="wcrm_test_connection">
                <?php submit_button('ارسال تست اتصال به CRM', 'secondary'); ?>
            </form>
            <hr>
            <h2>خروجی فایل برای CRM</h2>
            <p>اگر ارتباط هاست‌ها Timeout می‌شود، از این بخش فایل سفارش‌ها و محصولات را بگیرید و در CRM از گزینه «ورود فایل JSON» بارگذاری کنید.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('wcrm_export_orders'); ?>
                <input type="hidden" name="action" value="wcrm_export_orders">
                <table class="form-table"><tr><th>تعداد سفارش آخر</th><td><input type="number" name="limit" value="200" min="1" max="1000"></td></tr><tr><th>تعداد محصول آخر</th><td><input type="number" name="product_limit" value="500" min="1" max="2000"></td></tr></table>
                <?php submit_button('دانلود فایل JSON سفارش‌ها و محصولات', 'primary'); ?>
            </form>
            <hr>
            <h2>ورود کوپن‌های مشتری‌یار به ووکامرس</h2>
            <p>از CRM بخش تنظیمات باشگاه، خروجی JSON کوپن‌ها را بگیرید و اینجا وارد کنید تا در ووکامرس ساخته/به‌روزرسانی شوند.</p>
            <?php if(isset($_GET['coupon_import'])): ?><div class="notice notice-success"><p><?php echo esc_html($_GET['coupon_import']); ?></p></div><?php endif; ?>
            <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('wcrm_import_coupons'); ?>
                <input type="hidden" name="action" value="wcrm_import_coupons">
                <input type="file" name="coupon_file" accept=".json,application/json" required>
                <?php submit_button('ورود کوپن‌ها به ووکامرس', 'secondary'); ?>
            </form>
        </div>
    <?php }




    public function import_coupons_action()
    {
        if (! current_user_can('manage_options') || ! check_admin_referer('wcrm_import_coupons')) wp_die('دسترسی غیرمجاز');
        if (empty($_FILES['coupon_file']['tmp_name'])) wp_die('فایل ارسال نشده است.');
        $raw = file_get_contents($_FILES['coupon_file']['tmp_name']);
        $json = json_decode($raw, true);
        if (! is_array($json)) wp_die('فایل JSON معتبر نیست.');
        $coupons = $json['coupons'] ?? $json;
        $count = 0;
        foreach ($coupons as $c) {
            if (empty($c['code'])) continue;
            $code = wc_format_coupon_code($c['code']);
            $coupon_id = wc_get_coupon_id_by_code($code);
            $coupon = $coupon_id ? new WC_Coupon($coupon_id) : new WC_Coupon();
            $coupon->set_code($code);
            $coupon->set_description($c['title'] ?? 'کوپن مشتری‌یار');
            $type = (($c['discount_type'] ?? 'fixed') === 'percent') ? 'percent' : 'fixed_cart';
            $coupon->set_discount_type($type);
            $coupon->set_amount((float)($c['discount_value'] ?? 0));
            if (! empty($c['min_order_total'])) $coupon->set_minimum_amount((float)$c['min_order_total']);
            if (! empty($c['expires_at'])) $coupon->set_date_expires($c['expires_at']);
            $coupon->set_usage_limit((int)($c['usage_limit'] ?? 1));
            if (! empty($c['email'])) $coupon->set_email_restrictions([$c['email']]);
            $coupon->save();
            $count++;
        }
        wp_safe_redirect(add_query_arg(['page'=>'woo-crm-connector','coupon_import'=>rawurlencode($count.' کوپن وارد/به‌روزرسانی شد.')], admin_url('options-general.php')));
        exit;
    }

    public function export_orders_action()
    {
        if (! current_user_can('manage_options') || ! check_admin_referer('wcrm_export_orders')) {
            wp_die('دسترسی غیرمجاز');
        }
        if (! function_exists('wc_get_orders')) {
            wp_die('ووکامرس فعال نیست.');
        }
        $limit = max(1, min(1000, intval($_POST['limit'] ?? 200)));
        $product_limit = max(1, min(2000, intval($_POST['product_limit'] ?? 500)));
        $orders = wc_get_orders(['limit'=>$limit, 'orderby'=>'ID', 'order'=>'DESC', 'return'=>'objects']);
        $products = wc_get_products(['limit'=>$product_limit, 'orderby'=>'ID', 'order'=>'DESC', 'return'=>'objects']);
        $out = ['exported_at'=>current_time('mysql'), 'site'=>home_url(), 'orders'=>[], 'products'=>[]];
        foreach ($orders as $order) {
            $out['orders'][] = $this->order_payload($order);
        }
        foreach ($products as $product) {
            $out['products'][] = $this->product_payload($product);
        }
        $filename = 'moshtariyar-orders-'.date('Ymd-His').'.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }


    private function product_payload($product)
    {
        $cats = [];
        foreach ($product->get_category_ids() as $cid) {
            $term = get_term($cid, 'product_cat');
            if ($term && ! is_wp_error($term)) $cats[] = ['id'=>$cid, 'name'=>$term->name];
        }
        return [
            'id' => $product->get_id(),
            'name' => $product->get_name(),
            'sku' => $product->get_sku(),
            'status' => $product->get_status(),
            'price' => $product->get_price(),
            'regular_price' => $product->get_regular_price(),
            'sale_price' => $product->get_sale_price(),
            'stock_quantity' => $product->get_stock_quantity(),
            'manage_stock' => $product->get_manage_stock(),
            'categories' => $cats,
        ];
    }

    private function order_payload($order)
    {
        $line_items = [];
        foreach ($order->get_items('line_item') as $item) {
            $product = $item->get_product();
            $qty = max(1, (int)$item->get_quantity());
            $line_items[] = [
                'id' => $item->get_id(),
                'product_id' => $item->get_product_id(),
                'variation_id' => $item->get_variation_id(),
                'name' => $item->get_name(),
                'sku' => $product ? $product->get_sku() : null,
                'quantity' => $qty,
                'price' => $qty ? ((float)$item->get_total() / $qty) : 0,
                'total' => (string)$item->get_total(),
                'meta_data' => [],
            ];
        }
        return [
            'id' => $order->get_id(),
            'number' => $order->get_order_number(),
            'status' => $order->get_status(),
            'currency' => $order->get_currency(),
            'date_created' => $order->get_date_created() ? $order->get_date_created()->date('c') : null,
            'date_created_gmt' => $order->get_date_created() ? $order->get_date_created()->date('Y-m-d H:i:s') : null,
            'customer_id' => $order->get_customer_id(),
            'total' => (string)$order->get_total(),
            'total_tax' => (string)$order->get_total_tax(),
            'billing' => [
                'first_name'=>$order->get_billing_first_name(), 'last_name'=>$order->get_billing_last_name(),
                'company'=>$order->get_billing_company(), 'address_1'=>$order->get_billing_address_1(), 'address_2'=>$order->get_billing_address_2(),
                'city'=>$order->get_billing_city(), 'state'=>$order->get_billing_state(), 'postcode'=>$order->get_billing_postcode(),
                'country'=>$order->get_billing_country(), 'email'=>$order->get_billing_email(), 'phone'=>$order->get_billing_phone(),
            ],
            'shipping' => [
                'first_name'=>$order->get_shipping_first_name(), 'last_name'=>$order->get_shipping_last_name(),
                'company'=>$order->get_shipping_company(), 'address_1'=>$order->get_shipping_address_1(), 'address_2'=>$order->get_shipping_address_2(),
                'city'=>$order->get_shipping_city(), 'state'=>$order->get_shipping_state(), 'postcode'=>$order->get_shipping_postcode(), 'country'=>$order->get_shipping_country(),
            ],
            'line_items' => $line_items,
        ];
    }

    public function test_connection_action()
    {
        if (! current_user_can('manage_options') || ! check_admin_referer('wcrm_test_connection')) {
            wp_die('دسترسی غیرمجاز');
        }
        $url = $this->test_url();
        if (! $url || ! get_option(self::OPT_SECRET)) {
            wp_safe_redirect(add_query_arg(['page'=>'woo-crm-connector','wcrm_test'=>'fail','msg'=>'آدرس Webhook یا کلید امن تنظیم نشده است.'], admin_url('options-general.php')));
            exit;
        }
        // اول یک GET ساده می‌زنیم تا مشخص شود سرور وردپرس اصلاً می‌تواند به CRM وصل شود یا نه.
        $get = $this->remote_get($url, ['timeout'=>45, 'sslverify'=>false, 'redirection'=>3, 'headers'=>['User-Agent'=>'MoshtariYarConnector/'.self::VERSION]]);
        if (is_wp_error($get)) {
            $msg = 'اتصال شبکه به CRM ناموفق بود: '.$get->get_error_message().' | URL: '.$url;
            $ok = 'fail';
        } else {
            $payload = ['test'=>true,'site'=>home_url(),'time'=>current_time('mysql')];
            $res = $this->post_to_crm('connection.test', $payload, true, $url);
            if (is_array($res) && ! empty($res['ok'])) {
                $msg = 'اتصال موفق بود. اکنون آخرین همگام‌سازی در CRM باید بروزرسانی شود.';
                $ok = 'ok';
            } else {
                $status = is_array($res) ? ($res['_http_code'] ?? '-') : '-';
                $body = is_array($res) ? ($res['_raw'] ?? wp_json_encode($res)) : 'بدون پاسخ قابل خواندن';
                $msg = 'اتصال POST ناموفق بود. HTTP: '.$status.' | پاسخ CRM: '.mb_substr($body, 0, 500);
                $ok = 'fail';
            }
        }
        wp_safe_redirect(add_query_arg(['page'=>'woo-crm-connector','wcrm_test'=>$ok,'msg'=>rawurlencode($msg)], admin_url('options-general.php')));
        exit;
    }



    private function with_forced_resolve($url, $callback)
    {
        $ip = trim((string) get_option(self::OPT_CRM_IP));
        $host = parse_url($url, PHP_URL_HOST);
        $hasIp = $ip && $host && filter_var($ip, FILTER_VALIDATE_IP);
        $resolver = function($handle) use ($host, $ip, $hasIp) {
            if (defined('CURLOPT_CONNECTTIMEOUT')) curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 30);
            if (defined('CURLOPT_TIMEOUT')) curl_setopt($handle, CURLOPT_TIMEOUT, 45);
            if ($hasIp && defined('CURLOPT_RESOLVE')) {
                curl_setopt($handle, CURLOPT_RESOLVE, ["{$host}:443:{$ip}", "{$host}:80:{$ip}"]);
            }
        };
        add_action('http_api_curl', $resolver, 10, 1);
        try { return $callback(); }
        finally { remove_action('http_api_curl', $resolver, 10); }
    }

    private function remote_get($url, $args)
    {
        return $this->with_forced_resolve($url, fn() => wp_remote_get($url, $args));
    }

    private function remote_post($url, $args)
    {
        return $this->with_forced_resolve($url, fn() => wp_remote_post($url, $args));
    }

    private function clean_url($url)
    {
        $url = trim((string)$url);
        // اگر کاربر به اشتباه لینک Markdown وارد کرده باشد، اولین URL واقعی را بیرون می‌کشیم.
        if (preg_match('#https?://[^\s\]\)\<\>]+#i', $url, $m)) {
            $url = $m[0];
        }
        $url = html_entity_decode(strip_tags($url), ENT_QUOTES, 'UTF-8');
        $url = trim($url, " \t\n\r\0\x0B[]()<>/؛،");
        return esc_url_raw($url);
    }

    private function test_url()
    {
        $url = $this->clean_url(get_option(self::OPT_URL)); if(!$url) return null;
        return preg_replace('#/webhook/(\d+)(\?.*)?$#', '/test/$1', $url);
    }

    private function post_to_crm($topic, $payload, $blocking=false, $url=null)
    {
        $url = $this->clean_url($url ?: get_option(self::OPT_URL)); $secret = trim((string)get_option(self::OPT_SECRET)); if(!$url || !$secret) return null;
        $body = wp_json_encode($payload); $signature = base64_encode(hash_hmac('sha256', $body, $secret, true));
        $res = $this->remote_post($url, ['method'=>'POST','timeout'=>45,'redirection'=>3,'sslverify'=>false,'blocking'=>$blocking,'headers'=>['Content-Type'=>'application/json','User-Agent'=>'MoshtariYarConnector/'.self::VERSION,'x-wc-webhook-topic'=>$topic,'x-wc-webhook-signature'=>$signature,'x-wc-webhook-delivery-id'=>wp_generate_uuid4()],'body'=>$body]);
        if(is_wp_error($res)) { if(function_exists('wc_get_logger')) wc_get_logger()->error('MoshtariYar CRM request failed: '.$res->get_error_message(), ['source'=>'moshtariyar-crm']); return ['ok'=>false,'_http_code'=>'WP_ERROR','_raw'=>$res->get_error_message()]; }
        $code = wp_remote_retrieve_response_code($res);
        $raw = wp_remote_retrieve_body($res);
        if($blocking && function_exists('wc_get_logger')) wc_get_logger()->info('MoshtariYar CRM HTTP '.$code.' response: '.$raw, ['source'=>'moshtariyar-crm']);
        if(! $blocking) return null;
        $data = json_decode($raw, true);
        if(! is_array($data)) $data = ['ok'=>false];
        $data['_http_code'] = $code;
        $data['_raw'] = $raw;
        return $data;
    }

    private function wallet_url($action)
    {
        $url = $this->clean_url(get_option(self::OPT_URL)); if(!$url) return null;
        return preg_replace('#/webhook/(\d+)(\?.*)?$#', '/wallet/$1/'.$action, $url);
    }
    private function customer_payload($order=null)
    {
        $phone = $order ? $order->get_billing_phone() : (WC()->customer ? WC()->customer->get_billing_phone() : '');
        $email = $order ? $order->get_billing_email() : (WC()->customer ? WC()->customer->get_billing_email() : '');
        return ['phone'=>$phone, 'email'=>$email];
    }
    private function wallet_balance($order=null)
    {
        $url=$this->wallet_url('balance'); if(!$url) return 0;
        $data=$this->post_to_crm('wallet.balance', $this->customer_payload($order), true, $url);
        return is_array($data) && !empty($data['ok']) ? (int)$data['balance'] : 0;
    }

    public function wallet_checkout_box()
    {
        $balance = $this->wallet_balance();
        if($balance <= 0) return;
        echo '<div class="woocommerce-info" style="margin-bottom:12px"><label><input type="checkbox" name="wcrm_use_wallet" value="1" '.checked(WC()->session->get(self::SESSION_USE), '1', false).'> استفاده از کیف پول مشتری‌یار - موجودی: <b>'.wc_price($balance).'</b></label></div>';
    }
    public function capture_wallet_choice($post_data)
    {
        parse_str($post_data, $data); WC()->session->set(self::SESSION_USE, !empty($data['wcrm_use_wallet']) ? '1' : '0');
    }
    public function apply_wallet_fee($cart)
    {
        if(is_admin() && !defined('DOING_AJAX')) return; if(!WC()->session || WC()->session->get(self::SESSION_USE)!=='1') { if(WC()->session) WC()->session->set(self::SESSION_AMOUNT,0); return; }
        $balance = $this->wallet_balance(); if($balance<=0) return;
        $total = max(0, $cart->get_subtotal() + $cart->get_shipping_total() + $cart->get_fee_total());
        $amount = min($balance, (int)round($total)); if($amount>0){ $cart->add_fee('استفاده از کیف پول مشتری‌یار', -$amount, false); WC()->session->set(self::SESSION_AMOUNT,$amount); }
    }
    public function save_wallet_meta($order, $data)
    {
        $amount = (int)(WC()->session ? WC()->session->get(self::SESSION_AMOUNT) : 0); if($amount>0) $order->update_meta_data('_wcrm_wallet_amount', $amount);
    }
    public function debit_wallet_for_order($order_id)
    {
        $order=wc_get_order($order_id); if(!$order || $order->get_meta('_wcrm_wallet_debited')) return; $amount=(int)$order->get_meta('_wcrm_wallet_amount'); if($amount<=0) return;
        $payload=array_merge($this->customer_payload($order), ['order_id'=>$order_id,'amount'=>$amount]); $data=$this->post_to_crm('wallet.debit',$payload,true,$this->wallet_url('debit'));
        if(is_array($data) && !empty($data['ok'])) { $order->update_meta_data('_wcrm_wallet_debited', '1'); $order->save(); }
    }
    public function refund_wallet_for_order($order_id)
    {
        $order=wc_get_order($order_id); if(!$order || !$order->get_meta('_wcrm_wallet_debited') || $order->get_meta('_wcrm_wallet_refunded')) return; $amount=(int)$order->get_meta('_wcrm_wallet_amount'); if($amount<=0) return;
        $payload=array_merge($this->customer_payload($order), ['order_id'=>$order_id,'amount'=>$amount]); $data=$this->post_to_crm('wallet.refund',$payload,true,$this->wallet_url('refund'));
        if(is_array($data) && !empty($data['ok'])) { $order->update_meta_data('_wcrm_wallet_refunded', '1'); $order->save(); }
    }

    public function my_account_wallet()
    {
        $balance=$this->wallet_balance(); $club=esc_url(get_option(self::OPT_CLUB_URL)); echo '<section class="woocommerce-info"><h3>باشگاه مشتریان مشتری‌یار</h3><p>موجودی کیف پول شما: <b>'.wc_price($balance).'</b></p>'; if($club) echo '<p><a class="button" href="'.$club.'" target="_blank">ورود به باشگاه مشتریان</a></p>'; echo '</section>';
    }
    public function shortcode_club_link(){ $club=esc_url(get_option(self::OPT_CLUB_URL)); return $club ? '<a class="button" href="'.$club.'">باشگاه مشتریان</a>' : ''; }

    public function on_order_changed($order_id){ $order=wc_get_order($order_id); if($order) $this->post_to_crm('order.updated', $order->get_data()); }
    public function on_cart_updated(){ if(!function_exists('WC') || !WC()->cart) return; $customer=WC()->customer; $this->post_to_crm('cart.abandoned',['email'=>$customer?$customer->get_billing_email():null,'phone'=>$customer?$customer->get_billing_phone():null,'value'=>WC()->cart->get_cart_contents_total(),'items'=>array_values(WC()->cart->get_cart())]); }
}
new Woo_CRM_Connector();

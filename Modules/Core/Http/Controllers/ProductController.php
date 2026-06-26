<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Order;
use Modules\Core\Entities\OrderItem;
use Modules\Core\Entities\Product;
use Modules\Core\Entities\Setting;
use Modules\Core\Services\OrderLifecycleService;
use Modules\Core\Support\Money;
use Modules\IranPack\FinTech\GoldPriceFeeder;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($search = $request->get('search')) {
            $query->where(fn ($row) => $row
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%"));
        }

        if ($request->get('low')) {
            $query->whereColumn('stock', '<=', 'min_stock');
        }

        if ($request->get('formula')) {
            $query->where('is_formula_based', true);
        }

        $products = $query->orderBy('name')->paginate(20);
        $lowCount = Product::whereColumn('stock', '<=', 'min_stock')->count();
        $unitLabel = Money::unitLabel();
        $customFormulaFields = $this->customFormulaFields();
        $defaultGoldProfit = (float) Setting::get('gold_default_profit', '0.07');
        $defaultGoldTax = (float) Setting::get('gold_default_tax', Setting::get('vat_rate', '0.10'));
        $defaultSilverProfit = (float) Setting::get('silver_default_profit', '0.07');
        $defaultSilverTax = (float) Setting::get('silver_default_tax', Setting::get('vat_rate', '0.10'));

        return view('app.products', compact(
            'products',
            'lowCount',
            'unitLabel',
            'customFormulaFields',
            'defaultGoldProfit',
            'defaultGoldTax',
            'defaultSilverProfit',
            'defaultSilverTax'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:191',
            'sku'              => 'nullable|string|max:80',
            'category'         => 'nullable|string|max:80',
            'price'            => 'nullable|numeric',
            'cost_price'       => 'nullable|numeric',
            'stock'            => 'nullable|integer',
            'min_stock'        => 'nullable|integer',
            'formula_type'     => 'required|in:standard,standard_math,gold_jewelry,silver_jewelry',
            'formula'          => 'nullable|string',
            'live_gold_weight' => 'nullable|numeric',
            'live_gold_ajrat'  => 'nullable|numeric',
            'live_gold_profit' => 'nullable|numeric',
            'metal_tax_rate'   => 'nullable|numeric',
        ]);

        $isFormula = $data['formula_type'] !== 'standard';
        $variables = null;

        if ($data['formula_type'] === 'standard_math' && ! empty($data['formula'])) {
            preg_match_all('/[\p{Arabic}\p{L}_][\p{Arabic}\p{L}\p{N}_]*/u', $data['formula'], $matches);
            $extracted = array_values(array_unique($matches[0] ?? []));
            $variables = [];
            foreach ($extracted as $name) {
                $variables[$name] = 1.0;
            }
        }

        $defaultTax = $data['formula_type'] === 'silver_jewelry'
            ? (float) Setting::get('silver_default_tax', Setting::get('vat_rate', '0.10'))
            : (float) Setting::get('gold_default_tax', Setting::get('vat_rate', '0.10'));

        Product::create([
            'name'              => $data['name'],
            'sku'               => $data['sku'],
            'category'          => $data['category'],
            'price'             => $data['price'] ?? 0,
            'cost_price'        => $data['cost_price'] ?? 0,
            'stock'             => $data['stock'],
            'min_stock'         => $data['min_stock'],
            'is_formula_based'  => $isFormula,
            'formula_type'      => $data['formula_type'],
            'formula'           => $data['formula'] ?? null,
            'formula_variables' => $variables,
            'live_gold_weight'  => empty($data['live_gold_weight']) ? null : (float) $data['live_gold_weight'],
            'live_gold_ajrat'   => empty($data['live_gold_ajrat']) ? null : (float) $data['live_gold_ajrat'],
            'live_gold_profit'  => empty($data['live_gold_profit'])
                ? ($data['formula_type'] === 'silver_jewelry'
                    ? (float) Setting::get('silver_default_profit', '0.07')
                    : (float) Setting::get('gold_default_profit', '0.07'))
                : (float) $data['live_gold_profit'],
            'meta'              => [
                'metal_tax_rate' => empty($data['metal_tax_rate']) ? $defaultTax : (float) $data['metal_tax_rate'],
            ],
            'is_active'         => true,
        ]);

        return back()->with('status', 'کالا با موفقیت ثبت شد.');
    }

    public function show(Product $product)
    {
        $product->load('movements');

        $calcResult = $product->calculateFinalPrice();
        $liveGoldPrice = GoldPriceFeeder::getLiveGoldPrice18k();
        $liveSilverPrice = GoldPriceFeeder::getLiveSilverPrice();
        $unitLabel = Money::unitLabel();
        $customFormulaFields = $this->customFormulaFields();
        $customers = Customer::orderBy('full_name')->limit(200)->get(['id', 'full_name', 'phone']);
        $priceSourceLabel = GoldPriceFeeder::sourceModeLabel();

        return view('app.product_show', compact(
            'product',
            'calcResult',
            'liveGoldPrice',
            'liveSilverPrice',
            'unitLabel',
            'customFormulaFields',
            'customers',
            'priceSourceLabel'
        ));
    }

    public function calculateAjax(Request $request, Product $product)
    {
        return response()->json($product->calculateFinalPrice($request->all()));
    }

    public function createQuickOrder(Request $request, Product $product)
    {
        $data = $request->validate([
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:191',
            'customer_phone' => 'nullable|string|max:32',
            'qty' => 'required|integer|min:1|max:9999',
            'weight' => 'nullable|numeric',
            'ajrat' => 'nullable|numeric',
            'profit_rate' => 'nullable|numeric',
            'tax_rate' => 'nullable|numeric',
            'formula_inputs_json' => 'nullable|string',
        ]);

        $qty = max(1, (int) $data['qty']);
        $customer = $this->resolveCustomer($data);

        if (! $customer) {
            return back()->with('status', 'لطفاً یک مشتری انتخاب کنید یا نام و شماره او را وارد کنید.');
        }

        $calculation = $this->buildCalculationSnapshot($product, $request);
        $unitPrice = (float) $calculation['unit_price'];
        $lineTotal = (float) $calculation['line_total'] * $qty;
        $taxTotal = (float) $calculation['tax_total'] * $qty;
        $snapshot = $calculation['snapshot'];
        $snapshot['تعداد'] = $qty;
        $snapshot['مبلغ_واحد'] = $unitPrice;
        $snapshot['مبلغ_کل'] = $lineTotal;
        $snapshot['مالیات_کل'] = $taxTotal;
        $snapshot['زمان_ثبت'] = now()->toDateTimeString();
        $snapshot['واحد_پول'] = Money::unitLabel();

        $order = DB::transaction(function () use ($customer, $product, $qty, $unitPrice, $lineTotal, $taxTotal, $snapshot) {
            $order = Order::create([
                'customer_id' => $customer->id,
                'number' => null,
                'status' => 'processing',
                'total' => $lineTotal,
                'tax_total' => $taxTotal,
                'currency' => Money::unit() === 'rial' ? 'IRR' : 'IRT',
                'source' => 'manual_pricing',
                'placed_at' => now(),
            ]);

            $order->update([
                'number' => now()->format('Ymd') . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'meta' => $snapshot,
            ]);

            return $order;
        });

        app(OrderLifecycleService::class)->sync($order);

        return redirect('/app/orders/' . $order->id)->with('status', 'سفارش با موفقیت ثبت شد، مبلغ آن قفل شد و موجودی هم به‌روز شد.');
    }

    public function move(Request $request, Product $product)
    {
        $data = $request->validate([
            'type'   => 'required|in:in,out,adjust',
            'qty'    => 'required|integer',
            'reason' => 'nullable|string|max:120',
        ]);

        $product->applyMovement($data['type'], $data['qty'], $data['reason'] ?? null, optional($request->user())->id);

        return back()->with('status', 'موجودی انبار به‌روز شد.');
    }

    private function resolveCustomer(array $data): ?Customer
    {
        if (! empty($data['customer_id'])) {
            $customer = Customer::find((int) $data['customer_id']);
            if ($customer) {
                return $customer;
            }
        }

        $phone = trim((string) ($data['customer_phone'] ?? ''));
        $name = trim((string) ($data['customer_name'] ?? ''));

        if ($phone !== '') {
            $existing = Customer::where('phone', $phone)->first();
            if ($existing) {
                if ($name !== '' && $existing->full_name !== $name) {
                    $existing->update(['full_name' => $name]);
                }
                return $existing;
            }
        }

        if ($name === '' && $phone === '') {
            return null;
        }

        return Customer::create([
            'type' => 'individual',
            'full_name' => $name !== '' ? $name : 'مشتری بدون نام',
            'phone' => $phone !== '' ? $phone : null,
            'source' => 'manual',
            'lifetime_value' => 0,
        ]);
    }

    private function buildCalculationSnapshot(Product $product, Request $request): array
    {
        $qty = max(1, (int) $request->input('qty', 1));

        if (in_array($product->formula_type, ['gold_jewelry', 'silver_jewelry'], true)) {
            $inputs = [
                'weight' => (float) $request->input('weight', $product->live_gold_weight ?? 0),
                'ajrat' => (float) $request->input('ajrat', $product->live_gold_ajrat ?? 0),
                'profit_rate' => (float) $request->input('profit_rate', $product->live_gold_profit ?? 0.07),
                'tax_rate' => (float) $request->input('tax_rate', data_get($product->meta, 'metal_tax_rate', 0.10)),
            ];
            $result = $product->calculateFinalPrice($inputs);
            $baseAmount = ($result['raw_metal_value'] ?? 0) + ($result['ajrat_cost'] ?? 0) + ($result['store_profit'] ?? 0);

            return [
                'unit_price' => (float) ($result['final_price'] ?? 0),
                'line_total' => (float) ($result['final_price'] ?? 0),
                'tax_total' => (float) ($result['tax_amount'] ?? 0),
                'snapshot' => [
                    'نوع_محاسبه' => ($result['metal_name'] ?? 'فلز') . ' با نرخ روز',
                    'نام_فلز' => $result['metal_name'] ?? 'فلز',
                    'وزن' => $result['weight_grams'] ?? 0,
                    'نرخ_روز' => $result['live_metal_rate'] ?? 0,
                    'ارزش_خام' => $result['raw_metal_value'] ?? 0,
                    'اجرت' => $result['ajrat_cost'] ?? 0,
                    'سود' => $result['store_profit'] ?? 0,
                    'مالیات' => $result['tax_amount'] ?? 0,
                    'مبلغ_پایه' => $baseAmount,
                    'مبلغ_نهایی_واحد' => $result['final_price'] ?? 0,
                ],
            ];
        }

        if ($product->is_formula_based && ! empty($product->formula)) {
            $formulaInputs = json_decode((string) $request->input('formula_inputs_json', '{}'), true);
            $formulaInputs = is_array($formulaInputs) ? $formulaInputs : [];
            $result = $product->calculateFinalPrice($formulaInputs);

            return [
                'unit_price' => (float) ($result['final_price'] ?? 0),
                'line_total' => (float) ($result['final_price'] ?? 0),
                'tax_total' => 0,
                'snapshot' => [
                    'نوع_محاسبه' => 'کالای محاسباتی',
                    'فرمول' => $product->formula,
                    'فرمول_نهایی' => $result['evaluated'] ?? '',
                    'ورودی‌ها' => $formulaInputs,
                    'مبلغ_نهایی_واحد' => $result['final_price'] ?? 0,
                ],
            ];
        }

        $unitPrice = (float) $product->price;

        return [
            'unit_price' => $unitPrice,
            'line_total' => $unitPrice,
            'tax_total' => 0,
            'snapshot' => [
                'نوع_محاسبه' => 'قیمت ثابت',
                'مبلغ_نهایی_واحد' => $unitPrice,
            ],
        ];
    }

    private function customFormulaFields(): array
    {
        $raw = (string) Setting::get('product_formula_fields', "طول\nعرض\nارتفاع\nتعداد\nمساحت");
        $items = preg_split('/[\r\n,،]+/u', $raw) ?: [];
        $items = array_values(array_filter(array_map(fn ($item) => trim((string) $item), $items)));

        return $items ?: ['طول', 'عرض', 'ارتفاع', 'تعداد', 'مساحت'];
    }
}

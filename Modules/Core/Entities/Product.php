<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\IranPack\FinTech\GoldPriceFeeder;

class Product extends Model
{
    protected $fillable = [
        'sku', 'name', 'category', 'price', 'cost_price', 'tax_rate',
        'stock', 'min_stock', 'is_active',
        'is_formula_based', 'formula_type', 'formula', 'formula_variables',
        'live_gold_weight', 'live_gold_ajrat', 'live_gold_profit', 'meta',
    ];

    protected $casts = [
        'is_active'         => 'boolean',
        'is_formula_based'  => 'boolean',
        'formula_variables' => 'array',
        'meta'              => 'array',
        'price'             => 'decimal:2',
        'cost_price'        => 'decimal:2',
        'live_gold_weight'  => 'float',
        'live_gold_ajrat'   => 'float',
        'live_gold_profit'  => 'float',
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function isLowStock(): bool
    {
        return ! is_null($this->stock) && $this->stock <= ($this->min_stock ?? 0);
    }

    public function applyMovement(string $type, int $qty, ?string $reason = null, ?int $userId = null): void
    {
        $current = (int) ($this->stock ?? 0);
        $newBalance = match ($type) {
            'in'     => $current + abs($qty),
            'out'    => $current - abs($qty),
            'adjust' => $qty,
            default  => $current,
        };

        $this->stock = $newBalance;
        $this->save();

        StockMovement::create([
            'product_id'    => $this->id,
            'type'          => $type,
            'qty'           => $type === 'adjust' ? ($newBalance - $current) : $qty,
            'balance_after' => $newBalance,
            'reason'        => $reason,
            'user_id'       => $userId,
        ]);
    }

    public function calculateFinalPrice(array $inputs = []): array
    {
        if (in_array($this->formula_type, ['gold_jewelry', 'silver_jewelry'], true)) {
            $weight = (float) ($inputs['weight'] ?? ($this->live_gold_weight ?? 1.0));
            $ajrat = (float) ($inputs['ajrat'] ?? ($this->live_gold_ajrat ?? 0));
            $isPercent = ($inputs['ajrat_type'] ?? 'fixed') === 'percent';
            $profit = (float) ($inputs['profit_rate'] ?? ($this->live_gold_profit ?? 0.07));
            $tax = (float) ($inputs['tax_rate'] ?? data_get($this->meta, 'metal_tax_rate', 0.10));

            $isSilver = $this->formula_type === 'silver_jewelry';
            $liveRate = $isSilver
                ? GoldPriceFeeder::getLiveSilverPrice()
                : GoldPriceFeeder::getLiveGoldPrice18k();

            $result = GoldPriceFeeder::calculateMetalPrice(
                $liveRate,
                $weight,
                $ajrat,
                $isPercent,
                $profit,
                $tax
            );

            return array_merge([
                'ok'         => true,
                'is_metal'   => true,
                'metal_type' => $isSilver ? 'silver' : 'gold',
                'metal_name' => $isSilver ? 'نقره' : 'طلا',
            ], $result);
        }

        if ($this->is_formula_based && ! empty($this->formula)) {
            $expression = (string) $this->formula;
            $variables = $this->formula_variables ?: [];

            $keys = array_keys($variables);
            usort($keys, fn ($a, $b) => mb_strlen((string) $b) <=> mb_strlen((string) $a));

            foreach ($keys as $key) {
                $value = (float) ($inputs[$key] ?? $variables[$key]);
                $expression = str_replace((string) $key, (string) $value, $expression);
            }

            try {
                $expression = preg_replace('/[^0-9\+\-\*\/\(\)\.\s]/u', '', $expression);
                $expression = trim((string) $expression);
                $expression = rtrim($expression, '+-*/ ');

                if ($expression === '') {
                    return ['ok' => false, 'final_price' => (float) $this->price, 'error' => 'فرمول کامل نیست'];
                }

                $finalPrice = @eval("return (float) ({$expression});");

                return [
                    'ok'          => true,
                    'is_metal'    => false,
                    'final_price' => round((float) $finalPrice),
                    'formula'     => $this->formula,
                    'evaluated'   => $expression,
                ];
            } catch (\Throwable $e) {
                return [
                    'ok'          => false,
                    'final_price' => (float) $this->price,
                    'error'       => 'در محاسبه فرمول خطا پیش آمد',
                ];
            }
        }

        return ['ok' => true, 'is_metal' => false, 'final_price' => (float) $this->price];
    }
}

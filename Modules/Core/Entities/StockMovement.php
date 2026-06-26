<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['product_id', 'type', 'qty', 'balance_after', 'reason', 'user_id'];

    public const TYPES = ['in' => 'ورود', 'out' => 'خروج', 'adjust' => 'اصلاح'];
}

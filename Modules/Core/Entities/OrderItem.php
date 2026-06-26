<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'product_id', 'name', 'sku', 'qty', 'unit_price', 'line_total', 'meta',
    ];

    protected $casts = ['meta' => 'array'];
}

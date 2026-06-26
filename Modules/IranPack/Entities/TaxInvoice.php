<?php

namespace Modules\IranPack\Entities;

use Illuminate\Database\Eloquent\Model;

class TaxInvoice extends Model
{
    protected $table = 'tax_invoices';

    protected $fillable = [
        'order_id', 'customer_id', 'serial', 'tax_id', 'reference_number',
        'invoice_type', 'invoice_pattern', 'settlement_type',
        'total_amount', 'discount', 'vat_amount', 'payable',
        'status', 'items', 'response', 'error', 'issued_at',
    ];

    protected $casts = [
        'items'     => 'array',
        'response'  => 'array',
        'issued_at' => 'datetime',
    ];

    public function order(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Modules\Core\Entities\Order::class);
    }
}

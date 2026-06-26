<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'source', 'status_id',
        'assigned_to', 'score', 'value', 'converted_customer_id',
    ];
}

<?php

namespace Modules\Loyalty\Entities;

use Illuminate\Database\Eloquent\Model;

class WheelPrize extends Model
{
    protected $table = 'wheel_prizes';
    protected $fillable = ['title', 'prize_type', 'amount', 'chance', 'color', 'image', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public const TYPES = ['point' => 'امتیاز', 'wallet' => 'اعتبار کیف پول', 'nothing' => 'پوچ'];
}

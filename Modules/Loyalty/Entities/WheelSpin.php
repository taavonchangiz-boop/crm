<?php

namespace Modules\Loyalty\Entities;

use Illuminate\Database\Eloquent\Model;

class WheelSpin extends Model
{
    protected $table = 'wheel_spins';
    protected $fillable = ['member_id', 'prize_id', 'prize_title'];
}

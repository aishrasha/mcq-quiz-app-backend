<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchasePlan extends Model
{
    protected $fillable = [
        'plan_id',
        'user_id',
        'purchase_time',
        'expiry_time',
    ];

    protected $casts = [
        'purchase_time' => 'datetime',
        'expiry_time' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}

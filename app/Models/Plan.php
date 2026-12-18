<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'title',
        'title_en',
        'subtitle',
        'subtitle_en',
        'description',
        'description_en',
        'amount',
    ];

    public function purchasePlans()
    {
        return $this->hasMany(PurchasePlan::class);
    }
}

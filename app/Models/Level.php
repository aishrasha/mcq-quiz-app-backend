<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Level extends Model
{
    protected $fillable = [
        'name',
        'name_en',
        'description',
        'description_en',
        'points',
        'status',
        'category',
        'type',
    ];

    public function questions()
    {
        return $this->hasMany(Question::class);
    }
}

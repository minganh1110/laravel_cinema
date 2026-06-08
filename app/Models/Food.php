<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Food extends Model
{
    use HasFactory;

    protected $table = 'foods';
    protected $fillable = [
        'theater_id',
        'name',
        'image',
        'price',
        'status'
    ];

    public function theater()
    {
        return $this->belongsTo(Theater::class, 'theater_id', 'id');
    }

    public function combos()
    {
        return $this->belongsToMany(Combo::class, 'combo_details', 'food_id', 'combo_id');
    }
}

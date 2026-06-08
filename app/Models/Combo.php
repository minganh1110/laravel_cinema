<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Theater;

class Combo extends Model
{
    use HasFactory;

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

    public function foods()
    {
        return $this->belongsToMany(Food::class, 'combo_details', 'combo_id', 'food_id')->withPivot('quantity');
    }
}

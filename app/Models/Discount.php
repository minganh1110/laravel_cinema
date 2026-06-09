<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    use HasFactory;
    protected $fillable = [
        'theater_id',
        'name',
        'code',
        'percent',
        'quantity',
        'status'
    ];

    public function theater()
    {
        return $this->belongsTo(Theater::class, 'theater_id', 'id');
    }
}

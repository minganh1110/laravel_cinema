<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Price extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'theater_id',
        'price',
        'day',
        'after',
        'generation',
    ];

    public static function resolvePrice(string $generation, string $date, string $after, ?int $theaterId = null): ?self
    {
        $query = self::where('generation', $generation)
            ->where('day', 'like', '%' . date('l', strtotime($date)) . '%')
            ->where('after', $after);

        if ($theaterId) {
            $query->where(function ($q) use ($theaterId) {
                $q->where('theater_id', $theaterId)->orWhereNull('theater_id');
            })->orderByRaw('CASE WHEN theater_id IS NULL THEN 1 ELSE 0 END');
        }

        return $query->first();
    }
}

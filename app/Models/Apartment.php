<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Apartment extends Model
{
    use HasFactory;


protected $fillable = [
    'owner_id',
    'province',
    'city',
    'price_per_night',
    'description',
    'image',
    'number_of_rooms',
    'other_specifications',
    'is_active',
    'average_rating',
        'ratings_count',
];

    protected $casts = [
        'other_specifications' => 'array',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }


}


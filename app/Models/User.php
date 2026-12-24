<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'mobile_number',
        'user_type',
        'first_name',
        'last_name',
        'personal_photo_path',
        'date_of_birth',
        'id_photo_path',
        'password',
        'is_approved',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
    protected $casts = [
    'is_approved' => 'boolean',
    'date_of_birth' => 'date',
];



    public function apartments()
    {
        return $this->hasMany(Apartment::class, 'owner_id');
    }

public function favorites()
{
    return $this->hasMany(Favorite::class);
}


public function bookings() {
    return $this->hasMany(Booking::class, 'tenant_id');
}

public function ownerProfile()
{
    return $this->hasOne(OwnerProfile::class);
}


public function tenantProfile()
{
    return $this->hasOne(TenantProfile::class);
}



public function wallet() {
    return $this->hasOne(Wallet::class);
}


public function getBalanceAttribute() {
    return $this->wallet ? $this->wallet->balance : 0;
}


public function transactions() {
    return $this->hasManyThrough(Transaction::class, Wallet::class);
}

}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'date_of_birth',
        'personal_photo',
        'id_photo',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

protected $appends = ['personal_photo_url'];

public function getPersonalPhotoUrlAttribute()
{
    return $this->personal_photo ? asset('storage/' . $this->personal_photo) : null;
}

}

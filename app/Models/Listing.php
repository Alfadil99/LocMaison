<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Listing extends Model
{
    protected $fillable = [
        'owner_id', 'agency_id', 'title', 'slug', 'description',
        'property_type', 'city', 'district', 'address', 'latitude',
        'longitude', 'bedrooms', 'bathrooms', 'max_guests', 'rules',
        'status', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    public function getRouteKeyName(): string { return 'slug'; }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function photos(): HasMany { return $this->hasMany(ListingPhoto::class)->orderBy('sort_order'); }
    public function rates(): HasMany { return $this->hasMany(RentalRate::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function amenities(): BelongsToMany { return $this->belongsToMany(Amenity::class, 'listing_amenity'); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }

    public function scopePubliclyVisible($query)
    {
        return $query->where('status', 'approved')->where('is_active', true)
            ->whereHas('owner', fn ($owner) => $owner->where('status', 'active'))
            ->where(fn ($q) => $q->whereNull('agency_id')->orWhereHas('agency', fn ($agency) => $agency->where('status', 'approved')));
    }
}

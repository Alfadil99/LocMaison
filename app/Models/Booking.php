<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'listing_id', 'tenant_id', 'rate_id', 'starts_on', 'ends_on',
        'units', 'unit_price', 'total_price', 'currency', 'status', 'tenant_message',
    ];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'unit_price' => 'decimal:2', 'total_price' => 'decimal:2'];
    }

    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
    public function tenant(): BelongsTo { return $this->belongsTo(User::class, 'tenant_id'); }
    public function rate(): BelongsTo { return $this->belongsTo(RentalRate::class, 'rate_id'); }
    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(Review::class); }
}

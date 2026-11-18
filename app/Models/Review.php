<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['listing_id', 'author_id', 'booking_id', 'rating', 'body', 'status'];
    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
}

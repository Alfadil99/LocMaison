<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalRate extends Model
{
    public $timestamps = false;
    protected $fillable = ['listing_id', 'period', 'price', 'currency', 'minimum_units'];
    protected function casts(): array { return ['price' => 'decimal:2']; }
    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
}

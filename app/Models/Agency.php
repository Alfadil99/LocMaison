<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agency extends Model
{
    protected $fillable = ['user_id', 'name', 'slug', 'description', 'logo_path', 'service_area', 'phone', 'email', 'status'];

    public function getRouteKeyName(): string { return 'slug'; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function listings(): HasMany { return $this->hasMany(Listing::class); }
}

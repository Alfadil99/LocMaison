<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteService extends Model
{
    protected $fillable = ['title', 'description', 'icon', 'sort_order', 'is_published'];
}

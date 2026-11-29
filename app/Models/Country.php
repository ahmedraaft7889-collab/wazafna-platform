<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $guarded = [];

    public function locations(): HasMany { return $this->hasMany(Location::class); }
    public function jobs(): HasMany { return $this->hasMany(JobListing::class); }
}

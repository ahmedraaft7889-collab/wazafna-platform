<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];

    public function jobs(): HasMany { return $this->hasMany(JobListing::class); }

    public function url(): string { return route('jobs.field', $this->slug); }
}

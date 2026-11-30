<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];

    public function jobs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany { return $this->belongsToMany(JobListing::class); }

    public function url(): string { return route('jobs.field', $this->slug); }
}

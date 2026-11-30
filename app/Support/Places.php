<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Location;
use Illuminate\Support\Facades\Cache;

/** الدول ومدنها لفورم البحث (الدولة ← المدينة). مصفوفات عادية عشان الكاش. */
class Places
{
    public static function forSearch(): array
    {
        return Cache::remember('places.search', 600, function () {
            $cities = Location::withCount(['jobs' => fn ($q) => $q->open()])
                ->orderByDesc('jobs_count')->orderBy('name')->get(['id', 'country_id', 'name', 'slug'])
                ->groupBy('country_id');

            return Country::where('active', true)->orderBy('sort')->get(['id', 'name', 'slug'])
                ->map(fn ($c) => [
                    'slug' => $c->slug, 'name' => $c->name,
                    'cities' => ($cities[$c->id] ?? collect())->map(fn ($l) => ['slug' => $l->slug, 'name' => $l->name])->values()->all(),
                ])->all();
        });
    }
}

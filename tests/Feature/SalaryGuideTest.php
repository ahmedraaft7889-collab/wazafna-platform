<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalaryGuideTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_salary_lookup_shows_average_for_title(): void
    {
        $sa = Country::where('code', 'SA')->first();
        foreach ([6000, 8000, 10000] as $i => $s) {
            JobListing::create(['title' => "محاسب عام {$i}", 'slug' => "acc-{$i}", 'country_id' => $sa->id,
                'salary_min' => $s, 'salary_max' => $s, 'salary_currency' => 'SAR', 'experience' => '3 سنوات', 'published_at' => now()]);
        }
        JobListing::create(['title' => 'مهندس مدني', 'slug' => 'eng', 'country_id' => $sa->id, 'salary_min' => 20000, 'salary_currency' => 'SAR', 'published_at' => now()]);

        $this->get('/salaries?q=محاسبه&country=SA')->assertOk()
            ->assertSee('8,000')->assertSee('محاسب عام 0')->assertDontSee('مهندس مدني')
            ->assertSee('noindex, follow', false);

        $this->get('/salaries')->assertOk()->assertSee('دليل الرواتب')->assertSee('index, follow, max-snippet', false);
    }

    public function test_salary_lookup_empty_state(): void
    {
        $this->get('/salaries?q=رائد فضاء&country=SA')->assertOk()->assertSee('مالقيناش رواتب منشورة');
    }
}

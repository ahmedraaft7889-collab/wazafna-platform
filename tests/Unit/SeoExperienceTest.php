<?php

namespace Tests\Unit;

use App\Support\Seo;
use PHPUnit\Framework\TestCase;

class SeoExperienceTest extends TestCase
{
    public function test_experience_text_becomes_google_format(): void
    {
        $m = fn ($t) => Seo::experience($t)['monthsOfExperience'] ?? Seo::experience($t);
        $this->assertSame(36, $m('3 سنوات'));
        $this->assertSame(60, $m('٥ سنوات خبرة'));
        $this->assertSame(24, $m('سنتين'));
        $this->assertSame(12, $m('سنة على الأقل'));
        $this->assertSame(6, $m('6 أشهر'));
        $this->assertSame('no requirements', $m('بدون خبرة'));
        $this->assertNull(Seo::experience('خبرة مناسبة'));
        $this->assertNull(Seo::experience(null));
    }
}

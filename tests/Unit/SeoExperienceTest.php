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
        $this->assertSame(144, $m('خبرة 12 سنة في مشاريع الطاقة وإجادة Microsoft 365'));
        $this->assertNull(Seo::experience('Microsoft 365 و Excel'));
        $this->assertNull(Seo::experience('طلاب جامعيين (17-23 سنة)'));
        $this->assertSame(24, $m('2-5 سنوات'));
        $this->assertSame(36, $m('3+ years'));
        $this->assertNull(Seo::experience('400 سنة'));
    }
}

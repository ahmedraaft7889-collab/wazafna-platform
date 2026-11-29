<?php

namespace Tests\Unit;

use App\Support\Slugger;
use PHPUnit\Framework\TestCase;

class SluggerTest extends TestCase
{
    public function test_arabic_titles_become_short_english_slugs(): void
    {
        $this->assertSame('teacher-arabic-islamic-riyadh-kg',
            Slugger::make('وظيفة معلمة عربي ودين في الرياض للكيجي بمدرسة عالمية حي الخليج (ضروري)'));
        $this->assertSame('accountant-jeddah', Slugger::make('مطلوب محاسب في جدة'));
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', Slugger::make('وظيفة غريبة جدًا بمسمى نادر'));
        $this->assertSame('job', Slugger::make('!!!'));
    }

    public function test_salary_part_is_dropped(): void
    {
        $this->assertSame('accountant-riyadh', \App\Support\Slugger::make('مطلوب محاسب في الرياض براتب 7000 ريال'));
    }
}

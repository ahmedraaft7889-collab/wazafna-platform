<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** أماكن إعلانات زيادة. بتتعمل مقفولة، وأحمد بيفعّلها من /admin/ads */
return new class extends Migration
{
    public const SLOTS = [
        ['home_side_1', 'الرئيسية: الشريط الجانبي (فوق)', 280],
        ['home_side_2', 'الرئيسية: الشريط الجانبي (تحت)', 600],
        ['home_list', 'الرئيسية: بين الوظايف (كل 3 وظايف)', 250],
        ['home_bottom', 'الرئيسية: قبل الشركات', 250],
        ['jobs_side', 'قوائم الوظائف: تحت الفلاتر', 600],
        ['jobs_top', 'قوائم الوظائف: فوق النتايج', 120],
        ['blog_list', 'المقالات: بين المقالات', 250],
        ['blog_side', 'المقالات: آخر الصفحة', 250],
        ['post_middle', 'المقال: نص المقال', 250],
        ['post_bottom', 'المقال: آخر المقال', 250],
        ['company_side', 'صفحة الشركة: الشريط الجانبي', 600],
        ['job_bottom', 'صفحة الوظيفة: تحت الوصف', 250],
    ];

    public function up(): void
    {
        foreach (self::SLOTS as [$key, $name, $h]) {
            DB::table('ad_slots')->insertOrIgnore(['key' => $key, 'name' => $name, 'min_height' => $h, 'provider' => 'none', 'active' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('ad_slots')->where('key', 'list_inline')->update(['name' => 'قوائم الوظائف: بين الوظايف (كل 4 وظايف)']);
    }

    public function down(): void
    {
        DB::table('ad_slots')->whereIn('key', array_column(self::SLOTS, 0))->delete();
    }
};

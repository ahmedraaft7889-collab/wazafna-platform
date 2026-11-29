<?php

namespace Database\Seeders;

use App\Models\AdSlot;
use App\Models\Country;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // الدول بالترتيب: السعودية والخليج الأول، ومصر في المرحلة الرابعة (مقفولة لحد ما نفتحها)
        $countries = [
            ['SA', 'السعودية', 'saudi-arabia', 'SAR', true],
            ['AE', 'الإمارات', 'uae', 'AED', true],
            ['KW', 'الكويت', 'kuwait', 'KWD', true],
            ['QA', 'قطر', 'qatar', 'QAR', true],
            ['BH', 'البحرين', 'bahrain', 'BHD', true],
            ['OM', 'عُمان', 'oman', 'OMR', true],
            ['EG', 'مصر', 'egypt', 'EGP', false],
        ];
        foreach ($countries as $i => [$code, $name, $slug, $cur, $active]) {
            Country::updateOrCreate(['code' => $code], ['name' => $name, 'slug' => $slug, 'currency' => $cur, 'sort' => $i, 'active' => $active]);
        }

        // أسعار مبدئية بالريال، أحمد بيغيرها من اللوحة
        $plans = [
            ['مجانية', 'free', 0, 0, 2, 30, 0, ['وظيفتين في الشهر', 'ظهور 30 يوم', 'نشر تلقائي على السوشيال']],
            ['أساسية', 'basic', 199, 499, 15, 45, 1, ['15 وظيفة في الشهر', 'ظهور 45 يوم', 'وظيفة مميزة واحدة', 'نشر تلقائي على السوشيال', 'صفحة شركة موثّقة']],
            ['احترافية', 'pro', 499, 1199, 60, 60, 5, ['60 وظيفة في الشهر', 'ظهور 60 يوم', '5 وظائف مميزة', 'نشر تلقائي على السوشيال', 'تقارير المشاهدات']],
            ['مؤسسات', 'enterprise', 1299, 2999, 300, 90, 30, ['300 وظيفة في الشهر', 'ظهور 90 يوم', '30 وظيفة مميزة', 'نشر تلقائي على السوشيال', 'إعلان في الرئيسية', 'مدير حساب']],
        ];
        foreach ($plans as $i => [$name, $slug, $price, $egp, $limit, $days, $featured, $features]) {
            Plan::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'price' => $price, 'price_egp' => $egp, 'currency' => 'SAR', 'period' => 'month', 'job_limit' => $limit,
                'job_duration_days' => $days, 'featured_limit' => $featured, 'features' => $features, 'sort' => $i,
            ]);
        }

        // أماكن الإعلانات (مقفولة لحد ما تتفعل من اللوحة)
        $slots = [
            ['home_middle', 'الرئيسية: بعد أحدث الوظائف', 250],
            ['list_inline', 'قوائم الوظائف: بعد سادس وظيفة', 250],
            ['job_after_facts', 'صفحة الوظيفة: تحت زرار التقديم', 280],
            ['job_sidebar', 'صفحة الوظيفة: الشريط الجانبي', 600],
            ['post_top', 'المقال: أول المقال', 250],
            ['post_sidebar', 'المقال: الشريط الجانبي', 600],
        ];
        foreach ($slots as [$key, $name, $h]) {
            AdSlot::firstOrCreate(['key' => $key], ['name' => $name, 'min_height' => $h]);
        }
    }
}

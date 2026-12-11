<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * يحوّل العناوين العربية لروابط إنجليزية قصيرة.
 * القاموس بيغطي أشهر كلمات الوظائف والمدن، والباقي بيتحول حروف لاتينية.
 */
class Slugger
{
    /** كلمات بتتشال من الرابط لأنها مالهاش لازمة */
    private const STOP = ['وظيفة', 'وظائف', 'وظايف', 'مطلوب', 'مطلوبة', 'في', 'فى', 'ب', 'بمدينة', 'مدينة',
        'لدى', 'لدي', 'لشركة', 'شركة', 'من', 'على', 'الى', 'إلى', 'و', 'عن', 'مع', 'ضروري', 'عاجل', 'للعمل', 'حي'];

    private const DICT = [
        // مدن ودول
        'السعودية' => 'saudi-arabia', 'الرياض' => 'riyadh', 'جدة' => 'jeddah', 'جده' => 'jeddah', 'مكة' => 'makkah',
        'المدينة' => 'madinah', 'الدمام' => 'dammam', 'الخبر' => 'khobar', 'الظهران' => 'dhahran', 'الجبيل' => 'jubail',
        'الطائف' => 'taif', 'تبوك' => 'tabuk', 'ابها' => 'abha', 'أبها' => 'abha', 'القصيم' => 'qassim', 'بريدة' => 'buraydah',
        'حائل' => 'hail', 'جازان' => 'jazan', 'نجران' => 'najran', 'الاحساء' => 'al-ahsa', 'الأحساء' => 'al-ahsa',
        'ينبع' => 'yanbu', 'خميس' => 'khamis', 'مشيط' => 'mushait', 'نيوم' => 'neom',
        'الإمارات' => 'uae', 'الامارات' => 'uae', 'دبي' => 'dubai', 'أبوظبي' => 'abu-dhabi', 'ابوظبي' => 'abu-dhabi',
        'الشارقة' => 'sharjah', 'عجمان' => 'ajman', 'العين' => 'al-ain', 'الكويت' => 'kuwait', 'قطر' => 'qatar',
        'الدوحة' => 'doha', 'البحرين' => 'bahrain', 'المنامة' => 'manama', 'عمان' => 'oman', 'عُمان' => 'oman',
        'مسقط' => 'muscat', 'مصر' => 'egypt', 'القاهرة' => 'cairo', 'الإسكندرية' => 'alexandria', 'الاسكندرية' => 'alexandria',
        'الخليج' => 'gulf',
        // وظائف شائعة
        'معلم' => 'teacher', 'معلمة' => 'teacher', 'معلمات' => 'teachers', 'معلمين' => 'teachers', 'مدرس' => 'teacher', 'مدرسة' => 'school',
        'مدارس' => 'schools', 'عالمية' => 'international', 'عربي' => 'arabic', 'العربية' => 'arabic', 'انجليزي' => 'english',
        'إنجليزي' => 'english', 'رياضيات' => 'math', 'دين' => 'islamic', 'علوم' => 'science', 'صف' => 'grade', 'أول' => 'first',
        'محاسب' => 'accountant', 'محاسبة' => 'accountant', 'مهندس' => 'engineer', 'مهندسة' => 'engineer', 'ممرض' => 'nurse',
        'ممرضة' => 'nurse', 'ممرضات' => 'nurses', 'طبيب' => 'doctor', 'طبيبة' => 'doctor', 'صيدلي' => 'pharmacist',
        'سائق' => 'driver', 'سائقين' => 'drivers', 'مندوب' => 'representative', 'مبيعات' => 'sales', 'مدير' => 'manager',
        'مديرة' => 'manager', 'سكرتير' => 'secretary', 'سكرتيرة' => 'secretary', 'استقبال' => 'receptionist',
        'موظف' => 'employee', 'موظفة' => 'employee', 'موظفين' => 'employees', 'خدمة' => 'service', 'عملاء' => 'customer',
        'فني' => 'technician', 'كهربائي' => 'electrician', 'مبرمج' => 'developer', 'مصمم' => 'designer', 'مسوق' => 'marketer',
        'تسويق' => 'marketing', 'حارس' => 'guard', 'أمن' => 'security', 'امن' => 'security', 'طباخ' => 'chef', 'شيف' => 'chef',
        'نادل' => 'waiter', 'كاشير' => 'cashier', 'باريستا' => 'barista', 'عامل' => 'worker', 'عمال' => 'workers',
        'مشرف' => 'supervisor', 'مشرفة' => 'supervisor', 'إداري' => 'admin', 'اداري' => 'admin', 'إدارية' => 'admin',
        'موارد' => 'hr', 'بشرية' => '', 'تعليم' => 'education', 'التعليم' => 'education', 'صحي' => 'health', 'طبي' => 'medical',
        'للسعوديين' => 'saudis', 'للسعوديات' => 'saudi-women', 'للنساء' => 'women', 'نسائية' => 'women', 'رجال' => 'men',
        'روضة' => 'kindergarten', 'حضانة' => 'nursery', 'كيجي' => 'kg', 'مستشفى' => 'hospital', 'عيادة' => 'clinic',
        'مطعم' => 'restaurant', 'فندق' => 'hotel', 'بنك' => 'bank', 'جامعة' => 'university',
    ];

    private const LETTERS = [
        'ا' => 'a', 'أ' => 'a', 'إ' => 'e', 'آ' => 'a', 'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'j', 'ح' => 'h',
        'خ' => 'kh', 'د' => 'd', 'ذ' => 'th', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd',
        'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'q', 'ك' => 'k', 'ل' => 'l', 'م' => 'm',
        'ن' => 'n', 'ه' => 'h', 'ة' => 'a', 'و' => 'w', 'ي' => 'y', 'ى' => 'a', 'ئ' => 'e', 'ؤ' => 'o', 'ء' => '',
    ];

    public static function make(string $text, int $maxWords = 5): string
    {
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);     // تشكيل وتطويل
        $text = preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $text);
        $words = preg_split('/\s+/u', trim($text)) ?: [];

        $out = [];
        foreach ($words as $w) {
            // الراتب وما بعده مش جزء من اسم الوظيفة ("محاسب في الرياض براتب 7000 ريال")
            if (in_array($w, ['براتب', 'راتب', 'الراتب', 'بمرتب', 'مرتب', 'برواتب', 'رواتب'], true)) break;
            if ($w === '' || in_array($w, self::STOP, true) || preg_match('/^[0-9٠-٩]+$/u', $w)
                || in_array($w, ['ريال', 'درهم', 'دينار', 'جنيه', 'شهريا', 'عاجل', 'فورا', 'فوري'], true)) continue;
            $mapped = self::word($w);
            if ($mapped === '') continue;
            foreach (explode('-', $mapped) as $part) {
                if ($part !== '' && ! in_array($part, $out, true)) $out[] = $part;
            }
            if (count($out) >= $maxWords) break;
        }

        $slug = Str::slug(implode('-', array_slice($out, 0, $maxWords)));
        return $slug !== '' ? $slug : 'job';
    }

    /**
     * رابط وظيفة: لو فيه وظيفة تانية لنفس الشركة بنفس الرابط المختصر (نفس المسمى)، بنضيف تمييز
     * (شهر وسنة النشر، وبعدها رقم) علشان مايبقاش فيه صفحات بنفس الرابط في السايت ماب.
     */
    public static function forJob(string $title, ?int $companyId, ?int $exceptId = null, $date = null, ?string $base = null): string
    {
        $base = $base !== null && $base !== '' ? $base : self::make($title);
        $taken = fn (string $slug) => \App\Models\JobListing::query()
            ->where('slug', $slug)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereNull('company_id'))
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
        if (! $taken($base)) return $base;

        $d = $date ? \Illuminate\Support\Carbon::parse($date) : now();
        $dated = $base.'-'.strtolower($d->locale('en')->format('M-Y'));
        if (! $taken($dated)) return $dated;
        for ($i = 2; $i < 100; $i++) {
            if (! $taken($dated.'-'.$i)) return $dated.'-'.$i;
        }

        return $dated.'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4));
    }

    private static function word(string $w): string
    {
        if (isset(self::DICT[$w])) return self::DICT[$w];
        // جرّب من غير "ال" أو "ب" أو "ل" أو "و" في الأول
        foreach (['ال', 'بال', 'لل', 'وال', 'ب', 'ل', 'و'] as $prefix) {
            if (str_starts_with($w, $prefix) && mb_strlen($w) > mb_strlen($prefix) + 2) {
                $rest = mb_substr($w, mb_strlen($prefix));
                if (isset(self::DICT[$rest])) return self::DICT[$rest];
                if (isset(self::DICT['ال' . $rest])) return self::DICT['ال' . $rest];
            }
        }
        if (preg_match('/^[a-z0-9]+$/i', $w)) return strtolower($w);
        $latin = strtr($w, self::LETTERS);
        $latin = preg_replace('/[^a-z0-9]/i', '', $latin);
        return strtolower($latin);
    }

    /** لو الرابط متاخد: نزود -2، -3 ... */
    public static function unique(string $model, string $slug, ?int $ignoreId = null): string
    {
        $slug = $slug !== '' ? $slug : 'page';
        $base = $slug;
        for ($i = 2; $model::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}

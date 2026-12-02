<?php

namespace App\Support;

/**
 * توسيع البحث العربي: يوحّد الهمزات والتاء المربوطة والياء، ويضيف مرادفات المسميات الوظيفية الشائعة
 * في السعودية والخليج ومصر، عشان الباحث يلاقي الوظيفة حتى لو كتب "محاسبه" أو "مطور" أو "HR".
 */
class ArabicSearch
{
    /** مجموعات المرادفات الشائعة (كل مجموعة بتوسّع البحث لباقي الكلمات فيها) */
    private const SYNONYMS = [
        ['مبرمج', 'مطور', 'برمجة', 'تطوير', 'developer', 'software'],
        ['محاسب', 'محاسبة', 'مالية', 'مدقق', 'تدقيق'],
        ['مهندس', 'هندسة'],
        ['معلم', 'معلمة', 'مدرس', 'مدرسة', 'تعليم'],
        ['مبيعات', 'تسويق', 'مندوب', 'sales'],
        ['موارد بشرية', 'hr', 'اتش ار'],
        ['خدمة عملاء', 'كول سنتر', 'دعم فني'],
        ['طبيب', 'طبيبة', 'دكتور', 'دكتورة', 'طب'],
        ['صيدلي', 'صيدلة', 'صيدلاني'],
        ['سائق', 'سواق', 'توصيل'],
        ['عن بعد', 'ريموت', 'remote', 'من المنزل'],
        ['حديثي التخرج', 'بدون خبرة', 'تدريب', 'متدرب'],
    ];

    /**
     * يرجّع قائمة بصيغ البحث الممكنة (بحد أقصى 12 صيغة) لتسريع الاستعلام على MySQL وSQLite.
     *
     * @return array<int, string>
     */
    public static function variants(string $query): array
    {
        $clean = trim((string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\s]+/u', ' ', $query));
        if ($clean === '') {
            return [];
        }

        $list = [$clean];
        $normalized = self::normalize($clean);
        $list[] = $normalized;

        // بدائل الحروف الشائعة في العربي (أ/إ/آ/ا، ة/ه، ى/ي، وظايف/وظائف)
        foreach (self::spellingVariants($clean) as $v) {
            $list[] = $v;
        }
        foreach (self::spellingVariants($normalized) as $v) {
            $list[] = $v;
        }

        // مرادفات المسميات الوظيفية
        $lower = mb_strtolower($normalized);
        foreach (self::SYNONYMS as $group) {
            $matched = false;
            foreach ($group as $term) {
                if (str_contains($lower, self::normalize($term))) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                foreach ($group as $term) {
                    $list[] = $term;
                }
            }
        }

        return array_values(array_slice(array_unique(array_filter($list)), 0, 12));
    }

    public static function normalize(string $text): string
    {
        $text = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text);

        return strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا',
            'ة' => 'ه', 'ى' => 'ي',
            'وظايف' => 'وظائف',
        ]);
    }

    /** @return array<int, string> */
    private static function spellingVariants(string $text): array
    {
        $out = [];
        // التاء المربوطة <-> الهاء
        if (str_contains($text, 'ه')) {
            $out[] = (string) preg_replace('/ه(\s|$)/u', 'ة$1', $text);
        }
        if (str_contains($text, 'ة')) {
            $out[] = str_replace('ة', 'ه', $text);
        }
        // الألف الممدودة/المهموزة <-> الألف العادية
        if (str_contains($text, 'ا')) {
            $out[] = (string) preg_replace('/(^|\s)ا/u', '$1أ', $text);
            $out[] = (string) preg_replace('/(^|\s)ا/u', '$1إ', $text);
        }
        // الياء <-> الألف اللينة في الآخر
        if (str_contains($text, 'ي')) {
            $out[] = (string) preg_replace('/ي(\s|$)/u', 'ى$1', $text);
        }
        if (str_contains($text, 'ى')) {
            $out[] = str_replace('ى', 'ي', $text);
        }

        return $out;
    }
}

<?php

namespace App\Support;

/** إحداثيات المدن والدول لخريطة الزوار (الداتا في geo-data.php من tools/build-geo.cjs) */
class Geo
{
    private static ?array $data = null;

    /** أسماء جوجل اللي بتختلف عن GeoNames */
    private const ALIASES = [
        'SA|khobar' => 'SA|khubar', 'SA|hofuf' => 'SA|hufuf', 'SA|buraydah' => 'SA|buraydah', 'SA|jazan' => 'SA|jizan',
        'SA|hail' => 'SA|hail', 'SA|alkharj' => 'SA|kharj', 'SA|makkah' => 'SA|mecca', 'SA|madinah' => 'SA|medina',
        'SA|almadinahalmunawwarah' => 'SA|medina', 'SA|dhahran' => 'SA|dhahran', 'SA|jubail' => 'SA|jubayl',
        'SA|qatif' => 'SA|qatif', 'SA|unaizah' => 'SA|unayzah', 'EG|6thofoctobercity' => 'EG|sittaoctober',
        'EG|giza' => 'EG|giza', 'KW|kuwaitcity' => 'KW|kuwaitcity', 'AE|dubai' => 'AE|dubai',
    ];

    /** أسماء عربي لأشهر المدن */
    private const AR = [
        'riyadh' => 'الرياض', 'jeddah' => 'جدة', 'mecca' => 'مكة', 'makkah' => 'مكة', 'medina' => 'المدينة', 'dammam' => 'الدمام',
        'khobar' => 'الخبر', 'dhahran' => 'الظهران', 'jubail' => 'الجبيل', 'hofuf' => 'الهفوف', 'taif' => 'الطائف', 'tabuk' => 'تبوك',
        'abha' => 'أبها', 'khamismushait' => 'خميس مشيط', 'buraydah' => 'بريدة', 'hail' => 'حائل', 'jazan' => 'جازان', 'najran' => 'نجران',
        'yanbu' => 'ينبع', 'kharj' => 'الخرج', 'qatif' => 'القطيف', 'unaizah' => 'عنيزة', 'arar' => 'عرعر', 'sakaka' => 'سكاكا',
        'cairo' => 'القاهرة', 'giza' => 'الجيزة', 'alexandria' => 'الإسكندرية', 'mansoura' => 'المنصورة', 'tanta' => 'طنطا',
        'zagazig' => 'الزقازيق', 'asyut' => 'أسيوط', 'sohag' => 'سوهاج', 'minya' => 'المنيا', 'ismailia' => 'الإسماعيلية', 'suez' => 'السويس',
        'portsaid' => 'بورسعيد', 'luxor' => 'الأقصر', 'aswan' => 'أسوان', 'hurghada' => 'الغردقة', 'faiyum' => 'الفيوم', 'damanhur' => 'دمنهور',
        'dubai' => 'دبي', 'abudhabi' => 'أبوظبي', 'sharjah' => 'الشارقة', 'ajman' => 'عجمان', 'alain' => 'العين', 'kuwaitcity' => 'الكويت',
        'doha' => 'الدوحة', 'manama' => 'المنامة', 'muscat' => 'مسقط', 'amman' => 'عمّان', 'baghdad' => 'بغداد', 'beirut' => 'بيروت',
        'khartoum' => 'الخرطوم', 'casablanca' => 'الدار البيضاء', 'algiers' => 'الجزائر', 'tunis' => 'تونس', 'sanaa' => 'صنعاء',
    ];

    private static function data(): array
    {
        return self::$data ??= require __DIR__.'/geo-data.php';
    }

    public static function norm(string $s): string
    {
        $s = strtolower(\Illuminate\Support\Str::ascii($s));
        $s = preg_replace('/^(al|el|ad|ar|as|at|az|ash)[\s-]+/', '', $s);

        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    /** [lat, lon, exact?] للمدينة، أو مركز الدولة لو المدينة مش معروفة. null لو مفيش خالص */
    public static function locate(string $city, string $country): ?array
    {
        $country = strtoupper(trim($country));
        $key = $country.'|'.self::norm($city);
        if ($city !== '' && $city !== '(not set)') {
            $hit = self::data()['cities'][$key] ?? self::data()['cities'][self::ALIASES[$key] ?? ''] ?? null;
            if ($hit) return [...$hit, true];
        }
        $c = self::data()['countries'][$country] ?? null;

        return $c ? [$c[0], $c[1], false] : null;
    }

    public static function cityName(string $city): string
    {
        return self::AR[self::norm($city)] ?? ($city === '(not set)' ? '' : $city);
    }

    public static function countryName(string $code, ?string $fallback = null): string
    {
        return self::data()['countries'][strtoupper($code)][2] ?? GoogleLabels::country($code, $fallback);
    }

    /** صفوف GA (city, countryId, users) ← نقط الخريطة */
    public static function points(array $rows): array
    {
        $pts = [];
        foreach ($rows as $r) {
            [$city, $cc] = [$r['d'][0] ?? '', $r['d'][1] ?? ''];
            $n = (int) ($r['m'][0] ?? 0);
            if ($n < 1 || ! ($loc = self::locate($city, $cc))) continue;
            $k = $loc[2] ? $cc.'|'.$city : $cc.'|*';
            $pts[$k] ??= ['lat' => $loc[0], 'lon' => $loc[1], 'city' => $loc[2] ? self::cityName($city) : '', 'cc' => $cc, 'country' => self::countryName($cc), 'n' => 0];
            $pts[$k]['n'] += $n;
        }
        usort($pts, fn ($a, $b) => $b['n'] <=> $a['n']);

        return array_values($pts);
    }
}

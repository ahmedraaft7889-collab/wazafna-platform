<?php

namespace App\Support;

/**
 * إحداثيات المدن والدول لخريطة الزوار.
 * الدول من geo-data.php، والمدن من جدول geo_places (GeoNames)، واللي مش موجود بندوّر عليه
 * في OpenStreetMap وقت المزامنة بس، والنتيجة بتتحفظ (حتى لو مالقيناهاش، عشان مانسألش كل شوية).
 */
class Geo
{
    private static ?array $data = null;

    /** أسماء جوجل اللي بتختلف عن GeoNames */
    private const ALIASES = [
        'SA|khobar' => 'SA|khubar', 'SA|hofuf' => 'SA|hufuf', 'SA|buraydah' => 'SA|buraydah', 'SA|jazan' => 'SA|jizan',
        'SA|hail' => 'SA|hail', 'SA|alkharj' => 'SA|kharj', 'SA|makkah' => 'SA|mecca', 'SA|madinah' => 'SA|medina',
        'SA|almadinahalmunawwarah' => 'SA|medina', 'SA|dhahran' => 'SA|dhahran', 'SA|jubail' => 'SA|jubayl',
        'SA|qatif' => 'SA|qatif', 'SA|unaizah' => 'SA|unayzah', 'EG|6thofoctobercity' => 'EG|sittaoctober',
        'SA|buraidah' => 'SA|buraydah', 'SA|sakaka' => 'SA|sakakah', 'EG|mansoura' => 'EG|mansurah',
        'EG|faiyum' => 'EG|fayyum', 'EG|fayoum' => 'EG|fayyum', 'EG|benisuef' => 'EG|banisuwayf', 'EG|qena' => 'EG|qina',
        'EG|shibinelkom' => 'EG|shibinalkawm', 'EG|kafrelsheikh' => 'EG|kafrashshaykh', 'EG|bilbeis' => 'EG|bilbays',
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

    /** @var array<string, array|false> */
    private static array $memo = [];

    private static function place(string $key): ?array
    {
        if (! array_key_exists($key, self::$memo)) {
            $r = \Illuminate\Support\Facades\DB::table('geo_places')->where('key', $key)->first();
            self::$memo[$key] = $r && $r->lat !== null ? [(float) $r->lat, (float) $r->lon] : false;
        }

        return self::$memo[$key] ?: null;
    }

    /**
     * المدن اللي جوجل عارفها واحنا لأ: بنسأل عنها OpenStreetMap (Nominatim) واحدة كل ثانية،
     * لحد $max مدينة في المرة. اللي مالقيناهاش بنستناها 30 يوم قبل ما نسأل تاني.
     */
    public static function resolveMissing(array $rows, int $max = 15): int
    {
        $found = 0;
        foreach ($rows as $r) {
            [$city, $cc] = [trim($r['d'][0] ?? ''), strtoupper(trim($r['d'][1] ?? ''))];
            if ($max <= 0) break;
            if ($city === '' || $city === '(not set)' || strlen($cc) !== 2 || self::locate($city, $cc)[2] ?? false) continue;
            $key = $cc.'|'.self::norm($city);
            if (strlen($key) > 80) continue;
            $old = \Illuminate\Support\Facades\DB::table('geo_places')->where('key', $key)->first();
            if ($old && $old->lat === null && $old->updated_at > now()->subDays(30)) continue;

            $max--;
            $hit = null;
            try {
                $res = \Illuminate\Support\Facades\Http::withHeaders(['User-Agent' => 'WazafnaAdminMap/1.0 (+https://wazafna.com)'])
                    ->timeout(8)->get('https://nominatim.openstreetmap.org/search', [
                        'city' => $city, 'countrycodes' => strtolower($cc), 'format' => 'jsonv2', 'limit' => 1,
                    ]);
                $hit = $res->successful() ? ($res->json()[0] ?? null) : false;
                if (! $res->successful()) $hit = false;
                if ($hit === null) {  // ساعات جوجل بيسمّي المنطقة مش المدينة
                    $res = \Illuminate\Support\Facades\Http::withHeaders(['User-Agent' => 'WazafnaAdminMap/1.0 (+https://wazafna.com)'])
                        ->timeout(8)->get('https://nominatim.openstreetmap.org/search', ['q' => $city, 'countrycodes' => strtolower($cc), 'format' => 'jsonv2', 'limit' => 1]);
                    $hit = $res->successful() ? ($res->json()[0] ?? null) : false;
                }
            } catch (\Throwable) {
                $hit = false;
            }
            if ($hit === false) break;   // الخدمة مش متاحة دلوقتي: نجرّب المرة الجاية من غير ما نسجّل "مالقيناش"
            \Illuminate\Support\Facades\DB::table('geo_places')->updateOrInsert(['key' => $key], [
                'lat' => $hit ? round((float) $hit['lat'], 3) : null, 'lon' => $hit ? round((float) $hit['lon'], 3) : null,
                'src' => 'osm', 'updated_at' => now(),
            ]);
            unset(self::$memo[$key]);
            if ($hit) $found++;
            if ($max > 0 && ! app()->runningUnitTests()) usleep(1100000);  // سياسة Nominatim: طلب في الثانية
        }

        return $found;
    }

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
            $hit = self::place($key) ?? (isset(self::ALIASES[$key]) ? self::place(self::ALIASES[$key]) : null);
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

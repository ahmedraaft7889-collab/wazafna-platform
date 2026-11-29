<?php

namespace App\Http\Controllers;

use App\Models\AdSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * المتصفح بيبعت هنا بـ sendBeacon: k=مفتاح الأماكن اللي ظهرت (مفصولة بفاصلة)، t=i (ظهور) أو c (ضغطة).
 * بنعد بس الأماكن الشغالة فعلًا، والبوتات مابتوصلش هنا لأن السكربت بيشتغل بعد تفاعل حقيقي.
 */
class AdStatController extends Controller
{
    public function __invoke(Request $request)
    {
        $type = $request->input('t') === 'c' ? 'clicks' : 'impressions';
        $keys = array_slice(array_unique(explode(',', (string) $request->input('k'))), 0, 10);
        $day = now()->toDateString();

        foreach ($keys as $key) {
            $id = AdSlot::liveId($key);
            if (! $id) {
                continue;
            }
            DB::table('ad_stats')->insertOrIgnore(['ad_slot_id' => $id, 'day' => $day, 'impressions' => 0, 'clicks' => 0]);
            DB::table('ad_stats')->where('ad_slot_id', $id)->where('day', $day)->increment($type);
            if ($type === 'clicks') {
                break; // الضغطة على مكان واحد بس
            }
        }

        return response()->noContent();
    }
}

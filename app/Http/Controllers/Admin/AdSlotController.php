<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdSlotController extends Controller
{
    public function index()
    {
        $since = now()->subDays(29)->toDateString();
        $totals = DB::table('ad_stats')->where('day', '>=', $since)->groupBy('ad_slot_id')
            ->selectRaw('ad_slot_id, sum(impressions) as i, sum(clicks) as c')->get()->keyBy('ad_slot_id');

        return view('admin.ads.index', ['slots' => AdSlot::orderBy('id')->get(), 'totals' => $totals]);
    }

    /** تقرير المشاهدات والضغطات لكل مكان، يوم بيوم */
    public function report(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $slotId = $request->integer('slot') ?: null;
        $from = now()->subDays($days - 1)->startOfDay();

        $rows = DB::table('ad_stats')->where('day', '>=', $from->toDateString())
            ->when($slotId, fn ($q) => $q->where('ad_slot_id', $slotId))
            ->groupBy('day')->selectRaw('day, sum(impressions) as i, sum(clicks) as c')->get()
            ->keyBy(fn ($r) => substr((string) $r->day, 0, 10));
        // كل الأيام حتى اللي مفيهاش أرقام، عشان الرسم يبقى صح
        $series = collect(range(0, $days - 1))->map(function ($n) use ($from, $rows) {
            $d = $from->copy()->addDays($n)->toDateString();

            return ['day' => $d, 'i' => (int) ($rows[$d]->i ?? 0), 'c' => (int) ($rows[$d]->c ?? 0)];
        });

        $perSlot = DB::table('ad_stats')->where('day', '>=', $from->toDateString())->groupBy('ad_slot_id')
            ->selectRaw('ad_slot_id, sum(impressions) as i, sum(clicks) as c')->get()->keyBy('ad_slot_id');

        return view('admin.ads.report', [
            'days' => $days, 'slotId' => $slotId, 'series' => $series,
            'slots' => AdSlot::orderBy('id')->get(), 'perSlot' => $perSlot,
            'total' => ['i' => $series->sum('i'), 'c' => $series->sum('c')],
        ]);
    }

    public function edit(AdSlot $ad)
    {
        return view('admin.ads.edit', ['slot' => $ad]);
    }

    public function update(Request $request, AdSlot $ad)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'provider' => 'required|in:none,adsense,direct',
            'code' => 'nullable|string|max:20000',
            'image' => 'nullable|string|max:255', 'url' => 'nullable|url|max:255',
            'min_height' => 'required|integer|min:0|max:1200',
            'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        $ad->update($data + ['active' => $request->boolean('active')]);

        return redirect()->route('admin.ads.index')->with('ok', 'اتحفظ مكان الإعلان.');
    }
}

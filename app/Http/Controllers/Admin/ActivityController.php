<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\AdminVisit;
use App\Models\User;
use Illuminate\Http\Request;

/** سجل نشاط لوحة التحكم (للمدير بس، عرض من غير مسح) */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->integer('user') ?: null;
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day')) ? $request->query('day') : null;

        $visits = AdminVisit::query()
            ->when($user, fn ($q) => $q->where('user_id', $user))
            ->when($day, fn ($q) => $q->whereBetween('started_at', [
                \Carbon\Carbon::parse($day, 'Asia/Riyadh')->startOfDay()->utc(),
                \Carbon\Carbon::parse($day, 'Asia/Riyadh')->endOfDay()->utc(),
            ]))
            ->latest('started_at')->paginate(30)->withQueryString();

        return view('admin.activity.index', [
            'visits' => $visits,
            'live' => AdminVisit::whereNull('ended_at')->where('last_seen_at', '>', now()->subMinutes(2))->latest('last_seen_at')->get(),
            'recent' => AdminActivity::where('event', '!=', 'login_failed')->latest('id')->take(15)->get(),
            'failed' => AdminActivity::where('event', 'login_failed')->latest('id')->take(10)->get(),
            'team' => User::whereIn('role', ['admin', 'editor'])->orderBy('name')->get(['id', 'name']),
            'today' => AdminVisit::where('started_at', '>=', now('Asia/Riyadh')->startOfDay()->utc())->get(),
            'filter' => ['user' => $user, 'day' => $day],
        ]);
    }

    public function show(AdminVisit $visit)
    {
        return view('admin.activity.show', [
            'visit' => $visit,
            'actions' => $visit->activities()->orderBy('id')->get(),
        ]);
    }
}

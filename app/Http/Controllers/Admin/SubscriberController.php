<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;

/** المشتركين في التنبيهات والنشرة */
class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $subs = Subscriber::with(['category', 'location', 'country'])
            ->when($q !== '', fn ($w) => $w->where('email', 'like', "%{$q}%"))
            ->when($status === 'active', fn ($w) => $w->active())
            ->when($status === 'pending', fn ($w) => $w->whereNull('confirmed_at'))
            ->when($status === 'unsubscribed', fn ($w) => $w->whereNotNull('unsubscribed_at'))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.subscribers.index', [
            'subs' => $subs, 'q' => $q,
            'stats' => [
                'active' => Subscriber::active()->count(),
                'alerts' => Subscriber::active()->where('alerts', true)->count(),
                'newsletter' => Subscriber::active()->where('newsletter', true)->count(),
                'pending' => Subscriber::whereNull('confirmed_at')->count(),
                'week' => Subscriber::active()->where('confirmed_at', '>=', now()->subWeek())->count(),
            ],
            // أكتر المجالات والمدن اللي الناس بتطلبها: بتوري فين الطلب أعلى
            'topCategories' => Subscriber::active()->whereNotNull('category_id')->with('category')
                ->selectRaw('category_id, count(*) as n')->groupBy('category_id')->orderByDesc('n')->take(8)->get(),
            'topPlaces' => Subscriber::active()->whereNotNull('location_id')->with('location')
                ->selectRaw('location_id, count(*) as n')->groupBy('location_id')->orderByDesc('n')->take(8)->get(),
        ]);
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('ok', 'اتمسح المشترك.');
    }
}

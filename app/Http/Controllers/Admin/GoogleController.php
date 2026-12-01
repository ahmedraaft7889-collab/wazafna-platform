<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Google\GoogleApi;
use App\Services\Google\Reports;
use App\Support\Settings;
use Illuminate\Http\Request;

/** سيرش كونسول وأناليتكس جوه اللوحة. المدير بس. */
class GoogleController extends Controller
{
    public function searchConsole()
    {
        [$at, $error] = Reports::status('gsc');

        return view('admin.google.search-console', [
            'ready' => GoogleApi::configured(), 'at' => $at, 'error' => $error,
            'totals' => Reports::get('gsc.totals'), 'daily' => Reports::get('gsc.daily') ?? [],
            'queries' => Reports::get('gsc.queries') ?? [], 'pages' => Reports::get('gsc.pages') ?? [],
            'countries' => Reports::get('gsc.countries') ?? [], 'devices' => Reports::get('gsc.devices') ?? [],
            'site' => config('services.google.gsc_site'),
        ]);
    }

    public const PERIODS = ['today' => ['النهارده', 'عن إمبارح'], 'yesterday' => ['إمبارح', 'عن اليوم اللي قبله'], '7d' => ['آخر 7 أيام', 'عن الـ 7 أيام اللي قبلهم'], '28d' => ['آخر 28 يوم', 'عن الـ 28 يوم اللي قبلهم']];

    public function analytics(\Illuminate\Http\Request $request)
    {
        [$at, $error] = Reports::status('ga');
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : '28d';
        $totals = Reports::get('ga.totals');
        if ($period !== '28d') {
            $totals = (Reports::get('ga.periods') ?? [])[$period] ?? null;
            if (! $totals) $period = '28d';
            $totals ??= Reports::get('ga.totals');
        }

        return view('admin.google.analytics', [
            'ready' => GoogleApi::configured(), 'at' => $at, 'error' => $error,
            'totals' => $totals, 'period' => $period, 'periods' => self::PERIODS, 'daily' => Reports::get('ga.daily') ?? [],
            'sources' => Reports::get('ga.sources') ?? [], 'referrers' => Reports::get('ga.referrers') ?? [],
            'pages' => Reports::get('ga.pages') ?? [], 'countries' => Reports::get('ga.countries') ?? [],
            'devices' => Reports::get('ga.devices') ?? [], 'realtime' => Reports::realtime(),
            'cities' => Reports::get('ga.cities') ?? [],
            'ai' => Reports::get('ga.ai'),
        ]);
    }

    public function refresh()
    {
        abort_unless(GoogleApi::configured(), 422);
        $errors = Reports::sync();
        cache()->forget('google.realtime');

        return back()->with($errors ? 'err' : 'ok', $errors ? implode(' — ', $errors) : 'اتحدثت الأرقام من جوجل دلوقتي.');
    }

    public function edit()
    {
        $saved = Settings::has('google_key');

        return view('admin.google.settings', [
            'saved' => $saved,
            'email' => GoogleApi::email(),
            'site' => Settings::current('google_gsc_site'),
            'property' => Settings::current('google_ga4_property'),
            'gsc' => Reports::status('gsc'), 'ga' => Reports::status('ga'),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'key' => ['nullable', 'string', 'max:10000', function ($a, $v, $fail) {
                $k = json_decode($v, true);
                if (! is_array($k) || ($k['type'] ?? null) !== 'service_account' || empty($k['client_email']) || empty($k['private_key'])) {
                    $fail('ده مش ملف مفتاح حساب خدمة. انسخ محتوى ملف الـ JSON كله (بيبدأ بـ { وفيه "type": "service_account").');
                }
            }],
            'site' => 'required|string|max:190',
            'property' => 'required|regex:/^\d{5,15}$/',
        ], ['property.regex' => 'رقم الـ Property أرقام بس (مثلًا 558117515)، مش G-XXXX.'], ['site' => 'موقع سيرش كونسول', 'property' => 'رقم الـ Property']);

        if ($request->boolean('clear')) {
            Settings::put('google_key', null);
        } elseif (filled($request->input('key'))) {
            Settings::put('google_key', trim($request->input('key')));
        }
        Settings::put('google_gsc_site', trim($request->input('site')));
        Settings::put('google_ga4_property', trim($request->input('property')));

        if (! GoogleApi::configured()) {
            return back()->with('ok', 'اتحفظت الإعدادات.');
        }
        $errors = Reports::sync();
        cache()->forget('google.realtime');

        return back()->with($errors ? 'err' : 'ok', $errors
            ? 'اتحفظت، بس جوجل رجّع: '.implode(' — ', $errors)
            : 'اتربط بجوجل والأرقام اتسحبت. بعد كده بتتحدث لوحدها كل ساعة.');
    }
}

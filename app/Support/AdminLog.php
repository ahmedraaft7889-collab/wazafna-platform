<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\AdminVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** سجل نشاط لوحة التحكم: مين دخل، قعد قد إيه، وعمل إيه بالظبط */
class AdminLog
{
    public const SESSION_KEY = 'admin_visit_id';

    /** طلبات كتير ومالهاش معنى كحركة (التحليل اللايف والنبضة): بتمد الزيارة بس */
    public const SILENT = ['admin.activity.ping', 'admin.seo.analyze', 'admin.seo.slug'];

    private const RESOURCES = [
        'jobs' => ['وظيفة', 'الوظائف'], 'posts' => ['مقال', 'المقالات'], 'pages' => ['صفحة', 'الصفحات'],
        'companies' => ['شركة', 'الشركات'], 'subscribers' => ['مشترك', 'المشتركين'], 'newsletters' => ['نشرة', 'النشرات'],
        'redirects' => ['تحويل', 'التحويلات'], 'ads' => ['مكان إعلان', 'أماكن الإعلانات'], 'plans' => ['باقة', 'الباقات'],
        'users' => ['عضو فريق', 'الفريق'], 'terms' => ['تصنيف', 'التصنيفات'],
    ];

    private const ROUTES = [
        'admin.dashboard' => 'فتح الرئيسية',
        'admin.media.store' => 'رفع صورة',
        'admin.jobs.approve' => 'وافق على وظيفة',
        'admin.jobs.duplicate' => 'عمل نسخة من وظيفة',
        'admin.social.index' => 'فتح السوشيال',
        'admin.social.retry' => 'أعاد نشر بوست على السوشيال',
        'admin.social.whatsapp' => 'غيّر حالة بوست الواتساب',
        'admin.social.settings' => 'فتح إعدادات السوشيال',
        'admin.social.settings.update' => 'عدّل مفاتيح السوشيال',
        'admin.social.settings.check' => 'اختبر اتصال السوشيال',
        'admin.mail.settings' => 'فتح إعدادات الإيميل',
        'admin.mail.settings.update' => 'عدّل إعدادات الإيميل',
        'admin.mail.settings.test' => 'بعت إيميل تجريبي',
        'admin.newsletters.test' => 'بعت نشرة تجريبية',
        'admin.newsletters.send' => 'بدأ إرسال نشرة',
        'admin.newsletters.cancel' => 'وقف إرسال نشرة',
        'admin.ads.report' => 'فتح تقارير الإعلانات',
        'admin.billing.index' => 'فتح المدفوعات',
        'admin.billing.receipt' => 'فتح إيصال دفع',
        'admin.billing.review' => 'راجع دفعة',
        'admin.billing.refresh' => 'حدّث حالة دفعة',
        'admin.companies.plan' => 'غيّر باقة شركة',
        'admin.activity.index' => 'فتح سجل النشاط',
        'admin.activity.show' => 'فتح تفاصيل زيارة',
    ];

    /** بداية زيارة جديدة (بعد الدخول، أو لو الجلسة رجعت بعد سكون) */
    public static function start(Request $request, User $user, string $by = 'login'): AdminVisit
    {
        $visit = AdminVisit::create([
            'user_id' => $user->id, 'user_name' => $user->name, 'user_email' => $user->email,
            'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 290, ''),
            'started_by' => $by, 'started_at' => now(), 'last_seen_at' => now(),
        ]);
        $request->session()->put(self::SESSION_KEY, $visit->id);

        if ($by === 'login') {
            self::write($request, $visit, $user, ['event' => 'login', 'label' => 'سجّل دخول']);
        }

        return $visit;
    }

    /** الزيارة الحالية، أو زيارة جديدة لو مفيش أو عدّى عليها وقت سكون */
    public static function current(Request $request, User $user): AdminVisit
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $visit = $id ? AdminVisit::find($id) : null;

        if ($visit && $visit->user_id === $user->id && $visit->isOpen()) {
            return $visit;
        }
        if ($visit && $visit->ended_at === null) {
            // اتقفلت بالسكون: آخر نبضة هي النهاية
            $visit->forceFill(['ended_at' => $visit->last_seen_at, 'end_reason' => 'idle'])->save();
        }

        return self::start($request, $user, $visit ? 'resume' : 'remember');
    }

    public static function touch(AdminVisit $visit): void
    {
        AdminVisit::whereKey($visit->id)->update(['last_seen_at' => now()]);
    }

    public static function record(Request $request, $response): void
    {
        $user = $request->user();
        if (! $user) {
            return;
        }
        $visit = self::current($request, $user);
        $route = $request->route()?->getName();

        if (in_array($route, self::SILENT, true) || $request->headers->has('X-Admin-Live')) {
            self::touch($visit);

            return;
        }

        self::write($request, $visit, $user, [
            'label' => self::label($route, $request),
            'subject' => self::subject($request),
            'status' => $response?->getStatusCode(),
        ]);
    }

    public static function logout(Request $request): void
    {
        $user = $request->user();
        $id = $request->session()->get(self::SESSION_KEY);
        $visit = $id ? AdminVisit::find($id) : null;
        if ($user && $visit) {
            self::write($request, $visit, $user, ['event' => 'logout', 'label' => 'سجّل خروج']);
            $visit->forceFill(['ended_at' => now(), 'end_reason' => 'logout'])->save();
        }
    }

    public static function failedLogin(Request $request, string $email, string $why = 'إيميل أو باسورد غلط'): void
    {
        AdminActivity::create([
            'event' => 'login_failed', 'method' => 'POST', 'route' => 'admin.login.post', 'path' => 'admin/login',
            'label' => 'محاولة دخول فاشلة ('.$why.')', 'subject' => Str::limit($email, 190, ''),
            'ip' => $request->ip(), 'created_at' => now(),
        ]);
    }

    private static function write(Request $request, AdminVisit $visit, User $user, array $data): void
    {
        AdminActivity::create($data + [
            'visit_id' => $visit->id, 'user_id' => $user->id, 'user_name' => $user->name,
            'method' => $request->method(), 'route' => $request->route()?->getName(),
            'path' => Str::limit($request->path(), 290, ''), 'ip' => $request->ip(), 'created_at' => now(),
        ]);
        AdminVisit::whereKey($visit->id)->update(['last_seen_at' => now(), 'actions_count' => \DB::raw('actions_count + 1')]);
    }

    public static function label(?string $route, Request $request): string
    {
        if ($route && isset(self::ROUTES[$route])) {
            return self::ROUTES[$route];
        }
        if ($route && preg_match('/^admin\.([a-z-]+)\.([a-z]+)$/', $route, $m) && isset(self::RESOURCES[$m[1]])) {
            [$one, $many] = self::RESOURCES[$m[1]];
            $label = match ($m[2]) {
                'index' => "فتح قايمة {$many}",
                'create' => "فتح صفحة إضافة {$one}",
                'store' => "أضاف {$one}",
                'edit' => "فتح {$one} للتعديل",
                'update' => "عدّل {$one}",
                'destroy' => "مسح {$one}",
                default => null,
            };
            if ($label) {
                return $label;
            }
        }

        return $request->method().' /'.$request->path();
    }

    /** على إيه بالظبط: اسم العنصر من الرابط، أو من الفورم لو بيضيف جديد */
    public static function subject(Request $request): ?string
    {
        $parts = [];
        foreach ((array) $request->route()?->parameters() as $key => $value) {
            if ($value instanceof Model) {
                $name = $value->title ?? $value->name ?? $value->email ?? $value->from_path ?? $value->subject ?? null;
                $parts[] = ($name ? Str::limit(strip_tags((string) $name), 120) : '').' #'.$value->getKey();
            } elseif (is_scalar($value)) {
                $parts[] = $key === 'kind' ? (self::RESOURCES['terms'][1].': '.$value) : "#{$value}";
            }
        }
        if (! $parts && $request->isMethod('POST')) {
            $name = $request->input('title') ?? $request->input('name') ?? $request->input('email') ?? $request->input('from_path');
            if (is_string($name) && $name !== '') {
                $parts[] = Str::limit(strip_tags($name), 150);
            }
        }
        if ($request->isMethod('GET') && ($q = $request->query('q'))) {
            $parts[] = 'بحث: '.Str::limit((string) $q, 60);
        }

        return $parts ? Str::limit(trim(implode(' · ', $parts)), 195, '') : null;
    }
}

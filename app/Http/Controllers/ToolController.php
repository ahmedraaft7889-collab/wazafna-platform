<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\SalaryGuide;
use App\Support\Seo;
use Illuminate\Http\Request;

/** أدوات مجانية للباحثين عن عمل (منشئ السيرة الذاتية + حاسبة نهاية الخدمة) */
class ToolController extends Controller
{
    public function cvBuilder()
    {
        $crumbs = [['الرئيسية', url('/')], ['منشئ السيرة الذاتية مجانًا', route('tools.cv')]];
        $faq = [
            ['q' => 'هل منشئ السيرة الذاتية مجاني بالكامل؟', 'a' => 'نعم، الأداة مجانية 100% على وظفنا بدون تسجيل وبدون علامة مائية، وتقدر تحفظ السيرة الذاتية كملف PDF فورًا.'],
            ['q' => 'هل السيرة الذاتية متوافقة مع أنظمة تتبع المتقدمين (ATS)؟', 'a' => 'نعم، التصميم مرتب بعناوين واضحة وخط قياسي بدون جداول معقدة علشان أنظمة ATS تقرأ بياناتك بسهولة.'],
            ['q' => 'هل بياناتي بتتحفظ على السيرفر؟', 'a' => 'لا، كل بياناتك بتتعالج جوا متصفحك فقط ومش بتتبعت ولا بتتخزن على أي سيرفر.'],
        ];

        $app = [
            '@type' => 'WebApplication',
            'name' => 'منشئ السيرة الذاتية مجانًا (ATS)',
            'url' => route('tools.cv'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Windows, macOS, Linux, Android, iOS',
            'inLanguage' => 'ar',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'SAR'],
        ];

        return view('tools.cv-builder', [
            'crumbs' => $crumbs,
            'faq' => $faq,
            'fields' => Category::whereHas('jobs', fn ($q) => $q->open())->withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('jobs_count')->take(6)->get(),
            'schema' => Seo::graph(Seo::organization(), Seo::breadcrumbs($crumbs), $app, Seo::faq($faq) ?? []),
        ]);
    }

    public function endOfService()
    {
        $crumbs = [['الرئيسية', url('/')], ['حاسبة مكافأة نهاية الخدمة', route('tools.eos')]];
        $faq = [
            ['q' => 'كيف تُحسب مكافأة نهاية الخدمة في السعودية؟', 'a' => 'وفق نظام العمل السعودي (المادة 84): أجر نصف شهر عن كل سنة من السنوات الخمس الأولى، وأجر شهر كامل عن كل سنة تالية، مع حساب كسور السنة بنسبة المدة. وفي حالة الاستقالة (المادة 85): لا يستحق قبل سنتين، وثلث المكافأة من 2 إلى 5 سنوات، وثلثاها من 5 إلى 10 سنوات، والمكافأة كاملة بعد 10 سنوات.'],
            ['q' => 'كيف تُحسب مكافأة نهاية الخدمة في الإمارات؟', 'a' => 'وفق قانون العمل الإماراتي: أجر 21 يوم عن كل سنة من السنوات الخمس الأولى، وأجر 30 يوم عن كل سنة تالية على أساس الراتب الأساسي (بحد أقصى أجر سنتين).'],
            ['q' => 'كيف تُحسب مكافأة نهاية الخدمة في مصر؟', 'a' => 'وفق قانون العمل المصري عند إنهاء العقد أو بلوغ سن التقاعد: أجر نصف شهر عن كل سنة من السنوات الخمس الأولى، وأجر شهر كامل عن كل سنة تالية.'],
        ];

        $app = [
            '@type' => 'WebApplication',
            'name' => 'حاسبة مكافأة نهاية الخدمة (السعودية والإمارات ومصر)',
            'url' => route('tools.eos'),
            'applicationCategory' => 'FinanceApplication',
            'operatingSystem' => 'Windows, macOS, Linux, Android, iOS',
            'inLanguage' => 'ar',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'SAR'],
        ];

        return view('tools.end-of-service', [
            'crumbs' => $crumbs,
            'faq' => $faq,
            'schema' => Seo::graph(Seo::organization(), Seo::breadcrumbs($crumbs), $app, Seo::faq($faq) ?? []),
        ]);
    }

    public function salaries(Request $request)
    {
        $countries = SalaryGuide::countries();
        $code = strtoupper((string) $request->query('country', 'SA'));
        if (! isset($countries[$code])) {
            $code = array_key_first($countries) ?? 'SA';
        }
        $r = SalaryGuide::lookup((string) $request->query('q', ''), $code);
        $place = $countries[$code] ?? '';

        $crumbs = [['الرئيسية', url('/')], ['دليل الرواتب', route('tools.salaries')]];
        $faq = [
            ['q' => 'من أين تأتي أرقام دليل الرواتب؟', 'a' => 'من الرواتب المكتوبة في الوظائف المنشورة على وظفنا خلال آخر 12 شهر. نحوّل الراتب السنوي أو الأسبوعي أو بالساعة لراتب شهري تقريبي، ونحسب المتوسط والنطاق الشائع لكل وظيفة في كل دولة ومدينة، والأرقام تتحدث كل ساعة.'],
            ['q' => 'هل الراتب شامل البدلات؟', 'a' => 'الرقم هو الراتب المكتوب في إعلان الوظيفة. بعض الشركات تكتب الراتب الأساسي فقط وبعضها تكتب الإجمالي مع السكن والمواصلات، فاعتبر الرقم مؤشر تقريبي واسأل عن تفاصيل البدلات في المقابلة.'],
            ['q' => 'كيف أستخدم هذه الأرقام في التفاوض على الراتب؟', 'a' => 'اعرف النطاق الشائع لوظيفتك في مدينتك، واطلب رقم قريب من الحد الأعلى لو خبرتك أكثر من المطلوب. وقارن بين المدن والدول قبل قبول عرض انتقال.'],
        ];
        $app = [
            '@type' => 'WebApplication', 'name' => 'دليل الرواتب في الخليج ومصر', 'url' => route('tools.salaries'),
            'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Windows, macOS, Linux, Android, iOS', 'inLanguage' => 'ar',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'SAR'],
        ];
        $filtered = $request->hasAny(['q', 'country']);

        return view('tools.salaries', $r + [
            'countries' => $countries,
            'place' => $place,
            'suggest' => SalaryGuide::suggestions(),
            'faq' => $faq,
            'crumbs' => $crumbs,
            'noindex' => $filtered,
            'schema' => Seo::graph(Seo::organization(), Seo::breadcrumbs($crumbs), $app, Seo::faq($faq) ?? []),
        ]);
    }
}

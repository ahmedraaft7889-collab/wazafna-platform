<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterMail;
use App\Models\Country;
use App\Models\Newsletter;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** النشرة البريدية: كتابة، تجربة على إيميلك، وبعدين إرسال على دفعات من الـ cron */
class NewsletterController extends Controller
{
    public function index()
    {
        return view('admin.newsletters.index', [
            'items' => Newsletter::latest('id')->paginate(30),
            'audience' => Subscriber::active()->where('newsletter', true)->count(),
            'mailUsed' => \App\Support\MailBudget::used(),
            'mailLeft' => \App\Support\MailBudget::left(),
            'mailLimit' => \App\Support\MailBudget::limit(),
            'sendingCount' => Newsletter::where('status', 'sending')->count(),
        ]);
    }

    public function create()
    {
        return view('admin.newsletters.form', ['n' => new Newsletter(['include_jobs' => true]), 'countries' => $this->countries()]);
    }

    public function store(Request $request)
    {
        $n = Newsletter::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.newsletters.edit', $n)->with('ok', 'اتحفظت كمسودة. جرّبها على إيميلك قبل ما تبعتها.');
    }

    public function edit(Newsletter $newsletter)
    {
        return view('admin.newsletters.form', [
            'n' => $newsletter, 'countries' => $this->countries(), 'count' => $newsletter->audience()->count(),
        ]);
    }

    public function update(Request $request, Newsletter $newsletter)
    {
        abort_unless($newsletter->status === 'draft', 422, 'النشرة دي اتبعتت خلاص.');
        $newsletter->update($this->validated($request));

        return back()->with('ok', 'اتحفظت.');
    }

    /** نسخة تجربة على إيميل المدير */
    public function test(Request $request, Newsletter $newsletter)
    {
        $me = new Subscriber(['email' => $request->user()->email, 'token' => 'preview']);
        Mail::to($me->email)->send(new NewsletterMail($me, $newsletter, $newsletter->jobs()));

        return back()->with('ok', 'اتبعتت نسخة تجربة على '.$me->email.'.');
    }

    public function send(Newsletter $newsletter)
    {
        abort_unless($newsletter->status === 'draft', 422);
        $newsletter->update(['status' => 'sending', 'started_at' => now(), 'cursor_id' => 0, 'sent_count' => 0]);

        return back()->with('ok', 'بدأ الإرسال. هتتبعت على دفعات في حدود '.config('wazafna.mail_per_hour').' إيميل في الساعة.');
    }

    public function cancel(Newsletter $newsletter)
    {
        abort_unless($newsletter->status === 'sending', 422);
        $newsletter->update(['status' => 'sent', 'finished_at' => now()]);

        return back()->with('ok', 'وقفت الإرسال. اللي اتبعتلهم: '.$newsletter->sent_count.'.');
    }

    public function destroy(Newsletter $newsletter)
    {
        abort_unless($newsletter->status === 'draft', 422);
        $newsletter->delete();

        return redirect()->route('admin.newsletters.index')->with('ok', 'اتمسحت المسودة.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'subject' => 'required|string|max:150',
            'body' => 'required|string|max:50000',
            'country_id' => 'nullable|exists:countries,id',
        ], [], ['subject' => 'العنوان', 'body' => 'الرسالة']) + ['include_jobs' => $request->boolean('include_jobs')];
    }

    private function countries(): array
    {
        return Country::where('active', true)->orderBy('sort')->pluck('name', 'id')->all();
    }
}

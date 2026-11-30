@if(session('contact_ok'))
  <div class="sent" role="status"><div class="ok"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div><h3>وصلتنا رسالتك</h3><p>هنرد عليك على بريدك الإلكتروني خلال يوم عمل.</p><a class="btn" href="{{ url('/') }}">ارجع للرئيسية</a></div>
@else
<form class="cform" method="post" action="{{ route('contact.send') }}">
  @csrf
  <div><span class="wz-lbl" id="topic-l">بخصوص إيه</span>
    <div class="topics" role="radiogroup" aria-labelledby="topic-l">
      @foreach(['باحث عن عمل', 'صاحب عمل', 'إعلانات وشراكات', 'بلاغ عن وظيفة'] as $t)
        <label><input type="radio" name="topic" value="{{ $t }}" @checked(old('topic', 'باحث عن عمل') === $t)><span>{{ $t }}</span></label>
      @endforeach
    </div>
  </div>
  <div class="row2">
    <label>الاسم بالكامل<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="اسمك بالكامل">@error('name')<span class="err">{{ $message }}</span>@enderror</label>
    <label>البريد الإلكتروني<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com">@error('email')<span class="err">{{ $message }}</span>@enderror</label>
  </div>
  <label>رابط الوظيفة (لو بتبلّغ عن وظيفة)<input type="url" name="job_link" value="{{ old('job_link') }}" placeholder="https://">@error('job_link')<span class="err">{{ $message }}</span>@enderror</label>
  <label>الموضوع<input type="text" name="subject" value="{{ old('subject') }}" placeholder="مثلًا: مشكلة في التسجيل"></label>
  <label>رسالتك<textarea name="message" required minlength="10" maxlength="2000" placeholder="اكتب رسالتك بالتفصيل…">{{ old('message') }}</textarea>@error('message')<span class="err">{{ $message }}</span>@enderror</label>
  <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="sr">
  <button class="btn primary" type="submit">إرسال الرسالة</button>
</form>
@endif

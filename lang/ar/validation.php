<?php

// رسايل التحقق في لوحة التحكم بالعربي. أي قاعدة مش هنا بترجع للإنجليزي.
return [
    'required' => 'خانة :attribute مطلوبة.',
    'string' => 'خانة :attribute لازم تكون نص.',
    'integer' => 'خانة :attribute لازم تكون رقم صحيح.',
    'numeric' => 'خانة :attribute لازم تكون رقم.',
    'email' => 'اكتب إيميل صحيح في :attribute.',
    'url' => 'اكتب رابط كامل في :attribute يبدأ بـ https://',
    'date' => 'خانة :attribute لازم تكون تاريخ.',
    'after_or_equal' => ':attribute لازم يكون بعد أو يساوي :date.',
    'unique' => ':attribute ده مستخدم قبل كده، اختار غيره.',
    'exists' => 'القيمة المختارة في :attribute مش موجودة.',
    'in' => 'القيمة المختارة في :attribute مش مسموحة.',
    'not_in' => 'القيمة المختارة في :attribute مش مسموحة.',
    'regex' => 'شكل :attribute مش مظبوط.',
    'size' => ['string' => ':attribute لازم يكون :size حروف.'],
    'min' => ['numeric' => ':attribute لازم يكون :min على الأقل.', 'string' => ':attribute لازم يكون :min حروف على الأقل.'],
    'max' => ['numeric' => ':attribute لازم مايزيدش عن :max.', 'string' => ':attribute لازم مايزيدش عن :max حرف.'],
    'custom' => [
        'slug' => ['regex' => 'الرابط لازم يكون حروف إنجليزي صغيرة وأرقام وشرطة (-) بس.'],
    ],
    'attributes' => [
        'title' => 'العنوان', 'name' => 'الاسم', 'slug' => 'الرابط', 'email' => 'الإيميل', 'password' => 'الباسورد',
        'description' => 'الوصف', 'body' => 'المحتوى', 'excerpt' => 'المقدمة', 'cover' => 'الصورة البارزة',
        'company_id' => 'الشركة', 'category_id' => 'التخصص', 'location_id' => 'المدينة', 'country_id' => 'الدولة',
        'employment_type' => 'نوع الدوام', 'salary_min' => 'الراتب من', 'salary_max' => 'الراتب إلى',
        'salary_currency' => 'العملة', 'salary_period' => 'فترة الراتب', 'salary_text' => 'الراتب كتابة',
        'apply_url' => 'رابط التقديم', 'apply_email' => 'إيميل التقديم', 'apply_whatsapp' => 'واتساب التقديم',
        'status' => 'الحالة', 'published_at' => 'وقت النشر', 'expires_at' => 'تاريخ الانتهاء',
        'seo_title' => 'عنوان السيو', 'seo_description' => 'وصف السيو', 'focus_keyword' => 'الكلمة المفتاحية',
        'website' => 'الموقع', 'phone' => 'التليفون', 'logo' => 'اللوجو', 'about' => 'عن الشركة',
        'from_path' => 'الرابط القديم', 'to_path' => 'الرابط الجديد', 'code' => 'النوع',
        'price' => 'السعر', 'currency' => 'العملة', 'job_limit' => 'عدد الوظائف', 'job_duration_days' => 'مدة الظهور',
        'featured_limit' => 'الوظائف المميزة', 'min_height' => 'الارتفاع', 'starts_at' => 'البداية', 'ends_at' => 'النهاية',
        'role' => 'الصلاحية', 'intro' => 'النص التعريفي',
    ],
];

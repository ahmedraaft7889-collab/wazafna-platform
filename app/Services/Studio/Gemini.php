<?php

namespace App\Services\Studio;

use Illuminate\Support\Facades\Http;

/**
 * جيميناي لاستوديو البوستات: نص البوست، وخلفية للصورة من غير أي كلام
 * (الكلام العربي بيترسم فوقها في المتصفح عشان يطلع صح).
 */
class Gemini
{
    private const API = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public static function enabled(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /** @param array<string, mixed> $job */
    public static function copy(array $job, string $style): string
    {
        $styles = [
            'friendly' => 'ودود وقريب بالعامية المصرية الخفيفة',
            'pro' => 'احترافي بالعربية الفصحى المبسطة',
            'urgent' => 'حماسي ومستعجل يشجع على التقديم فورًا',
        ];
        $facts = collect([
            'المسمى' => $job['title'] ?? null, 'الشركة' => $job['company'] ?? null, 'المكان' => $job['place'] ?? null,
            'الدوام' => $job['type'] ?? null, 'الراتب' => $job['salary'] ?? null, 'التخصص' => $job['category'] ?? null,
            'المهام' => implode('؛ ', $job['tasks'] ?? []), 'المطلوب' => implode('؛ ', $job['reqs'] ?? []), 'المميزات' => implode('؛ ', $job['perks'] ?? []),
        ])->filter()->map(fn ($v, $k) => "$k: $v")->implode("\n");

        $prompt = "اكتب بوست فيسبوك تسويقي لإعلان وظيفة على موقع وظفنا (wazafna.com).\n"
            .'الأسلوب: '.($styles[$style] ?? $styles['friendly']).".\n"
            ."القواعد: ابدأ بسطر جذاب يشد الباحث عن عمل. استخدم المعلومات اللي تحت بس، وماتخترعش أي رقم أو ميزة أو شرط مش موجود. "
            ."اكتب نقط قصيرة بإيموجي مناسب. حط الرابط ده زي ما هو في آخر البوست مع جملة تدعو للتقديم المجاني: {$job['url']}\n"
            .'وبعده سطر هاشتاجات فيه: '.implode(' ', $job['tags'] ?? [])." وممكن تزود 2 مناسبين.\n"
            ."ماتكتبش أي مقدمة أو شرح، اكتب البوست بس، وفي حدود 120 كلمة.\n\nبيانات الوظيفة:\n".$facts;

        $res = Http::timeout(40)->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->post(self::API.config('services.gemini.text_model').':generateContent', [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['temperature' => 0.9],
            ])->throw();

        $text = trim(collect($res->json('candidates.0.content.parts', []))->pluck('text')->filter()->implode("\n"));
        if ($text === '') {
            throw new \RuntimeException('جيميناي مارجعش نص.');
        }

        return $text;
    }

    /**
     * خلفية من غير كلام، بترجع data URL.
     *
     * @param array<string, mixed> $job
     */
    public static function background(array $job, string $size): string
    {
        $scene = $job['category'] ? 'the '.$job['category'].' field (Arabic name given), e.g. its typical workplace and tools' : 'a modern professional workplace';
        $prompt = 'Create a premium, modern social-media background photo for a job advertisement in '.$scene
            .'. Job title (Arabic, for context only): '.$job['title'].'. Location: '.($job['place'] ?? 'Gulf region').'. '
            .'Style: cinematic, softly blurred depth of field, clean composition, deep navy and blue color grading (#0F244E, #105DC7), '
            .'calm empty negative space in the upper and middle areas for text overlay. Realistic, high quality. '
            .'ABSOLUTELY NO text, letters, numbers, words, logos, watermarks, signs or captions anywhere in the image. No faces looking at camera.';

        $res = Http::timeout(90)->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->post(self::API.config('services.gemini.image_model').':generateContent', [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseModalities' => ['IMAGE'], 'imageConfig' => ['aspectRatio' => $size === 'story' ? '9:16' : '1:1']],
            ])->throw();

        foreach ($res->json('candidates.0.content.parts', []) as $part) {
            $d = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if ($d && ! empty($d['data'])) {
                return 'data:'.($d['mimeType'] ?? $d['mime_type'] ?? 'image/png').';base64,'.$d['data'];
            }
        }
        throw new \RuntimeException('جيميناي مارجعش صورة.');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $guarded = [];
    protected $casts = ['last_hit_at' => 'datetime'];

    /** يوحّد المسار: يفك التشفير، يشيل / من الأول والآخر */
    public static function normalize(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?? $path;
        return trim(rawurldecode($path), '/');
    }

    public static function add(string $from, string $to, int $code = 301): self
    {
        $from = self::normalize($from);
        return self::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'code' => $code]);
    }

    /**
     * الرابط اتغير (slug اتعدل): 301 من القديم للجديد، ومن غير سلاسل أو لفّ.
     * - أي تحويل قديم كان رايح للرابط القديم يروح للجديد على طول
     * - لو الرابط الجديد كان متسجل كـ "من" في تحويل قديم، يتشال (وإلا الصفحة هتحوّل لنفسها)
     */
    public static function moved(string $oldUrl, string $newUrl): void
    {
        $old = self::normalize($oldUrl);
        $new = self::normalize($newUrl);
        if ($old === $new || $old === '') {
            return;
        }
        self::where('from_path', $new)->delete();
        self::where('to_path', '/'.$old)->orWhere('to_path', $old)->update(['to_path' => '/'.$new]);
        self::add($old, '/'.$new);
    }

    /** لو المسار ليه تحويل: رد 301 وعدّ الزيارة، غير كده null */
    public static function responseFor(string $path): ?\Illuminate\Http\RedirectResponse
    {
        $redirect = self::where('from_path', self::normalize($path))->first();
        if (! $redirect) {
            return null;
        }
        self::whereKey($redirect->id)->update(['hits' => $redirect->hits + 1, 'last_hit_at' => now()]);
        $to = str_starts_with($redirect->to_path, 'http') ? $redirect->to_path : url($redirect->to_path);

        return redirect()->to($to, $redirect->code);
    }
}

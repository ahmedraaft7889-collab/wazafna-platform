<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * تحويل الصور لـ WebP بـ GD (موجودة على الاستضافة المشتركة).
 * جودة 82 بتدّي حجم أقل بكتير من غير فرق واضح للعين، وبنصغّر العرض لو أكبر من اللازم.
 */
class ImageOptimizer
{
    public const QUALITY = 82;

    /** يحوّل ملف لـ WebP. بيرجّع false لو الصيغة مش مدعومة أو الناتج مش أصغر (إلا لو $force) */
    public static function toWebp(string $src, string $dest, int $maxWidth = 1600, bool $force = false): bool
    {
        $info = @getimagesize($src);
        if (! $info) return false;
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
            IMAGETYPE_PNG => @imagecreatefrompng($src),
            IMAGETYPE_WEBP => @imagecreatefromwebp($src),
            IMAGETYPE_GIF => @imagecreatefromgif($src),
            default => false,
        };
        if (! $img) return false;

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($src)['Orientation'] ?? 1);
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        if (! imageistruecolor($img)) imagepalettetotruecolor($img);
        imagealphablending($img, false);
        imagesavealpha($img, true);

        $w = imagesx($img);
        if ($w > $maxWidth) {
            $h = (int) round(imagesy($img) * $maxWidth / $w);
            $small = imagecreatetruecolor($maxWidth, $h);
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagecopyresampled($small, $img, 0, 0, 0, 0, $maxWidth, $h, $w, imagesy($img));
            imagedestroy($img);
            $img = $small;
        }

        $tmp = $dest.'.tmp';
        $ok = imagewebp($img, $tmp, self::QUALITY);
        imagedestroy($img);
        if (! $ok || ! is_file($tmp)) return false;
        if (! $force && filesize($tmp) >= filesize($src)) { @unlink($tmp); return false; }
        return rename($tmp, $dest);
    }

    /** يحفظ صورة مرفوعة في public/uploads/سنة/شهر كـ WebP ويرجّع رابطها */
    public static function storeUpload(UploadedFile $file, int $maxWidth = 1600): string
    {
        $dir = 'uploads/'.date('Y/m');
        @mkdir(public_path($dir), 0755, true);
        $name = (Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image').'-'.Str::lower(Str::random(6));
        $dest = public_path("$dir/$name.webp");

        // لو الصورة أعرض من اللازم لازم نصغّرها فبنحوّل إجباري، وإلا بناخد الـ WebP بس لو أصغر
        $tooWide = (@getimagesize($file->getRealPath())[0] ?? 0) > $maxWidth;
        if (self::toWebp($file->getRealPath(), $dest, $maxWidth, $tooWide)) {
            return "/$dir/$name.webp";
        }
        // صيغة GD مش بتفهمها، أو الأصل أخف أصلًا: نحفظها زي ما هي
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $file->move(public_path($dir), "$name.$ext");
        return "/$dir/$name.$ext";
    }
}

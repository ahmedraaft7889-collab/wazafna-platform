<?php

namespace App\Console\Commands;

use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * بيحوّل صور JPG/PNG المستخدمة في الموقع لـ WebP ويغيّر الروابط في قاعدة البيانات.
 * الأصل بيفضل مكانه (عشان أي رابط قديم من بره مايبوظش)، ومش بنبدّل لو الـ WebP مش أصغر.
 */
class OptimizeImages extends Command
{
    protected $signature = 'wazafna:optimize-images {--dry : يحسب بس من غير ما يغيّر حاجة} {--max=1600 : أقصى عرض}';

    protected $description = 'تحويل صور الموقع لـ WebP وتحديث الروابط';

    /** [جدول, عمود, نوع] النوع: path = الحقل رابط صورة، html = نص فيه صور */
    private const FIELDS = [
        ['posts', 'cover', 'path'], ['posts', 'body', 'html'],
        ['pages', 'body', 'html'],
        ['companies', 'logo', 'path'],
        ['job_listings', 'image', 'path'], ['job_listings', 'description', 'html'],
        ['ad_slots', 'image', 'path'],
    ];

    private const RX = '#/(?:wp-content/uploads|uploads)/[^"\'\s()<>?\#]+?\.(?:jpe?g|png)(?=$|["\'\s()<>?\#,])#iu';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry');
        $max = (int) $this->option('max');

        // 1) جمع الصور المستخدمة
        $refs = [];
        foreach (self::FIELDS as [$table, $col]) {
            DB::table($table)->whereNotNull($col)->where($col, 'like', '%uploads/%')
                ->orderBy('id')->select('id', $col)->chunk(200, function ($rows) use ($col, &$refs) {
                    foreach ($rows as $r) {
                        preg_match_all(self::RX, (string) $r->$col, $m);
                        foreach ($m[0] as $u) $refs[$u] = true;
                    }
                });
        }

        // 2) التحويل
        $map = [];
        $taken = [];
        $before = $after = 0;
        $skipped = 0;
        foreach (array_keys($refs) as $url) {
            $src = public_path(rawurldecode(ltrim($url, '/')));
            if (! is_file($src)) { $skipped++; continue; }
            $newUrl = preg_replace('#\.(jpe?g|png)$#i', '.webp', $url);
            if (isset($taken[$newUrl])) $newUrl = preg_replace('#\.(jpe?g|png)$#i', '-$1.webp', $url);
            $taken[$newUrl] = true;
            $dest = public_path(rawurldecode(ltrim($newUrl, '/')));
            $size = filesize($src);

            if (is_file($dest) && filemtime($dest) >= filemtime($src)) {
                $ok = true; // اتحوّلت قبل كده
            } elseif ($dry) {
                $ok = false;
            } else {
                $ok = ImageOptimizer::toWebp($src, $dest, $max);
            }
            $before += $size;
            if ($ok) {
                $after += filesize($dest);
                $map[$url] = $newUrl;
            } else {
                $after += $size;
            }
        }

        // 3) تحديث الروابط
        $rows = 0;
        if (! $dry && $map) {
            // الأطول الأول عشان foo-300x200.jpg مايتلخبطش مع foo.jpg
            uksort($map, fn ($a, $b) => strlen($b) <=> strlen($a));
            foreach (self::FIELDS as [$table, $col]) {
                DB::table($table)->whereNotNull($col)->where($col, 'like', '%uploads/%')
                    ->orderBy('id')->select('id', $col)->chunk(200, function ($list) use ($table, $col, $map, &$rows) {
                        foreach ($list as $r) {
                            $new = preg_replace_callback(self::RX, fn ($m) => $map[$m[0]] ?? $m[0], (string) $r->$col);
                            if ($new !== $r->$col) {
                                DB::table($table)->where('id', $r->id)->update([$col => $new]);
                                $rows++;
                            }
                        }
                    });
            }
            if (function_exists('cache')) cache()->flush();
        }

        $mb = fn ($b) => number_format($b / 1048576, 1).' MB';
        $this->info(sprintf('صور: %d، اتحوّلت: %d، مش موجودة: %d', count($refs), count($map), $skipped));
        $this->info(sprintf('الحجم: %s ← %s (وفّرنا %s)', $mb($before), $mb($after), $mb($before - $after)));
        if (! $dry) $this->info("سجلات اتعدّلت: $rows");

        return self::SUCCESS;
    }
}

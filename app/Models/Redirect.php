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
}

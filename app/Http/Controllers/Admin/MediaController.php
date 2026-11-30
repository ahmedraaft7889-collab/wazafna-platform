<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageOptimizer;
use Illuminate\Http\Request;

/** رفع صورة من اللوحة: بتتحول WebP لوحدها وبيرجع رابطها */
class MediaController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:jpg,jpeg,png,webp,gif|max:10240'], [], ['file' => 'الصورة']);
        $url = ImageOptimizer::storeUpload($request->file('file'), max(200, min(2400, (int) $request->input('max', 1600) ?: 1600)));

        return response()->json(['url' => $url, 'size' => filesize(public_path(ltrim($url, '/')))]);
    }
}

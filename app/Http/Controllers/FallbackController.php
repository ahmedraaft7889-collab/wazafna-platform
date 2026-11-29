<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Http\Request;

/**
 * أي رابط مالوش Route: صفحة ثابتة، أو تحويل 301 من رابط قديم، أو 404.
 */
class FallbackController extends Controller
{
    public function __invoke(Request $request)
    {
        $path = Redirect::normalize($request->getPathInfo());

        if ($page = Page::where('slug', $path)->where('status', 'published')->first()) {
            return response()->view('page', ['page' => $page]);
        }

        if ($redirect = Redirect::where('from_path', $path)->first()) {
            Redirect::whereKey($redirect->id)->update(['hits' => $redirect->hits + 1, 'last_hit_at' => now()]);
            $to = str_starts_with($redirect->to_path, 'http') ? $redirect->to_path : url($redirect->to_path);

            return redirect()->to($to, $redirect->code);
        }

        abort(404);
    }
}

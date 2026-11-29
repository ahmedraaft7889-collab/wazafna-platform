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

        if ($redirect = Redirect::responseFor($path)) {
            return $redirect;
        }

        abort(404);
    }
}

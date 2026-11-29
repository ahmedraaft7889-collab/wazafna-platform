<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use Illuminate\Http\Request;

class RedirectController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $redirects = Redirect::when($q !== '', fn ($w) => $w->where('from_path', 'like', "%{$q}%")->orWhere('to_path', 'like', "%{$q}%"))
            ->orderByDesc('hits')->latest('id')->paginate(50)->withQueryString();

        return view('admin.redirects.index', ['redirects' => $redirects, 'q' => $q, 'total' => Redirect::count()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_path' => 'required|string|max:700',
            'to_path' => 'required|string|max:700',
            'code' => 'required|in:301,302,410',
        ]);
        $to = str_starts_with($data['to_path'], 'http') && ! str_contains($data['to_path'], (string) parse_url(config('app.url'), PHP_URL_HOST))
            ? $data['to_path'] : '/'.Redirect::normalize($data['to_path']);
        abort_if(Redirect::normalize($data['from_path']) === trim($to, '/'), 422, 'التحويل لنفس الرابط.');
        Redirect::add($data['from_path'], $to, (int) $data['code']);

        return back()->with('ok', 'اتضاف التحويل.');
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();

        return back()->with('ok', 'اتمسح التحويل.');
    }
}

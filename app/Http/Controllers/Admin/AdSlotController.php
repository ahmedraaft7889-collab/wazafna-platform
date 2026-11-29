<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use Illuminate\Http\Request;

class AdSlotController extends Controller
{
    public function index()
    {
        return view('admin.ads.index', ['slots' => AdSlot::orderBy('id')->get()]);
    }

    public function edit(AdSlot $ad)
    {
        return view('admin.ads.edit', ['slot' => $ad]);
    }

    public function update(Request $request, AdSlot $ad)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'provider' => 'required|in:none,adsense,direct',
            'code' => 'nullable|string|max:20000',
            'image' => 'nullable|string|max:255', 'url' => 'nullable|url|max:255',
            'min_height' => 'required|integer|min:0|max:1200',
            'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        $ad->update($data + ['active' => $request->boolean('active')]);

        return redirect()->route('admin.ads.index')->with('ok', 'اتحفظ مكان الإعلان.');
    }
}

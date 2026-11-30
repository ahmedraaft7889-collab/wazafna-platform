<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** فريق لوحة التحكم: مديرين ومحررين */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::whereIn('role', ['admin', 'editor'])->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:10',
            'role' => 'required|in:admin,editor',
        ]);
        User::create(['email' => strtolower($data['email'])] + $data);

        return back()->with('ok', 'اتضاف للفريق.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);
        abort_if($user->is($request->user()), 422, 'ماينفعش تغيّر صلاحيتك بنفسك.');
        abort_if($user->isOwner(), 403, 'ده حساب صاحب الموقع، ماحدش يقدر يغيّر صلاحيته.');
        $user->update($data);

        return back()->with('ok', 'اتغيرت الصلاحية.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'ماينفعش تمسح حسابك.');
        abort_if($user->isOwner(), 403, 'ده حساب صاحب الموقع، ماحدش يقدر يشيله من الفريق.');
        $user->update(['role' => 'seeker']);

        return back()->with('ok', 'اتشال من الفريق.');
    }
}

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
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:10',
            'role' => 'required|in:admin,editor',
        ]);
        $data['email'] = strtolower(trim($data['email']));
        $existing = User::whereRaw('LOWER(email) = ?', [$data['email']])->first();
        if ($existing?->isStaff()) {
            return back()->withInput()->withErrors(['email' => 'الإيميل ده في الفريق بالفعل.']);
        }
        // لو صاحب الإيميل عنده حساب عادي على الموقع، بنرقّيه بدل ما نرفض الإيميل
        $existing ? $existing->update($data) : User::create($data);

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
        // بنمسح الحساب نفسه، علشان الإيميل يرجع متاح يتسجل بيه تاني
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return back()->with('ok', 'اتمسح من الفريق، والإيميل بقى متاح يتسجل بيه تاني.');
    }
}

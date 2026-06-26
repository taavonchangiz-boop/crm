<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) return redirect('/app');
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:191','password' => 'required|string']);
        $login = $this->normalizePhone($data['login']);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        if (Auth::attempt([$field => $login, 'password' => $data['password']], $request->boolean('remember'))) {
            if (! Auth::user()->is_active) { Auth::logout(); return back()->withErrors(['login' => 'حساب کاربری شما غیرفعال است.'])->onlyInput('login'); }
            $request->session()->regenerate(); return redirect()->intended('/app');
        }
        return back()->withErrors(['login' => 'موبایل/ایمیل یا رمز عبور نادرست است.'])->onlyInput('login');
    }

    public function forgotForm(){ return view('auth.forgot'); }

    public function sendResetCode(Request $request)
    {
        $data = $request->validate(['login'=>'required|string|max:191']);
        $login = $this->normalizePhone($data['login']);
        $user = User::where('email',$data['login'])->orWhere('phone',$login)->first();
        if (! $user) return back()->withErrors(['login'=>'کاربری با این مشخصات پیدا نشد.'])->onlyInput('login');
        $code = (string) random_int(100000, 999999);
        Cache::put('admin_reset_'.$user->id, Hash::make($code), now()->addMinutes(10));
        session(['admin_reset_user_id'=>$user->id]);
        return redirect('/reset-password')->with('status', 'کد بازیابی شما: '.$code.' — این کد تا ۱۰ دقیقه معتبر است.');
    }

    public function resetForm()
    {
        abort_unless(session('admin_reset_user_id'), 404);
        return view('auth.reset');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate(['code'=>'required|string|size:6','password'=>'required|string|min:6|confirmed']);
        $user = User::findOrFail(session('admin_reset_user_id'));
        $hash = Cache::get('admin_reset_'.$user->id);
        if (! $hash || ! Hash::check($data['code'], $hash)) return back()->withErrors(['code'=>'کد بازیابی نادرست یا منقضی شده است.']);
        $user->update(['password'=>Hash::make($data['password'])]);
        Cache::forget('admin_reset_'.$user->id); session()->forget('admin_reset_user_id');
        return redirect('/login')->with('status','رمز عبور با موفقیت تغییر کرد.');
    }

    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/login');
    }

    private function normalizePhone(string $value): string
    {
        $value = trim($value); $map = ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'];
        $value = strtr($value, $map); if (filter_var($value, FILTER_VALIDATE_EMAIL)) return $value;
        $phone = preg_replace('/\D+/', '', $value); if (str_starts_with($phone, '98')) $phone = '0'.substr($phone,2); if (str_starts_with($phone,'9') && strlen($phone)===10) $phone='0'.$phone; return $phone ?: $value;
    }
}

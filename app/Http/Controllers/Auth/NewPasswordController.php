<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ตั้งรหัสผ่านใหม่จากลิงก์ในอีเมล (แอดมิน / พนักงาน)
 */
class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('pages.auth.reset-password', [
            'title' => 'ตั้งรหัสผ่านใหม่',
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], [
            'token.required' => 'ลิงก์ตั้งรหัสผ่านไม่ถูกต้อง',
            'email.required' => 'กรุณากรอกอีเมล',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'password.required' => 'กรุณากรอกรหัสผ่านใหม่',
            'password.confirmed' => 'รหัสผ่านใหม่ทั้งสองช่องไม่ตรงกัน',
        ], [
            'password' => 'รหัสผ่านใหม่',
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || $user->status !== 'active' || ! $user->canAccessBackend()) {
            throw ValidationException::withMessages([
                'email' => 'ลิงก์ตั้งรหัสผ่านไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอลิงก์ใหม่',
            ]);
        }

        $status = $this->broker()->reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'ลิงก์ตั้งรหัสผ่านไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอลิงก์ใหม่',
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'ตั้งรหัสผ่านใหม่แล้ว เข้าสู่ระบบด้วยรหัสผ่านใหม่ได้เลย');
    }

    private function broker(): PasswordBroker
    {
        /** @var PasswordBroker */
        return Password::broker('users');
    }
}

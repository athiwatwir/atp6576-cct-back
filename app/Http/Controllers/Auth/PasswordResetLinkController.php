<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mail\MailService;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * ลืมรหัสผ่านของแอดมิน / พนักงาน: ขอลิงก์รีเซ็ตทางอีเมล
 */
class PasswordResetLinkController extends Controller
{
    public function __construct(private MailService $mail) {}

    public function create(): View
    {
        return view('pages.auth.forgot-password', [
            'title' => 'ลืมรหัสผ่าน',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'กรุณากรอกอีเมล',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
        ]);

        $minutes = (int) config('auth.passwords.users.expire', 60);
        $user = $this->findBackendUser($data['email']);

        if ($user) {
            $token = $this->broker()->createToken($user);
            $url = route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);

            try {
                // ส่งทันที ไม่พึ่ง queue — ถ้า SMTP พัง แจ้งผู้ใช้เลย
                $this->mail->sendStaffForgotPassword($user, $url, $minutes, queue: false);
            } catch (\Throwable $exception) {
                report($exception);

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => 'ส่งอีเมลไม่สำเร็จ กรุณาลองใหม่อีกครั้ง หรือติดต่อผู้ดูแลระบบ',
                    ]);
            }
        }

        return back()->with(
            'status',
            'ถ้ามีบัญชีที่ตรงกับอีเมลนี้ เราได้ส่งลิงก์ตั้งรหัสผ่านใหม่ไปแล้ว ลิงก์ใช้ได้ '.$minutes.' นาที ตรวจทั้งกล่องจดหมายและสแปม',
        );
    }

    private function findBackendUser(string $email): ?User
    {
        $user = User::query()
            ->where('email', $email)
            ->where('status', 'active')
            ->first();

        if (! $user || ! $user->canAccessBackend()) {
            return null;
        }

        return $user;
    }

    private function broker(): PasswordBroker
    {
        /** @var PasswordBroker */
        return Password::broker('users');
    }
}

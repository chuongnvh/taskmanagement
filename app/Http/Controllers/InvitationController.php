<?php

namespace App\Http\Controllers;

use App\Actions\Auth\AcceptInvitation;
use App\Enums\UserStatus;
use App\Models\Invitation;
use App\Models\User;
use App\Support\HomeRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Kích hoạt tài khoản qua thư mời (F-AUTH-02).
 * - help: trang hướng dẫn khi bấm "Kích hoạt tài khoản" ở trang Đăng nhập (không có mã thì không kích hoạt được).
 * - show/store: mở link trong thư, đặt mật khẩu lần đầu, kích hoạt rồi đăng nhập.
 */
class InvitationController extends Controller
{
    public function help(): View
    {
        return view('invitations.help');
    }

    public function show(string $token): View
    {
        $invitation = Invitation::findByToken($token);

        if ($problem = $this->problem($invitation)) {
            return view('invitations.invalid', ['problem' => $problem]);
        }

        return view('invitations.accept', ['invitation' => $invitation, 'token' => $token]);
    }

    public function store(Request $request, string $token, AcceptInvitation $accept): RedirectResponse|View
    {
        $invitation = Invitation::findByToken($token);

        if ($problem = $this->problem($invitation)) {
            return view('invitations.invalid', ['problem' => $problem]);
        }

        $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $accept->handle($invitation, $request->input('password'));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect(HomeRoute::for($user));
    }

    /**
     * Lý do link không dùng được: 'invalid' (sai hoặc tài khoản không còn chờ kích hoạt),
     * 'used' (đã kích hoạt), 'expired' (quá 7 ngày); null = dùng được.
     */
    private function problem(?Invitation $invitation): ?string
    {
        if ($invitation === null) {
            return 'invalid';
        }

        if ($invitation->isAccepted()) {
            return 'used';
        }

        if ($invitation->isExpired()) {
            return 'expired';
        }

        $user = User::where('email', $invitation->email)->first();

        return $user?->status === UserStatus::Pending ? null : 'invalid';
    }
}

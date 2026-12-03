<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Người đang đăng nhập mà bị Quản lý khóa (hoặc không còn ở trạng thái hoạt động)
 * thì bị đăng xuất ngay ở yêu cầu tiếp theo.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== UserStatus::Active) {
            $locked = $user->status === UserStatus::Locked;

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $locked ? __('auth.locked') : __('auth.failed'),
            ]);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Responses;

use App\Support\HomeRoute;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/** Sau khi đăng nhập: chuyển tới trang đầu theo vai trò (hoặc trang người dùng định mở trước đó). */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        return redirect()->intended(HomeRoute::for($request->user()));
    }
}

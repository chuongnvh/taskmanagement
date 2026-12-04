<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Sau khi bấm "Gửi liên kết đặt lại" (F-AUTH-02): LUÔN báo cùng một câu
 * "Nếu email có trong hệ thống, bạn sẽ nhận được thư", dù email có tồn tại, đã gửi hay đang phải chờ.
 * Fortify mặc định báo lỗi khi email không tồn tại, làm lộ email nào có trong hệ thống.
 */
class PasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function toResponse($request)
    {
        $message = __('passwords.sent');

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message], 200)
            : back()->with('status', $message);
    }
}

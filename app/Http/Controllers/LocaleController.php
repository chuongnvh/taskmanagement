<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Nút chuyển ngôn ngữ (F-AUTH-03): lưu lựa chọn rồi quay lại trang đang xem.
 * Đã đăng nhập thì lưu vào users.locale để lần sau, ở máy khác, vẫn đúng ngôn ngữ.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        // Mã ngôn ngữ đã được giới hạn ở route (whereIn), đây chỉ là chốt chặn thứ hai.
        abort_unless(array_key_exists($locale, config('gonviec.locales')), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}

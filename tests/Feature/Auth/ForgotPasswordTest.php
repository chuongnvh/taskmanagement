<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

/*
| F-AUTH-02 Quên mật khẩu: link đặt lại hiệu lực 60 phút, dùng một lần,
| luôn báo cùng một câu, mật khẩu mới theo quy tắc chung.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
});

const CAU_CHUNG = 'Nếu email có trong hệ thống, bạn sẽ nhận được thư.';

/** Bấm "Gửi liên kết đặt lại" rồi lấy link trong thư (giả lập mở hộp thư). */
function linkDatLai(User $user): string
{
    test()->post('/forgot-password', ['email' => $user->email]);

    $url = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user, &$url) {
        $url = $n->toMail($user)->actionUrl;

        return true;
    });

    return $url;
}

it('trang Đăng nhập có liên kết Quên mật khẩu và trang nhập email theo thiết kế', function () {
    $this->get('/login')->assertSee('href="'.route('password.request').'"', escape: false);

    $this->get('/forgot-password')->assertOk()->assertSeeInOrder([
        'Quên mật khẩu',
        'có hiệu lực trong 60 phút',
        'Email',
        'Gửi liên kết đặt lại',
        '← Quay lại đăng nhập',
    ]);
});

it('gửi thư có link đặt lại tới tài khoản đang hoạt động', function () {
    $user = User::factory()->create(['email' => 'an@congty.vn']);

    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'AN@CongTy.vn'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status', CAU_CHUNG);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user) {
        $mail = $n->toMail($user);

        return str_contains($mail->subject, 'Đặt lại mật khẩu')
            && str_contains($mail->actionUrl, '/reset-password/')
            && collect($mail->introLines)->merge($mail->outroLines)->contains(fn ($l) => str_contains($l, '60 phút'));
    });
});

it('luôn báo cùng một câu, dù email không có, chưa kích hoạt hay bị khóa; không gửi thư cho các trường hợp đó', function (string $email) {
    User::factory()->pending()->create(['email' => 'moi@congty.vn']);
    User::factory()->locked()->create(['email' => 'khoa@congty.vn']);

    $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHas('status', CAU_CHUNG)
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
})->with(['khongco@congty.vn', 'moi@congty.vn', 'khoa@congty.vn']);

it('bấm gửi lại ngay vẫn báo cùng một câu (không lộ email có tồn tại)', function () {
    User::factory()->create(['email' => 'an@congty.vn']);

    $this->post('/forgot-password', ['email' => 'an@congty.vn']);
    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'an@congty.vn'])
        ->assertSessionHas('status', CAU_CHUNG)
        ->assertSessionHasNoErrors();
});

it('đặt mật khẩu mới qua link rồi đăng nhập được, có ghi nhật ký', function () {
    $user = User::factory()->create(['email' => 'an@congty.vn']);
    $url = linkDatLai($user);

    $this->get($url)->assertOk()->assertSee('Đặt mật khẩu mới')->assertSee('an@congty.vn')
        ->assertSee('Ít nhất 8 ký tự')->assertSee('Có chữ số')->assertSee('Có chữ in hoa')->assertSee('Nhập lại khớp');

    $token = basename(parse_url($url, PHP_URL_PATH));
    $this->post('/reset-password', [
        'token' => $token, 'email' => 'an@congty.vn',
        'password' => 'MatKhauMoi9', 'password_confirmation' => 'MatKhauMoi9',
    ])->assertRedirect('/login')->assertSessionHas('status', 'Mật khẩu của bạn đã được đặt lại.');

    $this->get('/login')->assertSee('Mật khẩu của bạn đã được đặt lại.');
    $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'MatKhauMoi9']);
    $this->assertAuthenticatedAs($user);
    expect(ActivityLog::where('action', 'user.password_reset')->count())->toBe(1);
});

it('link chỉ dùng được một lần', function () {
    $user = User::factory()->create(['email' => 'an@congty.vn']);
    $token = basename(parse_url(linkDatLai($user), PHP_URL_PATH));
    $data = ['token' => $token, 'email' => 'an@congty.vn', 'password' => 'MatKhauMoi9', 'password_confirmation' => 'MatKhauMoi9'];

    $this->post('/reset-password', $data)->assertRedirect('/login');
    $this->post('/reset-password', [...$data, 'password' => 'MatKhauKhac9', 'password_confirmation' => 'MatKhauKhac9'])
        ->assertSessionHasErrors(['email' => 'Đường dẫn đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.']);
});

it('link hết hạn sau 60 phút', function () {
    $user = User::factory()->create(['email' => 'an@congty.vn']);
    $token = Password::broker()->createToken($user);

    $this->travel(61)->minutes();

    $this->post('/reset-password', [
        'token' => $token, 'email' => 'an@congty.vn',
        'password' => 'MatKhauMoi9', 'password_confirmation' => 'MatKhauMoi9',
    ])->assertSessionHasErrors(['email' => 'Đường dẫn đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.']);
});

it('mật khẩu mới phải đủ điều kiện và nhập lại khớp', function (string $password, string $confirm, string $message) {
    $user = User::factory()->create(['email' => 'an@congty.vn']);
    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token, 'email' => 'an@congty.vn', 'password' => $password, 'password_confirmation' => $confirm,
    ])->assertSessionHasErrors(['password' => $message]);
})->with([
    'ngắn' => ['Ab1', 'Ab1', 'Mật khẩu phải có ít nhất 8 ký tự.'],
    'không có số' => ['Matkhauabc', 'Matkhauabc', 'Mật khẩu phải có ít nhất một chữ số.'],
    'không có chữ hoa' => ['matkhau123', 'matkhau123', 'Mật khẩu phải có ít nhất một chữ in hoa.'],
    'không khớp' => ['Matkhau123', 'Matkhau124', 'Mật khẩu nhập lại không khớp.'],
]);

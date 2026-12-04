<?php

use App\Enums\RoleCode;
use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

/*
| F-AUTH-01 Xác minh 2 bước cho Quản lý: cài đặt, thanh nhắc, nhập mã khi đăng nhập, mã dự phòng,
| tự tắt, lệnh gonviec:reset-2fa.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

/** Mã 6 số hiện tại cho khóa bí mật của người dùng (như ứng dụng xác thực trên điện thoại). */
function maHienTai(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
}

/** Quản lý đã bật xác minh 2 bước đầy đủ (qua các route của Fortify, như người dùng thật). */
function quanLyDaBat(string $email = 'an@congty.vn'): User
{
    $admin = User::factory()->admin()->create(['email' => $email]);

    test()->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);
    test()->post('/user/two-factor-authentication');
    test()->post('/user/confirmed-two-factor-authentication', ['code' => maHienTai($admin)]);
    test()->post('/logout');

    // Fortify ghi mã vừa dùng vào bộ nhớ đệm để chặn dùng lại. Ngoài đời người dùng chờ mã mới (30 giây);
    // trong kiểm thử thư viện tạo mã dùng giờ thật nên xóa bộ nhớ đệm thay cho việc chờ.
    Cache::flush();

    return $admin->fresh();
}

describe('thanh nhắc', function () {
    it('Quản lý chưa bật thấy thanh nhắc ở mọi trang, có nút tới trang cài đặt', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/overview')
            ->assertSee('Hãy bật xác minh 2 bước')
            ->assertSee('href="'.route('security').'"', escape: false);
        $this->actingAs($admin)->get('/users')->assertSee('Hãy bật xác minh 2 bước');
    });

    it('vai trò khác không thấy thanh nhắc', function () {
        $pm = User::factory()->pm()->create();

        $this->actingAs($pm)->get('/overview')->assertDontSee('Hãy bật xác minh 2 bước');
    });

    it('Quản lý đã bật thì không còn thanh nhắc', function () {
        $admin = quanLyDaBat();

        $this->actingAs($admin)->get('/overview')->assertDontSee('Hãy bật xác minh 2 bước');
    });
});

describe('trang cài đặt', function () {
    it('chỉ Quản lý vào được', function (string $role) {
        $user = User::factory()->role(RoleCode::from($role))->create();

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->get('/security')->assertForbidden();
    })->with(['pm', 'member', 'guest']);

    it('phải nhập lại mật khẩu trước khi vào', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/security')->assertRedirect('/user/confirm-password');
        $this->get('/user/confirm-password')->assertOk()->assertSee('Nhập lại mật khẩu');

        $this->post('/user/confirm-password', ['password' => 'SaiMatKhau1'])
            ->assertSessionHasErrors(['password' => 'Mật khẩu không đúng.']);

        $this->post('/user/confirm-password', ['password' => 'Matkhau@123'])->assertRedirect('/security');
        $this->get('/security')->assertOk()->assertSee('Bật xác minh 2 bước');
    });

    it('Quản lý bấm vào tên ở cuối menu để mở trang cài đặt; vai trò khác thì không', function () {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/overview')->assertSee('title="Mở cài đặt xác minh 2 bước"', escape: false);

        $pm = User::factory()->pm()->create();
        $this->actingAs($pm)->get('/overview')->assertDontSee('Mở cài đặt xác minh 2 bước');
    });

    it('vai trò khác không bật được kể cả gửi thẳng tới Fortify', function () {
        $member = User::factory()->create();

        $this->actingAs($member)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/user/two-factor-authentication')->assertForbidden();

        expect($member->fresh()->two_factor_secret)->toBeNull();
    });
});

describe('bật xác minh 2 bước', function () {
    beforeEach(function () {
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
    });

    it('bấm Bật thì hiện mã QR và khóa dạng chữ, chưa có hiệu lực cho tới khi xác nhận', function () {
        $this->post('/user/two-factor-authentication')->assertRedirect();

        $this->get('/security')->assertOk()
            ->assertSee('Cài trên điện thoại')
            ->assertSee('<svg', escape: false)
            ->assertSee(decrypt($this->admin->fresh()->two_factor_secret));

        expect($this->admin->fresh()->hasTwoFactorEnabled())->toBeFalse();
    });

    it('nhập sai mã thì báo lỗi tiếng Việt và chưa bật', function () {
        $this->post('/user/two-factor-authentication');

        $this->from('/security')->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertRedirect('/security')
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', ['code' => 'Mã xác minh không đúng hoặc đã hết hạn.']);

        expect($this->admin->fresh()->hasTwoFactorEnabled())->toBeFalse();
    });

    it('nhập đúng mã thì bật, hiện 8 mã dự phòng một lần và ghi nhật ký', function () {
        $this->post('/user/two-factor-authentication');

        $this->from('/security')->post('/user/confirmed-two-factor-authentication', ['code' => maHienTai($this->admin)])
            ->assertRedirect('/security');

        $admin = $this->admin->fresh();
        expect($admin->hasTwoFactorEnabled())->toBeTrue()
            ->and($admin->recoveryCodes())->toHaveCount(8)
            ->and(ActivityLog::where('action', 'user.2fa_enable')->where('entity_id', $admin->id)->count())->toBe(1);

        // Ngay sau khi bật: mã dự phòng hiện trên trang.
        $this->get('/security')->assertSee('Đang bật')->assertSee($admin->recoveryCodes()[0]);
        // Lần mở sau: không hiện lại mã.
        $this->get('/security')->assertDontSee($admin->recoveryCodes()[0]);
    });

    it('hủy giữa chừng thì xóa khóa đang cài', function () {
        $this->post('/user/two-factor-authentication');
        $this->delete('/user/two-factor-authentication');

        expect($this->admin->fresh()->two_factor_secret)->toBeNull();
    });
});

describe('đăng nhập khi đã bật', function () {
    beforeEach(function () {
        $this->admin = quanLyDaBat();
    });

    it('đúng mật khẩu thì sang trang nhập mã, chưa được vào hệ thống', function () {
        $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->get('/two-factor-challenge')->assertOk()
            ->assertSee('Xác minh 2 bước')
            ->assertSee('ứng dụng xác thực')
            ->assertSee('Dùng mã dự phòng')
            ->assertDontSee('Gửi lại mã');
    });

    it('nhập đúng mã thì vào Tổng quan', function () {
        $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123']);

        $this->post('/two-factor-challenge', ['code' => maHienTai($this->admin)])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->admin);
        $this->get('/')->assertRedirect('/overview');
    });

    it('nhập sai mã thì báo lỗi và không vào được', function () {
        $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123']);

        $this->post('/two-factor-challenge', ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Mã xác minh không đúng hoặc đã hết hạn.']);
        $this->assertGuest();
    });

    it('mã dự phòng dùng được đúng một lần', function () {
        $code = $this->admin->recoveryCodes()[0];

        $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code]);
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout');

        $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])
            ->assertSessionHasErrors(['recovery_code' => 'Mã dự phòng không đúng hoặc đã được dùng.']);
        $this->assertGuest();
    });

    it('vai trò khác đăng nhập không qua bước nhập mã', function () {
        User::factory()->pm()->create(['email' => 'pm@congty.vn']);

        $this->post('/login', ['email' => 'pm@congty.vn', 'password' => 'Matkhau@123'])->assertRedirect('/overview');
        $this->assertAuthenticated();
    });
});

describe('khi đã bật', function () {
    beforeEach(function () {
        $this->admin = quanLyDaBat();
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
    });

    it('tạo mã dự phòng mới thì mã cũ hết hiệu lực, có ghi nhật ký', function () {
        $old = $this->admin->recoveryCodes();

        $this->from('/security')->post('/user/two-factor-recovery-codes')->assertRedirect('/security');

        $new = $this->admin->fresh()->recoveryCodes();
        expect(array_intersect($old, $new))->toBeEmpty()
            ->and(ActivityLog::where('action', 'user.2fa_recovery_regenerate')->count())->toBe(1);
        $this->get('/security')->assertSee($new[0]);
    });

    it('tự tắt được, thanh nhắc hiện lại, có ghi nhật ký', function () {
        $this->from('/security')->delete('/user/two-factor-authentication')->assertRedirect('/security');

        expect($this->admin->fresh()->hasTwoFactorEnabled())->toBeFalse()
            ->and(ActivityLog::where('action', 'user.2fa_disable')->count())->toBe(1);
        $this->get('/overview')->assertSee('Hãy bật xác minh 2 bước');
    });

    it('nút tắt có hỏi xác nhận lần hai', function () {
        $this->get('/security')->assertSee('Tắt xác minh 2 bước? Tài khoản chỉ còn được bảo vệ bằng mật khẩu.');
    });
});

describe('lệnh gonviec:reset-2fa', function () {
    it('tắt xác minh 2 bước của tài khoản và ghi nhật ký', function () {
        $admin = quanLyDaBat();

        $this->artisan('gonviec:reset-2fa', ['email' => 'AN@congty.vn', '--force' => true])
            ->expectsOutputToContain('Đã tắt xác minh 2 bước của an@congty.vn')
            ->assertSuccessful();

        $admin->refresh();
        expect($admin->two_factor_secret)->toBeNull()
            ->and($admin->two_factor_recovery_codes)->toBeNull()
            ->and($admin->two_factor_confirmed_at)->toBeNull()
            ->and(ActivityLog::where('action', 'user.2fa_reset')->where('entity_id', $admin->id)->count())->toBe(1);

        // Đăng nhập lại chỉ cần mật khẩu.
        $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123'])->assertRedirect('/overview');
    });

    it('hỏi xác nhận trước khi tắt', function () {
        quanLyDaBat();

        $this->artisan('gonviec:reset-2fa', ['email' => 'an@congty.vn'])
            ->expectsConfirmation('Tắt xác minh 2 bước của '.User::first()->full_name.' (an@congty.vn)?', 'no')
            ->assertFailed();

        expect(User::first()->hasTwoFactorEnabled())->toBeTrue();
    });

    it('báo khi không có tài khoản hoặc chưa bật', function () {
        User::factory()->admin()->create(['email' => 'an@congty.vn']);

        $this->artisan('gonviec:reset-2fa', ['email' => 'khongco@congty.vn'])
            ->expectsOutputToContain('Không có tài khoản nào dùng email này.')->assertFailed();
        $this->artisan('gonviec:reset-2fa', ['email' => 'an@congty.vn'])
            ->expectsOutputToContain('chưa bật xác minh 2 bước')->assertSuccessful();
    });
});

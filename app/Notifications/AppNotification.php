<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\DateFormat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Một thông báo của TaskManagement (F-NTF-01): trong ứng dụng (bảng notifications) và qua email.
 * - type: mã sự kiện, ví dụ task.assigned; câu chữ ở lang/{locale}/notification.php, khóa {type} ở cấp ngoài cùng.
 * - params: tham số ghép câu (tên việc, người làm…), lưu nguyên để ghép lúc hiện theo ngôn ngữ người xem.
 * - path: đường dẫn trong ứng dụng (không có tên miền) để mở khi bấm.
 * Email gửi qua hàng đợi (KT-08); thông báo trong ứng dụng ghi ngay (viaConnections).
 * Ngôn ngữ email theo users.locale của người nhận (User::preferredLocale).
 */
class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $type, public array $params, public string $path) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** Thông báo trong ứng dụng ghi ngay; chỉ email đi qua hàng đợi. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->type;
    }

    public function toArray(object $notifiable): array
    {
        return ['params' => $this->params, 'path' => $this->path];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $text = self::text($this->type, $this->params);

        return (new MailMessage)
            ->subject(Str::limit($text, 110))
            ->greeting(__('notification.mail.greeting', ['name' => $notifiable->full_name]))
            ->line($text)
            ->action(__('notification.mail.action', ['app' => config('app.name')]), url($this->path))
            ->line(__('notification.mail.footer', ['app' => config('app.name')]));
    }

    /** Câu thông báo theo ngôn ngữ đang dùng (người xem hoặc người nhận email). */
    public static function text(string $type, array $params): string
    {
        $key = 'notification.'.$type;

        // Ngày lưu dạng yyyy-mm-dd, hiện theo định dạng của ngôn ngữ đang dùng (KT-11).
        $params = array_map(fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? DateFormat::date($v) : (string) $v, $params);

        return trans()->has($key) ? __($key, $params) : $type;
    }

    /** @param  User  $notifiable */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        // Tài khoản bị khóa hoặc chưa kích hoạt thì không nhận thông báo.
        return $notifiable instanceof User && $notifiable->isActive();
    }
}

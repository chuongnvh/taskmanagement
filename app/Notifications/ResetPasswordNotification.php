<?php

namespace App\Notifications;

use App\Models\CompanySetting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Thư đặt lại mật khẩu (F-AUTH-02), viết theo ngôn ngữ của người nhận. */
class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);
        $minutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject(__('account.mail.reset.subject', ['app' => config('app.name')]))
            ->greeting(__('account.mail.greeting', ['name' => $notifiable->full_name]))
            ->line(__('account.mail.reset.line1', ['company' => CompanySetting::query()->value('name')]))
            ->action(__('account.mail.reset.action'), $url)
            ->line(__('account.mail.reset.line2', ['minutes' => $minutes]))
            ->line(__('account.mail.reset.line3'));
    }
}

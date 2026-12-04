<?php

namespace App\Notifications;

use App\Actions\Auth\InviteUser;
use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Thư mời kích hoạt tài khoản (F-AUTH-02), viết theo ngôn ngữ của người nhận. */
class InvitationNotification extends Notification
{
    public function __construct(public string $url, public User $inviter) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = CompanySetting::query()->value('name');

        return (new MailMessage)
            ->subject(__('account.mail.invite.subject', ['app' => config('app.name'), 'company' => $company]))
            ->greeting(__('account.mail.greeting', ['name' => $notifiable->full_name]))
            ->line(__('account.mail.invite.line1', [
                'inviter' => $this->inviter->full_name,
                'company' => $company,
                'app' => config('app.name'),
            ]))
            ->line(__('account.mail.invite.line2', ['email' => $notifiable->email]))
            ->action(__('account.mail.invite.action'), $this->url)
            ->line(__('account.mail.invite.line3', ['days' => InviteUser::VALID_DAYS]));
    }
}

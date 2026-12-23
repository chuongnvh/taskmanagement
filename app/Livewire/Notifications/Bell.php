<?php

namespace App\Livewire\Notifications;

use App\Notifications\AppNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Chuông thông báo ở menu trái (F-NTF-01): số chưa đọc, danh sách thông báo mới nhất.
 * Bấm một thông báo: đánh dấu đã đọc rồi mở đúng trang. Chỉ thấy và sửa thông báo của chính mình.
 */
class Bell extends Component
{
    /** Số thông báo hiện trong danh sách. */
    public const LIMIT = 15;

    #[Computed]
    public function unread(): int
    {
        return auth()->user()->unreadNotifications()->count();
    }

    /** @return Collection<int, array{id: string, text: string, when: string, unread: bool}> */
    #[Computed]
    public function items(): Collection
    {
        return auth()->user()->notifications()->latest()->limit(self::LIMIT)->get()
            ->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'text' => AppNotification::text($n->type, $n->data['params'] ?? []),
                'when' => $n->created_at->diffForHumans(),
                'unread' => $n->read_at === null,
            ]);
    }

    public function openItem(string $id)
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->redirect(url($notification->data['path'] ?? '/'));
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        unset($this->unread, $this->items);
    }

    public function render()
    {
        return view('livewire.notifications.bell');
    }
}

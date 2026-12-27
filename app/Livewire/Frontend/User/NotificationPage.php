<?php

namespace App\Livewire\Frontend\User;

use App\Models\Notifications;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Notifications')]
#[Layout('layouts.user.user-app')]
class NotificationPage extends Component
{
    public string $username = '';
    public bool $showNotification = false;
    public ?Notifications $selectedNotification = null;



    public function mount(string $username): void
    {
        $this->username = $username;
    }

    /**
     * Get User notifications.
     */
    public function getNotificationsProperty(): LengthAwarePaginator
    {
        return Notifications::query()
                ->select(['id', 'title', 'user_id', 'service_id', 'role', 'type', 'description', 'is_seen', 'created_at'])
                ->where('user_id', _auth()->id)
                ->where('role', 'user')
                ->latest()
                ->paginate(20);
    }



     /**
     * Get unread notification count.
     */
    public function getUnreadCountProperty(): int
    {
        return Notifications::query()
            ->where('user_id', _auth()->id)
            ->where('role', 'user')
            ->where('is_seen', false)
            ->count();
    }


    /**
     * View notification.
     */
    public function viewNotification(int $id): void
    {
        $notification = Notifications::query()
            ->where('id', $id)
            ->where('user_id', _auth()->id)
            ->where('role', 'user')
            ->firstOrFail();

        if (! $notification->is_seen) {
            $notification->update([
                'is_seen' => true,
                'read_at' => now(),
            ]);
        }

        $this->selectedNotification = $notification;
        $this->showNotification = true;

    }

    public function markAllAsRead(): void
    {
        Notifications::query()
            ->where('user_id', _auth()->id)
            ->where('role', 'user')
            ->where('is_seen', false)
            ->update([
                'is_seen' => true,
                'read_at' => now(),
            ]);
    }

    public function notificationUrl(Notifications $notification): string
    {
        return match ($notification->type) {
            'order' => route('my-orders', ['username' => $this->username]),
            'deposit', 'recharge', 'brilliant_recharge', 'bill_payment' => route('transactions', ['username' => $this->username]),
            default => route('notification-page', ['username' => $this->username]),
        };
    }


    public function closeNotification(): void
    {
        $this->showNotification = false;
    }



    public function deleteNotification(int $id)
    {
        Notifications::query()
            ->where('id', $id)
            ->where('user_id', _auth()->id)
            ->where('role', 'user')
            ->delete();

    }


    public function deleteAllNotifications()
    {
        Notifications::query()
            ->where('user_id', _auth()->id)
            ->where('role', 'user')
            ->delete();
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        $data['notifications'] = $this->Notifications;
        $data['unreadCount'] = $this->unreadCount;

        return view('livewire.frontend.user.notification-page', $data);
    }
}

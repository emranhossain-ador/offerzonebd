<?php

use App\Models\Notifications;
use Livewire\Component;

new class extends Component {
    public int $knownUnreadCount = 0;

    public function mount(): void
    {
        $this->knownUnreadCount = $this->unreadCount;
    }

    public function getNotificationsProperty()
    {
        if (!auth()->check()) {
            return collect();
        }

        return Notifications::query()
            ->select(['id', 'title', 'user_id', 'service_id', 'role', 'type', 'description', 'is_seen', 'created_at'])
            ->where('user_id', auth()->id())
            ->where('role', 'user')
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }

    public function getUnreadCountProperty(): int
    {
        if (!auth()->check()) {
            return 0;
        }

        return Notifications::query()
            ->where('user_id', auth()->id())
            ->where('role', 'user')
            ->where('is_seen', false)
            ->count();
    }

    public function refreshNotifications(): void
    {
        if (!auth()->check()) {
            return;
        }

        $current = $this->unreadCount;

        if ($current > $this->knownUnreadCount) {
            $this->dispatch('notification-received', [
                'title' => 'New notification',
                'count' => $current - $this->knownUnreadCount,
            ]);
        }

        $this->knownUnreadCount = $current;
    }

    public function markAsRead(int $id): void
    {
        abort_unless(auth()->check(), 403);

        Notifications::query()
            ->whereKey($id)
            ->where('user_id', auth()->id())
            ->where('role', 'user')
            ->where('is_seen', false)
            ->update([
                'is_seen' => true,
                'read_at' => now(),
            ]);

        $this->knownUnreadCount = $this->unreadCount;
    }

    public function markAllAsRead(): void
    {
        abort_unless(auth()->check(), 403);

        Notifications::query()
            ->where('user_id', auth()->id())
            ->where('role', 'user')
            ->where('is_seen', false)
            ->update([
                'is_seen' => true,
                'read_at' => now(),
            ]);

        $this->knownUnreadCount = 0;
    }

    public function notificationUrl(Notifications $notification): string
    {
        $username = auth()->user()->username ?? '';

        return match ($notification->type) {
            'order' => route('my-orders', ['username' => $username]),
            'deposit', 'recharge', 'brilliant_recharge', 'bill_payment' => route('transactions', ['username' => $username]),
            default => route('notification-page', ['username' => $username]),
        };
    }

    public function openNotification(int $id): void
    {
        abort_unless(auth()->check(), 403);

        $notification = Notifications::query()
            ->whereKey($id)
            ->where('user_id', auth()->id())
            ->where('role', 'user')
            ->first();

        if (!$notification) {
            return;
        }

        if (!$notification->is_seen) {
            Notifications::query()
                ->whereKey($notification->id)
                ->where('is_seen', false)
                ->update([
                    'is_seen' => true,
                    'read_at' => now(),
                ]);
        }

        $this->knownUnreadCount = $this->unreadCount;
        $this->redirect($this->notificationUrl($notification));
    }
};
?>

<div wire:poll.10s="refreshNotifications" class="relative"
    x-data="{ dropdownOpen: false }" @click.outside="dropdownOpen = false">
    <button type="button" @click="dropdownOpen = !dropdownOpen" aria-label="Notifications"
        class="relative grid h-10 w-10 cursor-pointer place-items-center rounded-xl border border-border bg-surface/60 text-foreground/80 transition hover:scale-105 hover:text-foreground">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
            class="lucide lucide-bell h-5 w-5" aria-hidden="true">
            <path d="M10.268 21a2 2 0 0 0 3.464 0"></path>
            <path
                d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326">
            </path>
        </svg>

        @if ($this->unreadCount > 0)
            <span
                class="absolute -top-1 -right-1 z-10 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white">
                {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="dropdownOpen" x-cloak x-transition
        class="absolute right-0 z-50 mt-2 flex max-h-[70vh] w-80 flex-col overflow-hidden rounded-xl border border-border bg-card shadow-lg md:w-96">
        <div class="flex items-center justify-between gap-2 border-b border-border p-3">
            <h5 class="flex items-center gap-2 text-sm font-semibold text-card-foreground md:text-base">
                Notifications
                @if ($this->unreadCount > 0)
                    <span class="rounded-full bg-primary px-2 py-0.5 text-[10px] font-semibold text-white">
                        {{ $this->unreadCount }}
                    </span>
                @endif
            </h5>

            <div class="flex items-center gap-1.5">
                @if ($this->unreadCount > 0)
                    <button type="button" wire:click="markAllAsRead"
                        class="cursor-pointer whitespace-nowrap text-[11px] font-semibold text-primary hover:underline">
                        Mark all read
                    </button>
                @endif

                <button type="button" @click="dropdownOpen = false" aria-label="Close notifications"
                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-md text-foreground/70 hover:bg-primary/10 hover:text-primary">
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
        </div>

        <ul class="custom-scrollbar flex-auto divide-y divide-border/70 overflow-y-auto">
            @forelse ($this->notifications as $notification)
                <li wire:key="user-notification-{{ $notification->id }}"
                    class="relative {{ !$notification->is_seen ? 'bg-primary/5' : '' }}">
                    <a href="{{ $this->notificationUrl($notification) }}"
                        wire:click.prevent="openNotification({{ $notification->id }})"
                        class="block px-3.5 py-3 pr-10 transition-colors hover:bg-gray-200/50 dark:hover:bg-gray-500/20">
                        <div class="flex items-start gap-2.5">
                            <span
                                class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $notification->is_seen ? 'bg-muted text-muted-foreground' : 'bg-primary/10 text-primary' }}">
                                <i class="ri-notification-3-line"></i>
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="line-clamp-1 text-xs font-bold text-foreground">
                                        {{ $notification->title }}
                                    </span>
                                    @if (!$notification->is_seen)
                                        <span
                                            class="shrink-0 rounded bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary">New</span>
                                    @else
                                        <span
                                            class="shrink-0 rounded bg-muted px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground">Read</span>
                                    @endif
                                </div>

                                <p class="mt-0.5 line-clamp-2 text-[11px] leading-snug text-foreground/75">
                                    {{ $notification->description }}
                                </p>

                                <span class="mt-1 inline-block text-[10px] text-foreground/60">
                                    {{ $notification->created_at?->diffForHumans() }}
                                </span>
                            </div>
                        </div>
                    </a>

                    @if (!$notification->is_seen)
                        <button type="button" wire:click.stop="markAsRead({{ $notification->id }})"
                            title="Mark as read" aria-label="Mark notification as read"
                            class="absolute right-2 bottom-2.5 flex h-6 w-6 cursor-pointer items-center justify-center rounded-md bg-primary/10 text-primary transition-colors hover:bg-primary hover:text-white">
                            <i class="ri-check-line text-xs"></i>
                        </button>
                    @endif
                </li>
            @empty
                <li class="flex flex-col items-center justify-center gap-1 px-4 py-10 text-center text-muted-foreground">
                    <i class="ri-notification-off-line text-3xl"></i>
                    <span class="text-sm">No notifications yet</span>
                </li>
            @endforelse
        </ul>

        <div class="border-t border-border p-2">
            <a href="{{ route('notification-page', ['username' => auth()->user()->username ?? '']) }}"
                class="block rounded-md px-3 py-2 text-center text-xs font-semibold text-primary transition-colors hover:bg-primary/10">
                View all notifications
            </a>
        </div>
    </div>
</div>

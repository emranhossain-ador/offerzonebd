<?php

use App\Models\AddBalance;
use App\Models\BillPayment;
use App\Models\BrilliantRecharge;
use App\Models\MobileRecharge;
use App\Models\Notifications;
use App\Models\OrderList;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component {
    public int $knownUnreadCount = 0;

    public function mount(): void
    {
        $this->knownUnreadCount = $this->canViewAdminNotifications() ? $this->unreadCount : 0;
    }

    protected function canViewAdminNotifications(): bool
    {
        return Auth::check() && Auth::user()->role === 'admin';
    }

    protected function ensureAdmin(): void
    {
        abort_unless($this->canViewAdminNotifications(), 403);
    }

    public function getNotificationsProperty()
    {
        if (!$this->canViewAdminNotifications()) {
            return collect();
        }

        return Notifications::query()
            ->select(['id', 'title', 'user_id', 'service_id', 'role', 'type', 'description', 'is_seen', 'created_at'])
            ->where('role', 'admin')
            ->orderByDesc('id')
            ->limit(30)
            ->get();
    }

    public function getUnreadCountProperty(): int
    {
        if (!$this->canViewAdminNotifications()) {
            return 0;
        }

        return Notifications::query()
            ->where('role', 'admin')
            ->where('is_seen', false)
            ->count();
    }

    public function getItemsProperty(): array
    {
        $notifications = $this->notifications;

        if ($notifications->isEmpty()) {
            return [];
        }

        $users = User::query()
            ->whereIn('id', $notifications->pluck('user_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $deposits = AddBalance::query()
            ->whereIn('id', $notifications->where('type', 'deposit')->pluck('service_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $recharges = MobileRecharge::query()
            ->whereIn('id', $notifications->where('type', 'recharge')->pluck('service_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $brilliantRecharges = BrilliantRecharge::query()
            ->whereIn('id', $notifications->where('type', 'brilliant_recharge')->pluck('service_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $billPayments = BillPayment::query()
            ->whereIn('id', $notifications->where('type', 'bill_payment')->pluck('service_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $orders = OrderList::query()
            ->whereIn('id', $notifications->where('type', 'order')->pluck('service_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        return $notifications->map(function (Notifications $notification) use ($users, $deposits, $recharges, $brilliantRecharges, $billPayments, $orders): array {
            $user = $users->get($notification->user_id);
            $username = $user?->username ? '@' . $user->username : '';
            $url = route('admin.orders');
            $fallback = '';
            $colorClass = 'bg-primary';
            $iconClass = 'ri-notification-3-line';

            switch ($notification->type) {
                case 'deposit':
                    $colorClass = 'bg-emerald-500';
                    $iconClass = 'ri-wallet-3-line';
                    $deposit = $deposits->get($notification->service_id);

                    if ($deposit) {
                        $url = route('admin.add-balance-details', ['id' => $deposit->id]);
                        $fallback = 'Amount: ৳' . number_format((float) $deposit->amount, 2)
                            . ' • Request #' . $deposit->id
                            . ($deposit->trx_id ? ' • Ref: ' . Str::limit($deposit->trx_id, 40) : '');
                    } else {
                        $url = route('admin.add-balance');
                        $fallback = 'Balance request #' . ($notification->service_id ?? 'N/A');
                    }
                    break;

                case 'recharge':
                    $colorClass = 'bg-purple-500';
                    $iconClass = 'ri-smartphone-line';
                    $recharge = $recharges->get($notification->service_id);

                    if ($recharge) {
                        $fallback = 'Amount: ৳' . number_format((float) $recharge->amount, 2)
                            . ' • Number: ' . $recharge->mobile_number
                            . ($recharge->operator ? ' • ' . $recharge->operator : '')
                            . ' • Request #' . $recharge->id;
                    } else {
                        $fallback = 'Mobile recharge request #' . ($notification->service_id ?? 'N/A');
                    }

                    $url = route('admin.mobile-recharge-request');
                    break;

                case 'brilliant_recharge':
                    $colorClass = 'bg-rose-500';
                    $iconClass = 'ri-bank-card-line';
                    $brilliantRecharge = $brilliantRecharges->get($notification->service_id);

                    if ($brilliantRecharge) {
                        $fallback = 'Amount: ৳' . number_format((float) $brilliantRecharge->amount, 2)
                            . ' • Number: ' . $brilliantRecharge->brilliant_number
                            . ' • Request #' . $brilliantRecharge->id;
                    } else {
                        $fallback = 'Brilliant recharge request #' . ($notification->service_id ?? 'N/A');
                    }

                    $url = route('admin.brilliant-recharge-request');
                    break;

                case 'bill_payment':
                    $colorClass = 'bg-pink-500';
                    $iconClass = 'ri-receipt-line';
                    $billPayment = $billPayments->get($notification->service_id);

                    if ($billPayment) {
                        $url = route('admin.bill-payment-details', ['id' => $billPayment->id]);
                        $fallback = 'Amount: ৳' . number_format((float) $billPayment->amount, 2)
                            . ' • Bill: ' . $billPayment->bill_number
                            . ($billPayment->month ? ' • ' . $billPayment->month : '')
                            . ' • Request #' . $billPayment->id;
                    } else {
                        $url = route('admin.bill-payment-request');
                        $fallback = 'Bill payment request #' . ($notification->service_id ?? 'N/A');
                    }
                    break;

                case 'order':
                    $order = $orders->get($notification->service_id);

                    if ($order) {
                        $url = route('admin.order-details', ['order_id' => $order->order_id]);
                        $colorClass = $order->order_type === 'gaming_package' ? 'bg-cyan-500' : 'bg-amber-500';
                        $iconClass = $order->order_type === 'gaming_package' ? 'ri-vip-diamond-line' : 'ri-sim-card-line';
                        $fallback = Str::limit($order->title, 60)
                            . ' • ৳' . number_format((float) $order->price, 2)
                            . ' • Order #' . $order->order_id;
                    } else {
                        $url = route('admin.orders');
                        $colorClass = 'bg-amber-500';
                        $iconClass = 'ri-sim-card-line';
                        $fallback = 'Order request #' . ($notification->service_id ?? 'N/A');
                    }
                    break;
            }

            $detail = trim((string) ($notification->description ?? ''));
            if ($detail === '') {
                $detail = trim(($username !== '' ? $username . ' • ' : '') . $fallback);
            }

            return [
                'notification' => $notification,
                'url' => $url,
                'detail' => $detail,
                'color' => $colorClass,
                'icon' => $iconClass,
            ];
        })->all();
    }

    public function refreshNotifications(): void
    {
        if (!$this->canViewAdminNotifications()) {
            return;
        }

        $current = $this->unreadCount;

        if ($current > $this->knownUnreadCount) {
            $this->dispatch('notification-received', [
                'title' => 'New admin notification',
                'count' => $current - $this->knownUnreadCount,
            ]);
        }

        $this->knownUnreadCount = $current;
    }

    public function markAsRead(int $id): void
    {
        $this->ensureAdmin();

        Notifications::query()
            ->where('role', 'admin')
            ->whereKey($id)
            ->where('is_seen', false)
            ->update([
                'is_seen' => true,
                'read_at' => now(),
            ]);

        $this->knownUnreadCount = $this->unreadCount;
    }

    public function markAllAsRead(): void
    {
        $this->ensureAdmin();

        Notifications::query()
            ->where('role', 'admin')
            ->where('is_seen', false)
            ->update([
                'is_seen' => true,
                'read_at' => now(),
            ]);

        $this->knownUnreadCount = 0;
    }

    public function openNotification(int $id): void
    {
        $this->ensureAdmin();

        $notification = Notifications::query()
            ->where('role', 'admin')
            ->whereKey($id)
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

        $item = collect($this->items)->first(
            fn (array $item): bool => (int) $item['notification']->id === (int) $notification->id
        );

        $this->knownUnreadCount = $this->unreadCount;
        $this->redirect($item['url'] ?? route('admin.orders'));
    }
};
?>

<div wire:poll.10s="refreshNotifications" class="relative"
    x-data="{ dropdownOpen: false, soundOn: localStorage.getItem('offerzone_notification_sound') === '1' }"
    @click.outside="dropdownOpen = false">

    <button type="button" @click="dropdownOpen = !dropdownOpen" aria-label="Admin notifications"
        class="relative flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-border bg-white text-lg text-primary group dark:bg-background">

        @if ($this->unreadCount > 0)
            <span
                class="absolute -top-1 -right-1 z-10 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white">
                {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
            </span>
        @endif

        <i class="ri-notification-3-line"></i>
    </button>

    <div x-show="dropdownOpen" x-cloak x-transition
        class="absolute right-0 z-50 mt-4 flex h-96 max-h-[70vh] w-80 flex-col rounded-md border border-border bg-white shadow-md md:w-96 md:rounded-lg dark:bg-sidebar">
        <div class="flex items-center justify-between gap-2 border-b border-border p-3">
            <h5 class="flex items-center gap-2 text-base font-semibold text-card-foreground md:text-lg">
                Notification
                @if ($this->unreadCount > 0)
                    <span class="rounded-full bg-primary px-2 py-0.5 text-xs font-semibold tracking-wide text-white">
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

                <button type="button"
                    @click.stop="soundOn = !soundOn; localStorage.setItem('offerzone_notification_sound', soundOn ? '1' : '0'); if (soundOn) window.offerZonePlayNotificationSound && window.offerZonePlayNotificationSound();"
                    :title="soundOn ? 'Mute notification sound' : 'Enable notification sound'"
                    :aria-label="soundOn ? 'Mute notification sound' : 'Enable notification sound'"
                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-md text-foreground/70 hover:bg-primary/10 hover:text-primary">
                    <i class="ri-volume-up-line" x-show="soundOn"></i>
                    <i class="ri-volume-mute-line" x-show="!soundOn"></i>
                </button>

                <button type="button" @click="dropdownOpen = false" aria-label="Close notifications"
                    class="cursor-pointer text-destructive">
                    <i class="ri-close-large-line font-black"></i>
                </button>
            </div>
        </div>

        <ul
            class="custom-scrollbar flex flex-auto flex-col divide-y divide-border/70 overflow-y-auto scrollbar-thin scrollbar-thumb-primary">
            @forelse ($this->items as $item)
                @php($notification = $item['notification'])
                <li wire:key="admin-notification-{{ $notification->id }}"
                    class="relative {{ !$notification->is_seen ? 'bg-primary/5' : '' }}">
                    <a href="{{ $item['url'] }}"
                        wire:click.prevent="openNotification({{ $notification->id }})"
                        class="relative flex gap-3 px-3.5 py-3 pr-10 transition-all hover:bg-gray-200/50 dark:hover:bg-gray-500/20">

                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded text-white shadow-sm {{ $item['color'] }}">
                            <i class="{{ $item['icon'] }} text-lg"></i>
                        </span>

                        <div class="block min-w-0 flex-1">
                            <span
                                class="flex items-center gap-2 text-sm font-semibold text-foreground">
                                <span class="line-clamp-1">{{ $notification->title }}</span>
                                @if (!$notification->is_seen)
                                    <span
                                        class="shrink-0 rounded bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-primary">New</span>
                                @else
                                    <span
                                        class="shrink-0 rounded bg-muted px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-muted-foreground">Read</span>
                                @endif
                            </span>

                            <p class="mt-0.5 line-clamp-2 text-[12px] leading-snug text-foreground/80">
                                {{ $item['detail'] }}
                            </p>

                            <span class="mt-1 inline-block text-[10px] text-muted-foreground">
                                {{ $notification->created_at?->diffForHumans() }}
                            </span>
                        </div>
                    </a>

                    @if (!$notification->is_seen)
                        <button type="button" wire:click="markAsRead({{ $notification->id }})"
                            title="Mark as read" aria-label="Mark notification as read"
                            class="absolute right-2 bottom-2.5 flex h-6 w-6 cursor-pointer items-center justify-center rounded-md bg-primary/10 text-primary transition-colors hover:bg-primary hover:text-white">
                            <i class="ri-check-line text-xs"></i>
                        </button>
                    @endif
                </li>
            @empty
                <li class="flex flex-1 flex-col items-center justify-center gap-1 px-4 py-10 text-center text-muted-foreground">
                    <i class="ri-notification-off-line text-3xl"></i>
                    <span class="text-sm">No notifications yet</span>
                </li>
            @endforelse
        </ul>
    </div>
</div>

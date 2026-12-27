<?php

use App\Models\AddBalance;
use App\Models\OrderList;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Component;

new class extends Component {
    public $totalOrders;
    public $todayOrders;
    public $activeCustomers;
    public $totalRecharge;
    public $guestOrders;
    public $registeredOrders;
    public $pendingOrders;
    public $acceptedOrders;
    public $deliveredOrders;
    public $rejectedOrders;
    public $pendingPayments;
    public $verifiedPayments;
    public $rejectedPayments;
    public $totalOrderValue;

    //-----
    public $currentMonthStart;
    public $currentMonthEnd;

    public $lastMonthStart;
    public $lastMonthEnd;

    public function mount()
    {
        $this->totalOrders = (object) [
            'count' => OrderList::count(),
            'delivered_revenue' => OrderList::where('status', 'delivered')->sum('price'),
        ];
        $this->todayOrders = OrderList::whereDate('created_at', today())->count();
        $this->activeCustomers = OrderList::where('status', 'delivered')->whereNotNull('user_id')->distinct('user_id')->count('user_id');

        $this->totalRecharge = AddBalance::where('status', 'approved')->sum('amount');
        $this->guestOrders = OrderList::where('is_guest', true)->count();
        $this->registeredOrders = OrderList::where('is_guest', false)->count();
        $this->pendingOrders = OrderList::where('status', 'pending')->count();
        $this->acceptedOrders = OrderList::where('status', 'accepted')->count();
        $this->deliveredOrders = OrderList::where('status', 'delivered')->count();
        $this->rejectedOrders = OrderList::where('status', 'rejected')->count();
        $this->pendingPayments = OrderList::where('payment_status', 'pending')->count();
        $this->verifiedPayments = OrderList::where('payment_status', 'verified')->count();
        $this->rejectedPayments = OrderList::where('payment_status', 'rejected')->count();
        $this->totalOrderValue = OrderList::sum('price');

        //------ Date range ----------
        $this->currentMonthStart = Carbon::now()->startOfMonth();
        $this->currentMonthEnd = Carbon::now()->endOfMonth();

        $this->lastMonthStart = Carbon::now()->subMonth()->startOfMonth();
        $this->lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();
    }

    //------- Calculate sell range --------
    public function calculateSellRange()
    {
        $currentMonthSell = OrderList::where('status', 'delivered')
            ->whereBetween('created_at', [$this->currentMonthStart, $this->currentMonthEnd])
            ->sum('price');

        $lastMonthSell = OrderList::where('status', 'delivered')
            ->whereBetween('created_at', [$this->lastMonthStart, $this->lastMonthEnd])
            ->sum('price');

        if ($lastMonthSell == 0) {
            return $currentMonthSell > 0 ? 100 : 0;
        }

        return (($currentMonthSell - $lastMonthSell) / $lastMonthSell) * 100;
    }

    //------- Calculate order range --------
    public function calculateOrderRange()
    {
        $currentMonthOrders = OrderList::where('status', 'delivered')
            ->whereBetween('created_at', [$this->currentMonthStart, $this->currentMonthEnd])
            ->count();
        $lastMonthOrders = OrderList::where('status', 'delivered')
            ->whereBetween('created_at', [$this->lastMonthStart, $this->lastMonthEnd])
            ->count();
        if ($lastMonthOrders == 0) {
            return $currentMonthOrders > 0 ? 100 : 0;
        }

        return (($currentMonthOrders - $lastMonthOrders) / $lastMonthOrders) * 100;
        
    }

    //------- Calculate customer range --------
    public function calculateCustomerRange()
    {
        $currentMonthCustomer = User::where('role', 'user')
            ->whereBetween('created_at', [$this->currentMonthStart, $this->currentMonthEnd])
            ->count();
        $lastMonthCustomer = User::where('role', 'user')
            ->whereBetween('created_at', [$this->lastMonthStart, $this->lastMonthEnd])
            ->count();
        if ($lastMonthCustomer == 0) {
            return $currentMonthCustomer > 0 ? 100 : 0;
        }
        return (($currentMonthCustomer - $lastMonthCustomer) / $lastMonthCustomer) * 100;
    }

    //------- Calculate recharge range --------
    public function calculateRechargeRange()
    {
        $currentMonthRecharge = AddBalance::where('status', 'approved')
            ->whereBetween('created_at', [$this->currentMonthStart, $this->currentMonthEnd])
            ->sum('amount');
        $lastMonthRecharge = AddBalance::where('status', 'approved')
            ->whereBetween('created_at', [$this->lastMonthStart, $this->lastMonthEnd])
            ->sum('amount');

        if ($lastMonthRecharge == 0) {
            return $currentMonthRecharge > 0 ? 100 : 0;
        }
        return (($currentMonthRecharge - $lastMonthRecharge) / $lastMonthRecharge) * 100;
    }
};
?>

<div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <!-- Total Sell -->
    <div
        class="overflow-hidden rounded-2xl border border-border bg-white dark:bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
        <div class="flex items-center gap-3.5">
            <div
                class="grid h-11 w-11 shrink-0 place-items-center rounded-xl shadow-md bg-gradient-to-br from-emerald-400 to-teal-600 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-trending-up h-5 w-5" aria-hidden="true">
                    <path d="M16 7h6v6"></path>
                    <path d="m22 7-8.5 8.5-5-5L2 17"></path>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-muted-foreground">Total Sell</p>
                <p class="whitespace-nowrap font-display text-xl font-bold tracking-tight text-emerald-600">৳
                    {{ number_format($totalOrders->delivered_revenue, 2) }}
                </p>
            </div>
        </div>
        <div class="mt-3 flex items-end justify-between gap-2">
            <p class="text-xs">
                @if ($this->calculateSellRange() > 0)
                    <span class="font-semibold text-emerald-600">↗ {{ round($this->calculateSellRange(), 2) }} %
                    </span>
                @else
                    <span class="font-semibold text-red-600">↘ {{ round($this->calculateSellRange(), 2) }} %
                    </span>
                @endif
                <span class="text-muted-foreground">from last Month</span>
            </p>
        </div>
        <div class="-mx-5 -mb-5 mt-1">
            <svg viewBox="0 0 140 40" preserveAspectRatio="none" class="h-14 w-full">
                <defs>
                    <linearGradient id="spark-0" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#10b981" stop-opacity="0.25"></stop>
                        <stop offset="100%" stop-color="#10b981" stop-opacity="0"></stop>
                    </linearGradient>
                </defs>
                <path d="M0 34 C 12 30, 20 36, 32 28 S 52 20, 64 24 S 86 12, 100 16 S 122 8, 140 10 L 140 40 L 0 40 Z"
                    fill="url(#spark-0)" stroke="none"></path>
                <path d="M0 34 C 12 30, 20 36, 32 28 S 52 20, 64 24 S 86 12, 100 16 S 122 8, 140 10" fill="none"
                    stroke="#10b981" stroke-width="1.5"></path>
            </svg>
        </div>
    </div>

    <!-- Today Orders -->
    <div
        class="overflow-hidden rounded-2xl border border-border bg-white dark:bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
        <div class="flex items-center gap-3.5">
            <div
                class="grid h-11 w-11 shrink-0 place-items-center rounded-xl shadow-md bg-gradient-to-br from-orange-400 to-rose-500 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-calendar-check2 lucide-calendar-check-2 h-5 w-5" aria-hidden="true">
                    <path d="M8 2v4"></path>
                    <path d="M16 2v4"></path>
                    <path d="M21 14V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8"></path>
                    <path d="M3 10h18"></path>
                    <path d="m16 20 2 2 4-4"></path>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-muted-foreground">Today Orders</p>
                <p class="whitespace-nowrap font-display text-xl font-bold tracking-tight text-orange-500">
                    {{ $todayOrders }}</p>
            </div>
        </div>
        <div class="mt-3 flex items-end justify-between gap-2">
            <p class="text-xs">
                @if ($this->calculateOrderRange() > 0)
                    <span class="font-semibold text-emerald-600">↗ {{ round($this->calculateOrderRange(), 2) }} %
                    </span>
                @else
                    <span class="font-semibold text-red-600">↘ {{ round($this->calculateOrderRange(), 2) }} %
                    </span>
                @endif
                <span class="text-muted-foreground">from last month</span>
            </p>
        </div>
        <div class="-mx-5 -mb-5 mt-1">
            <svg viewBox="0 0 140 40" preserveAspectRatio="none" class="h-14 w-full">
                <defs>
                    <linearGradient id="spark-1" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#f97316" stop-opacity="0.25"></stop>
                        <stop offset="100%" stop-color="#f97316" stop-opacity="0"></stop>
                    </linearGradient>
                </defs>
                <path d="M0 30 C 14 26, 24 34, 38 28 S 60 18, 76 24 S 100 30, 116 20 S 130 14, 140 16 L 140 40 L 0 40 Z"
                    fill="url(#spark-1)" stroke="none"></path>
                <path d="M0 30 C 14 26, 24 34, 38 28 S 60 18, 76 24 S 100 30, 116 20 S 130 14, 140 16" fill="none"
                    stroke="#f97316" stroke-width="1.5"></path>
            </svg>
        </div>
    </div>

    <!-- Active User -->
    <div
        class="overflow-hidden rounded-2xl border border-border bg-white dark:bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
        <div class="flex items-center gap-3.5">
            <div
                class="grid h-11 w-11 shrink-0 place-items-center rounded-xl shadow-md bg-gradient-to-br from-sky-400 to-blue-600 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-users h-5 w-5" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <path d="M16 3.128a4 4 0 0 1 0 7.744"></path>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-muted-foreground">Active Users</p>
                <p class="whitespace-nowrap font-display text-xl font-bold tracking-tight text-blue-600">
                    {{ $activeCustomers }}</p>
            </div>
        </div>
        <div class="mt-3 flex items-end justify-between gap-2">
            <p class="text-xs">
                @if ($this->calculateCustomerRange() > 0)
                    <span class="font-semibold text-emerald-600">↗{{ round($this->calculateCustomerRange(), 2) }} %
                    </span>
                @else
                    <span class="font-semibold text-red-600">↘{{ round($this->calculateCustomerRange(), 2) }} %
                    </span>
                @endif
                <span class="text-muted-foreground">from last
                    month</span>
            </p>
        </div>
        <div class="-mx-5 -mb-5 mt-1"><svg viewBox="0 0 140 40" preserveAspectRatio="none" class="h-14 w-full">
                <defs>
                    <linearGradient id="spark-2" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.25"></stop>
                        <stop offset="100%" stop-color="#3b82f6" stop-opacity="0"></stop>
                    </linearGradient>
                </defs>
                <path d="M0 32 C 12 28, 22 34, 34 26 S 54 16, 68 22 S 90 30, 104 18 S 126 6, 140 10 L 140 40 L 0 40 Z"
                    fill="url(#spark-2)" stroke="none"></path>
                <path d="M0 32 C 12 28, 22 34, 34 26 S 54 16, 68 22 S 90 30, 104 18 S 126 6, 140 10" fill="none"
                    stroke="#3b82f6" stroke-width="1.5"></path>
            </svg></div>
    </div>

    <!-- Customer Recharge -->
    <div
        class="overflow-hidden rounded-2xl border border-border bg-white dark:bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
        <div class="flex items-center gap-3.5">
            <div
                class="grid h-11 w-11 shrink-0 place-items-center rounded-xl shadow-md bg-gradient-to-br from-fuchsia-500 to-purple-600 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" class="lucide lucide-badge-dollar-sign h-5 w-5" aria-hidden="true">
                    <path
                        d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z">
                    </path>
                    <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path>
                    <path d="M12 18V6"></path>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-muted-foreground">Customer Recharge</p>
                <p class="whitespace-nowrap font-display text-xl font-bold tracking-tight text-fuchsia-600">৳
                    {{ number_format($totalRecharge) }}</p>
            </div>
        </div>
        <div class="mt-3 flex items-end justify-between gap-2">
            <p class="text-xs">
                @if ($this->calculateRechargeRange() > 0)
                    <span class="font-semibold text-emerald-600">↗{{ round($this->calculateRechargeRange(), 2) }} %
                    </span>
                @else
                    <span class="font-semibold text-red-600">↘{{ round($this->calculateRechargeRange(), 2) }} %
                    </span>
                @endif
                <span class="text-muted-foreground">from last month</span>
            </p>
        </div>
        <div class="-mx-5 -mb-5 mt-1">
            <svg viewBox="0 0 140 40" preserveAspectRatio="none" class="h-14 w-full">
                <defs>
                    <linearGradient id="spark-3" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#a855f7" stop-opacity="0.25"></stop>
                        <stop offset="100%" stop-color="#a855f7" stop-opacity="0"></stop>
                    </linearGradient>
                </defs>
                <path d="M0 30 C 14 34, 24 24, 38 28 S 58 34, 74 22 S 96 14, 112 18 S 130 8, 140 10 L 140 40 L 0 40 Z"
                    fill="url(#spark-3)" stroke="none" data-tsd-source="/src/routes/index.tsx:176:7"></path>
                <path d="M0 30 C 14 34, 24 24, 38 28 S 58 34, 74 22 S 96 14, 112 18 S 130 8, 140 10" fill="none"
                    stroke="#a855f7" stroke-width="1.5"></path>
            </svg>
        </div>
    </div>
</div>

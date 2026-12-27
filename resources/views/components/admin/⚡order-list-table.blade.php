<?php

use App\Models\OrderList;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;
    public $selectStatus = 'all';
    public $order_id = '';

    public function selectedStatus($status)
    {
        $this->selectStatus = $status;
    }

    protected $listeners = ['refresh-table' => 'refresh'];

    public function refresh()
    {
        $this->orderList();
    }

    public function orderList()
    {
        return OrderList::query()
            ->with(['paymentMethod', 'user'])
            ->when($this->selectStatus === 'guest', function ($query) {
                $query->where('is_guest', true);
            })
            ->when($this->selectStatus === 'registered', function ($query) {
                $query->where('is_guest', false);
            })
            ->when(in_array($this->selectStatus, ['pending', 'accepted', 'delivered', 'rejected'], true), function ($query) {
                $query->where('status', $this->selectStatus);
            })
            ->when(in_array($this->selectStatus, ['payment_pending', 'payment_verified', 'payment_rejected'], true), function ($query) {
                $status = str_replace('payment_', '', $this->selectStatus);
                $query->where('payment_status', $status);
            })
            ->when($this->order_id !== '', function ($query) {
                $search = trim($this->order_id);

                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('order_id', 'like', '%' . $search . '%')
                        ->orWhere('offer_number', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('id', 'desc')
            ->paginate(50);
    }
};
?>

<div class="space-y-10">
    <!-- Order Filter Area -->
    <div class="card px-4 py-3">
        <div class="flex justify-between items-center flex-col lg:flex-row">
            <!-- Search Form -->
            <div class="w-full md:w-1/3 relative overflow-hidden">
                <!-- Search Input -->
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"><i
                        class="ri-search-2-line"></i></span>
                <input type="search" wire:model.live="order_id" class="default-input pl-8 focus:ring-0"
                    placeholder="Search by order ID or offer number..."
                    aria-label="Search orders by order ID or offer number">
            </div>

            <!-- Separate Filter Dropdowns -->
            <div class="mt-4 flex w-full flex-col gap-2 md:mt-0 md:w-auto md:flex-row md:items-center">
                @php
                    $filterDropdowns = [
                        'general' => [
                            'label' => 'General',
                            'icon' => 'ri-user-settings-line',
                            'filters' => [
                                ['all', 'All Orders', 'ri-stack-line'],
                                ['guest', 'Guest Orders', 'ri-user-smile-line'],
                                ['registered', 'Registered Orders', 'ri-user-line'],
                            ],
                        ],
                        'order' => [
                            'label' => 'Order Status',
                            'icon' => 'ri-list-check-2',
                            'filters' => [
                                ['pending', 'Pending', 'ri-loader-4-line'],
                                ['accepted', 'Accepted', 'ri-checkbox-circle-line'],
                                ['delivered', 'Delivered', 'ri-truck-line'],
                                ['rejected', 'Rejected', 'ri-close-circle-line'],
                            ],
                        ],
                        'payment' => [
                            'label' => 'Payment Status',
                            'icon' => 'ri-wallet-3-line',
                            'filters' => [
                                ['payment_pending', 'Payment Pending', 'ri-time-line'],
                                ['payment_verified', 'Payment Verified', 'ri-checkbox-circle-line'],
                                ['payment_rejected', 'Payment Rejected', 'ri-close-circle-line'],
                            ],
                        ],
                    ];
                @endphp

                @foreach ($filterDropdowns as $dropdownKey => $dropdown)
                    @php
                        $selectedFilter = collect($dropdown['filters'])->first(fn ($filter) => $filter[0] === $selectStatus);
                        $buttonLabel = $selectedFilter ? $selectedFilter[1] : $dropdown['label'];
                        $hasActiveFilter = $selectedFilter !== null;
                    @endphp
                    <div x-data="{ open: false }"
                        @click.outside="open = false"
                        @keydown.escape.window="open = false"
                        class="relative w-full md:w-auto">
                        <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            aria-haspopup="menu"
                            @class([
                                'flex w-full cursor-pointer items-center justify-between gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm font-semibold shadow-sm transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 md:w-44',
                                'border-primary/40 bg-primary/10 text-primary shadow-primary/10' => $hasActiveFilter,
                                'border-border bg-background text-foreground hover:border-primary/40 hover:shadow-md' => ! $hasActiveFilter,
                            ])>
                            <span class="flex min-w-0 items-center gap-2">
                                <i class="{{ $dropdown['icon'] }} text-base"></i>
                                <span class="truncate">{{ $buttonLabel }}</span>
                            </span>
                            <i class="ri-arrow-down-s-line text-lg transition-transform duration-200"
                                :class="open ? 'rotate-180 text-primary' : 'text-muted-foreground'"></i>
                        </button>

                        <div x-cloak x-show="open"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                            class="absolute left-0 z-40 mt-2 w-full origin-top-left rounded-2xl border border-border bg-card p-2 shadow-2xl shadow-black/10 md:w-64"
                            role="menu">
                            <div class="px-2 pb-1 pt-1 text-[10px] font-bold uppercase tracking-[0.16em] text-muted-foreground">
                                {{ $dropdown['label'] }}
                            </div>
                            <div class="space-y-0.5">
                                @foreach ($dropdown['filters'] as [$value, $label, $icon])
                                    <button type="button"
                                        wire:click="selectedStatus('{{ $value }}')"
                                        @click="open = false"
                                        class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-medium transition-all duration-150 {{ $selectStatus === $value ? 'bg-primary text-primary-foreground shadow-sm' : 'text-foreground hover:bg-primary/8 hover:text-primary' }}"
                                        role="menuitem">
                                        <i class="{{ $icon }} text-base"></i>
                                        <span class="flex-1">{{ $label }}</span>
                                        @if ($selectStatus === $value)
                                            <i class="ri-check-line text-base"></i>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <!-- Order Filter Area -->


    <!-- Order List -->
    <div class="card px-4 py-3">
        @if ($this->orderList()->count() > 0)
            <!-- Order List -->
            <div
                class="overflow-x-auto w-full border border-border rounded-md scrollbar-thin scrollbar-thumb-primary scrollbar-track-transparent">
                <table class="w-full table-auto">
                    <!-- Table Header -->
                    <thead>
                        <tr class="bg-muted text-foreground text-sm font-semibold text-left">
                            <th class="px-3 py-4 pl-5 whitespace-nowrap">No.</th>
                            <th class="px-3 py-4 whitespace-nowrap">Order ID</th>
                            <th class="px-3 py-4 whitespace-nowrap">Customer</th>
                            <th class="px-3 py-4 whitespace-nowrap">Title</th>
                            <th class="px-3 py-4 whitespace-nowrap">Payment</th>
                            <th class="px-3 py-4 whitespace-nowrap">Order Date</th>
                            <th class="px-3 py-4 whitespace-nowrap">Price</th>
                            <th class="px-3 py-4 whitespace-nowrap">Status</th>
                            <th class="px-3 py-4 whitespace-nowrap text-center">Actions</th>
                        </tr>
                    </thead>
                    <!-- Table Body -->
                    <tbody>

                        @foreach ($this->orderList() as $key => $item)
                            <tr
                                class="border-y border-border odd:bg-background text-foreground/80 font-normal tracking-wide text-sm">
                                <td class="px-3 py-4 pl-5 whitespace-nowrap">{{ $key + 1 }}</td>
                                <td class="px-3 py-4 whitespace-nowrap">
                                    <span
                                        class="font-semibold text-sm tracking-wide px-2 py-1 bg-primary/10 text-primary rounded whitespace-nowrap">#{{ $item->order_id }}</span>
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap">
                                    <span class="block font-semibold">{{ $item->customer_name ?: ($item->user?->name ?: 'Guest') }}</span>
                                    @if ($item->is_guest)
                                        <span class="mt-1 inline-block rounded bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-600">Guest Order</span>
                                    @else
                                        <span class="mt-1 inline-block rounded bg-sky-500/10 px-2 py-0.5 text-xs font-semibold text-sky-600">Registered User</span>
                                    @endif
                                    @if ($item->customer_phone)
                                        <span class="mt-1 block text-xs">{{ $item->customer_phone }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4">
                                    <span class="text-sm font-semibold">{{ $item->title }}</span>
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap">
                                    <span class="block text-xs font-semibold">{{ $item->paymentMethod?->name ?: 'Wallet / N/A' }}</span>
                                    <span class="block text-xs">TRX: {{ $item->transaction_id ?: '—' }}</span>
                                    <span class="mt-1 inline-block rounded px-2 py-0.5 text-xs font-semibold {{ $item->payment_status === 'verified' ? 'bg-emerald-500/10 text-emerald-600' : ($item->payment_status === 'rejected' ? 'bg-red-500/10 text-red-600' : 'bg-amber-500/10 text-amber-600') }}">{{ ucfirst($item->payment_status) }}</span>
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap">
                                    <span
                                        class="text-sm font-semibold tracking-wide bg-sky-500/10 text-sky-500 rounded px-2 py-1 whitespace-nowrap">
                                        {{ $item->created_at->format('d-m-Y') }}
                                    </span>
                                    <br>
                                    <span
                                        class="text-xs font-medium text-white tracking-wide bg-sky-500 rounded px-2 py-1 whitespace-nowrap mt-2 inline-block">
                                        <i class="ri-time-line"></i> {{ $item->created_at->diffForHumans() }}
                                    </span>
                                </td>
                                <td class="px-3 py-4 whitespace-nowrap">৳ {{ number_format($item->price, 2) }}</td>
                                <td class="px-3 py-4 whitespace-nowrap">

                                    {!! statusBadge($item->status) !!}

                                </td>
                                <td class="px-3 py-4 text-center whitespace-nowrap">
                                    <div class="flex gap-2 justify-center">

                                        <a href="{{ route('admin.order-details', $item->order_id) }}"
                                            class="px-2.5 py-1.5 rounded bg-sky-500 text-sm text-white shadow-[0_2px_5px] shadow-sky-500/50 hover:shadow-none hover:bg-transparent hover:text-sky-500 border border-sky-500 font-normal transition-colors duration-200 cursor-pointer whitespace-nowrap">
                                            <i class="ri-eye-line"></i>
                                            View
                                        </a>

                                        <button onclick="confirmDelete({{ $item->id }}, 'order_lists')"
                                            class="px-2.5 py-1.5 rounded bg-red-500 text-sm text-white shadow-[0_2px_5px] shadow-red-500/50 hover:shadow-none hover:bg-transparent hover:text-red-500 border border-red-500 font-normal transition-colors duration-200 cursor-pointer whitespace-nowrap">
                                            <i class="ri-delete-bin-line"></i>
                                            Delete
                                        </button>

                                    </div>
                                </td>
                            </tr>
                        @endforeach

                    </tbody>
                </table>
            </div>

            <div class="mt-5 px-2">
                {{ $this->orderList()->links() }}
            </div>
        @else
            <div class="text-center py-10">
                <i class="ri-search-line text-4xl text-gray-400"></i>
                <p class="mt-2 text-gray-500">No orders found</p>
            </div>
        @endif
    </div>
</div>

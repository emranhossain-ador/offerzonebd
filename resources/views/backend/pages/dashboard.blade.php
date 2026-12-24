@extends('backend.partials.admin-app')

@section('content')
    <!-- Title -->
    <div class="">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Overview</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Welcome back, here's what's happening today.</p>
    </div>

    <livewire:admin.dashboard-overview />




    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- Recent Orders -->
        <div class="card lg:col-span-2 h-fit">
            <div class="card-header">
                <h1 class="text-foreground">Recent Orders</h1>
            </div>
            <div class="card-body p-0!">
                <!-- Table or content can go here -->
                <div
                    class="overflow-x-auto w-full border border-border rounded-t-none rounded-md scrollbar-thin scrollbar-thumb-primary scrollbar-track-transparent">
                    <table class="w-full table-auto">
                        <!-- Table Header -->
                        <thead>
                            <tr class="bg-muted text-foreground text-sm font-semibold text-left divide-x divide-border">
                                <th class="px-3 py-4 whitespace-nowrap">Order ID</th>
                                <th class="px-3 py-4 whitespace-nowrap">Title</th>
                                <th class="px-3 py-4 whitespace-nowrap">Price</th>
                                <th class="px-3 py-4 whitespace-nowrap">Status</th>
                                <th class="px-3 py-4 whitespace-nowrap">Time</th>
                            </tr>
                        </thead>
                        <!-- Table Body -->
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <!-- Example Row -->
                                <tr
                                    class="border-y border-border odd:bg-background text-foreground/80 font-normal tracking-wide text-sm divide-x divide-border">
                                    <td class="px-3 py-4 whitespace-nowrap">
                                        <span
                                            class="font-semibold text-sm tracking-wide px-2 py-1 bg-primary/10 text-primary rounded whitespace-nowrap">#{{ $order->order_id }}</span>
                                    </td>
                                    <td class="px-3 py-4">
                                        <h3 class="text-sm">{{ $order->title }} Diamonds</h3>
                                    </td>
                                    <td class="px-3 py-4 whitespace-nowrap">৳ {{ $order->price }}</td>
                                    <td class="px-3 py-4 whitespace-nowrap">
                                        {!! statusBadge($order->status) !!}
                                    </td>
                                    <td class="px-3 py-4 whitespace-nowrap">
                                        <label for="status-1" class="px-2 py-1 font-semibold text-xs tracking-wide">
                                            <i class="ri-time-line"></i> {{ $order->created_at->diffForHumans() }}
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


        <div class="h-fit space-y-3">

            <!-- Top Offers -->
            <div class="card h-fit">
                <div class="card-body">
                    <div class="mb-3">
                        <h1 class="text-foreground">Top Offers</h1>
                        <span class="text-sm text-muted-foreground">Best selling this month</span>
                    </div>
                    <!-- Table or content can go here -->
                    <ul class="mt-5 space-y-5">
                        @foreach ($bestSellingSimProducts as $product)
                            <li class="flex items-center gap-3">
                                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-100 text-red-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-flame h-5 w-5"
                                        aria-hidden="true">
                                        <path
                                            d="M12 3q1 4 4 6.5t3 5.5a1 1 0 0 1-14 0 5 5 0 0 1 1-3 1 1 0 0 0 5 0c0-2-1.5-3-1.5-5q0-2 2.5-4">
                                        </path>
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-baseline justify-between gap-2 text-sm">
                                        <span class="min-w-0 truncate font-medium text-foreground">
                                            {{ $product->sim_package->title }}</span>
                                        <span class="shrink-0 text-xs font-semibold text-muted-foreground">
                                            {{ $product->total_sales }}</span>
                                    </div>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                                        <div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-purple-500"
                                            style="width:{{ $totalOrders > 0 ? (($product->total_sales / $totalOrders) * 100) : 0 }}%">
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach

                    </ul>

                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="rounded-2xl border border-border bg-white dark:bg-card p-4 shadow-sm">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total SIM Packages</p>
                    <div class="mt-2 flex items-center justify-between">
                        <p class="font-display text-2xl font-bold text-violet-600">{{ $totalPack }}</p>
                        <div
                            class="grid h-10 w-10 place-items-center rounded-full bg-violet-100 dark:bg-violet-800/20 text-violet-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-tag h-4.5 w-4.5" aria-hidden="true">
                                <path
                                    d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z">
                                </path>
                                <circle cx="7.5" cy="7.5" r=".5" fill="currentColor"></circle>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="rounded-2xl border border-border bg-white dark:bg-card p-4 shadow-sm">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Users</p>
                    <div class="mt-2 flex items-center justify-between">
                        <p class="font-display text-2xl font-bold text-foreground">{{ $customer }}</p>
                        <div
                            class="grid h-10 w-10 place-items-center rounded-full bg-emerald-100 dark:bg-emerald-700/10 text-emerald-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-users h-4.5 w-4.5" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <path d="M16 3.128a4 4 0 0 1 0 7.744"></path>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div>
@endsection

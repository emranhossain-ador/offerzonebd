@php
    $typeOptions = [
        'all' => ['label' => 'All', 'icon' => 'ri-stack-line'],
        'internet' => ['label' => 'Internet', 'icon' => 'ri-wifi-line'],
        'minute' => ['label' => 'Minute', 'icon' => 'ri-phone-line'],
        'bundle' => ['label' => 'Bundle', 'icon' => 'ri-gift-2-line'],
    ];

    $operatorImages = [
        'gp' => 'assets/images/gp-filter.png',
        'robi' => 'assets/images/robi.png',
        'airtel' => 'assets/images/airtel-filter.png',
        'bl' => 'assets/images/bl-filter.png',
        'teletalk' => 'assets/images/tt-filter.png',
    ];

    $resolveOperatorImage = function (string $slug) use ($operatorImages): string {
        return asset($operatorImages[$slug] ?? 'assets/images/operator/' . $slug . '.webp');
    };

    $typeLabel = function (string $type) use ($typeOptions): string {
        return $typeOptions[$type]['label'] ?? ucfirst($type);
    };
@endphp

<div>
    <main class="wrapper">
        <section class="relative mx-auto max-w-7xl px-4 pb-10 pt-6 sm:px-6 sm:pb-14 sm:pt-10">
            <div class="mx-auto max-w-3xl text-center">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-primary/20 bg-primary/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-primary">
                    <i class="ri-fire-fill text-sm"></i>
                    Drive Offers
                </span>
                <h1 class="mt-4 text-2xl font-bold tracking-tight text-foreground sm:text-3xl md:text-4xl">
                    Best SIM <span class="gradient-text">Drive Packages</span>
                </h1>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">
                    Choose your operator, pick the right offer, and get the best drive package at the best price.
                </p>
            </div>

            <div
                class="mx-auto mt-8 max-w-5xl rounded-2xl border border-border bg-card/80 p-4 shadow-sm backdrop-blur-sm sm:mt-10 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-foreground sm:text-base">Select operator</h2>
                        <p class="mt-0.5 text-xs text-muted-foreground sm:text-sm">Browse offers by your SIM operator.
                        </p>
                    </div>
                    <span
                        class="hidden rounded-full bg-muted px-3 py-1 text-xs font-medium text-muted-foreground sm:inline-flex">
                        {{ $packages->count() }} {{ \Illuminate\Support\Str::plural('offer', $packages->count()) }}
                    </span>
                </div>

                <div class="mt-5">
                    {{-- Mobile: dropdown --}}
                    <div class="sm:hidden" x-data="{ open: false }" @click.outside="open = false"
                        @keydown.escape.window="open = false">
                        <label class="mb-2 block text-xs font-medium text-muted-foreground">Choose operator</label>
                        <div class="relative">
                            <button type="button" @click="open = !open"
                                class="flex w-full items-center gap-3 rounded-xl border border-border bg-background px-3 py-3 text-left shadow-sm transition duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                :class="open ? 'border-primary ring-2 ring-primary/20' : ''" aria-haspopup="listbox"
                                :aria-expanded="open.toString()">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border bg-muted/60 p-1">
                                    @if ($selectedOperator)
                                        <img src="{{ $resolveOperatorImage($selectedOperator->slug) }}"
                                            alt="{{ $selectedOperator->name }}" class="h-full w-full object-contain">
                                    @else
                                        <i class="ri-sim-card-line text-lg text-muted-foreground"></i>
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-foreground">
                                        {{ $selectedOperator?->name ?? 'Select operator' }}
                                    </span>
                                    <span class="block text-[11px] text-muted-foreground">
                                        {{ $selectedOperator && $selectedOperator->status !== 'active' ? 'Currently unavailable' : 'Tap to change operator' }}
                                    </span>
                                </span>
                                <i class="ri-arrow-down-s-line shrink-0 text-xl text-muted-foreground transition-transform duration-300"
                                    :class="open ? 'rotate-180 text-primary' : ''"></i>
                            </button>

                            <div x-show="open" x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.98]"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]" x-cloak
                                class="absolute left-0 right-0 z-20 mt-2 origin-top h-52 overflow-x-hidden overflow-y-auto rounded-xl border border-border bg-card p-1.5 shadow-lg"
                                role="listbox">
                                @forelse ($operators as $op)
                                    <button type="button" wire:key="mobile-operator-{{ $op->slug }}"
                                        @click="$wire.filterByOperator('{{ $op->slug }}'); open = false"
                                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left transition duration-150"
                                        :class="'{{ $operator }}'
                                        === '{{ $op->slug }}' ? 'bg-primary/10 text-foreground' :
                                            'hover:bg-muted/70 text-foreground'">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border bg-background p-1">
                                            <img src="{{ $resolveOperatorImage($op->slug) }}"
                                                alt="{{ $op->name }}" class="h-full w-full object-contain">
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium">{{ $op->name }}</span>
                                            @if ($op->status !== 'active')
                                                <span class="block text-[11px] text-amber-600">Currently off</span>
                                            @endif
                                        </span>
                                        @if ($operator === $op->slug)
                                            <span
                                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                                <i class="ri-check-line text-sm"></i>
                                            </span>
                                        @else
                                            <span class="h-6 w-6 shrink-0"></span>
                                        @endif
                                    </button>
                                @empty
                                    <div class="px-3 py-4 text-center text-sm text-muted-foreground">
                                        No operators available right now.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    {{-- Desktop: operator buttons --}}
                    <div class="hidden items-center justify-evenly gap-3 sm:flex">
                        @forelse ($operators as $op)
                            <button type="button" wire:key="operator-{{ $op->slug }}"
                                wire:click="filterByOperator('{{ $op->slug }}')" @class([
                                    'group relative flex w-full flex-col items-center justify-center gap-2 cursor-pointer rounded-xl border px-3 py-4 text-center transition duration-200',
                                    'border-primary bg-primary/10 ring-1 ring-primary/30 shadow-sm' =>
                                        $operator === $op->slug,
                                    'border-border bg-background/70 hover:border-primary/40 hover:bg-primary/5' =>
                                        $operator !== $op->slug,
                                ])>
                                <span @class([
                                    'flex h-14 w-14 items-center justify-center rounded-xl border p-1.5 transition',
                                    'border-primary/20 bg-card' => $operator === $op->slug,
                                    'border-border bg-muted/60 group-hover:border-primary/20' =>
                                        $operator !== $op->slug,
                                ])>
                                    <img src="{{ $resolveOperatorImage($op->slug) }}" alt="{{ $op->name }}"
                                        class="h-full w-full object-contain" loading="lazy">
                                </span>
                                <span class="w-full truncate text-sm font-medium text-foreground">
                                    {{ $op->name }}
                                </span>
                                @if ($op->status !== 'active')
                                    <span
                                        class="absolute right-2 top-2 rounded-full bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-600">
                                        Off
                                    </span>
                                @endif
                            </button>
                        @empty
                            <div
                                class="col-span-full rounded-xl border border-dashed border-border px-4 py-8 text-center text-sm text-muted-foreground">
                                No operators available right now.
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="mt-6 border-t border-border pt-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm font-medium text-foreground">Filter by type</p>
                        <div
                            class="flex gap-2 overflow-x-auto pb-1 sm:pb-0 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            @foreach ($typeOptions as $key => $option)
                                <button type="button" wire:key="type-{{ $key }}"
                                    wire:click="filterByType('{{ $key }}')" @class([
                                        'inline-flex shrink-0 items-center gap-1.5 cursor-pointer rounded-lg border px-3 py-2 text-sm font-medium transition duration-200',
                                        'border-primary bg-primary text-primary-foreground shadow-sm' =>
                                            $type === $key,
                                        'border-border bg-background text-muted-foreground hover:border-primary/40 hover:text-foreground' =>
                                            $type !== $key,
                                    ])>
                                    <i class="{{ $option['icon'] }} text-base"></i>
                                    <span>{{ $option['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="mx-auto mt-8 max-w-5xl">
                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-primary">Available offers</p>
                        <h2 class="mt-1 text-lg font-semibold text-foreground sm:text-xl">
                            {{ $selectedOperator?->name ?? 'Operator' }} drive packages
                        </h2>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Showing <span class="font-semibold text-foreground">{{ $packages->count() }}</span>
                        {{ \Illuminate\Support\Str::plural('result', $packages->count()) }}
                    </p>
                </div>

                @if ($selectedOperator && $selectedOperator->status !== 'active')
                    <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-6 text-center sm:p-8">
                        <div
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/15 text-amber-600">
                            <i class="ri-calendar-schedule-line text-2xl"></i>
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-foreground">This operator is currently unavailable
                        </h3>
                        <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-muted-foreground">
                            {{ $selectedOperator->off_reason ?: 'Offers for this operator are temporarily paused. Please check another operator.' }}
                        </p>
                    </div>
                @elseif ($packages->isEmpty())
                    <div class="rounded-2xl border border-dashed border-border bg-card/60 p-8 text-center sm:p-12">
                        <div
                            class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <i class="ri-search-line text-2xl"></i>
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-foreground">No offers found</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted-foreground">
                            There are no drive offers for this filter right now. Try another operator or package type.
                        </p>
                        <button type="button" wire:click="filterByType('all')"
                            class="mt-5 inline-flex items-center gap-2 rounded-lg border border-border bg-background px-4 py-2 text-sm font-medium text-foreground transition hover:border-primary/40 hover:text-primary">
                            <i class="ri-refresh-line"></i>
                            Clear type filter
                        </button>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        @foreach ($packages as $key => $package)
                            <button type="button" wire:key="package-{{ $package->id }}"
                                wire:click="openPurchaseModal({{ $package->id }})"
                                aria-label="Select {{ $package->title }}"
                                class="flex items-center w-full gap-2 md:gap-3.5 cursor-pointer rounded-2xl border border-border bg-card/70 p-1.5 md:p-3 backdrop-blur-xl transition hover:border-primary/40 shadow-sm hover:shadow-none animate-fade-up text-left"
                                style="animation-delay: {{ $key * 100 }}ms;">
                                <div class="h-12 w-12 shrink-0 rounded-xl border border-border/80 bg-border/30">
                                    <img src="{{ asset('assets/images/operator/' . $package->operator . '.webp') }}"
                                        alt="{{ $selectedOperator?->name ?? $package->operator }}"
                                        class="h-full w-full object-cover rounded-lg" loading="lazy">
                                </div>

                                <div class="flex-1 text-left flex flex-col">
                                    <p class="font-display text-sm font-semibold line-clamp-1">{{ $package->title }}</p>

                                    <div class="mt-1 flex w-full justify-between items-center gap-1.5 text-xs">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="rounded-full font-medium bg-gray-200/70 dark:bg-gray-300/10 px-2 py-1 text-foreground/60">
                                                {{ $package->validity }} দিন
                                            </span>
                                            <span
                                                class="rounded-full bg-primary-glow/15 px-2 py-0.5 font-semibold text-primary-glow truncate">
                                                {{ $typeLabel($package->type) }}
                                            </span>
                                        </div>
                                        <p
                                            class="font-display text-base md:text-lg font-bold tabular-nums text-primary tracking-wide">
                                            ৳{{ number_format((float) $package->price, 0) }}
                                        </p>
                                    </div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endif

                <p class="mt-6 text-center text-xs leading-relaxed text-muted-foreground sm:text-sm">
                    Prices and availability may change. Final payment submission is subject to admin verification.
                </p>
            </div>
        </section>
    </main>

    @include('frontend.inc.footer')

    @include('frontend.components.package-purchase-modal')
</div>

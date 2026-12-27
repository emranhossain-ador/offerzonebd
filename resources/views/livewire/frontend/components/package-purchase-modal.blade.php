@php
    // Computed properties are not automatically passed to included Blade partials.
    $purchasePackage = $selectedPackage ?? $this->selectedPackage;
    $purchaseMethod = $selectedPaymentMethod ?? $this->selectedPaymentMethod;
    $availableMethods = $paymentMethods ?? $this->paymentMethods;
    $canProceed = $canProceedToPaymentStep ?? $this->canProceedToPaymentStep;
    $canConfirm = $canConfirmPackagePurchase ?? $this->canConfirmPackagePurchase;

    $purchasePrice = (float) ($purchasePackage?->price ?? 0);
    $purchaseMethodConfig = $purchaseMethod ? paymentMethodConfig($purchaseMethod->name) : null;
    $detectedOperator = operatorByMobilePrefix($mobileNumber);
    $operatorNames = $operatorNames ?? collect();
    $operatorLabel = $purchasePackage
        ? ($operatorNames->get($purchasePackage->operator) ?? ucfirst($purchasePackage->operator))
        : '';

    $packageValidity = trim((string) ($purchasePackage?->validity ?? ''));
    $validityLabel = $packageValidity !== '' && ! str_contains(mb_strtolower($packageValidity), 'দিন')
        ? $packageValidity . ' দিন'
        : $packageValidity;

    // Only display discount/savings when the backend actually provides them.
    $originalPrice = data_get($purchasePackage, 'original_price');
    $discountPercent = data_get($purchasePackage, 'discount');
    $hasOriginalPrice = is_numeric($originalPrice) && (float) $originalPrice > $purchasePrice;
    $savings = $hasOriginalPrice ? (float) $originalPrice - $purchasePrice : null;
@endphp

<div x-data="{
        closing: false,
        requestClose() {
            if (! $wire.purchaseModalOpen || this.closing) return;
            this.closing = true;
            // Keep the modal contents mounted during the 200ms exit transition,
            // then clear the Livewire state once the fade-out has completed.
            Promise.resolve($wire.closePurchaseModal()).finally(() => {
                setTimeout(() => {
                    $wire.finishClosePurchaseModal();
                    this.closing = false;
                }, 260);
            });
        }
     }"
    x-cloak
    x-show="$wire.purchaseModalOpen"
    x-transition:enter="transition-[opacity] ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-[opacity] ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    x-on:keydown.escape.window="if ($wire.purchaseModalOpen) requestClose()"
    class="fixed inset-0 z-50 flex items-center justify-center p-0 sm:p-4 h-dvh sm:h-full"
    role="dialog"
    aria-modal="true"
    aria-labelledby="purchase-modal-title">

    <!-- Backdrop -->
    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-md" @click="requestClose()" aria-hidden="true"></div>

    <!-- Modal Panel: Dashboard-matched enter/exit easing, pure fade-out on close (no shrinking) -->
    <div x-show="$wire.purchaseModalOpen"
        x-transition:enter="transition-[opacity,transform] ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 scale-[0.98] sm:translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition-[opacity,transform] ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-0 scale-100"
        class="relative z-10 flex max-h-dvh sm:max-h-[90dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl sm:rounded-2xl border border-border bg-card shadow-2xl">

        <!-- Gradient Header -->
        <div class="relative shrink-0 overflow-hidden bg-linear-to-r from-violet-600 via-indigo-600 to-cyan-500 px-4 pt-3.5 pb-3 sm:px-6 sm:pt-5 sm:pb-4">
            <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -bottom-12 right-12 h-24 w-24 rounded-full bg-white/10"></div>

            <div class="relative flex items-center gap-3">
                <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/15 text-white shadow-lg backdrop-blur-md">
                    <i class="ri-shopping-bag-3-line text-xl sm:text-2xl" aria-hidden="true"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 id="purchase-modal-title" class="truncate text-base sm:text-lg font-bold text-white">
                        Complete Your Purchase
                    </h2>
                    <p class="text-xs text-white/80">
                        {{ $purchaseStep === 1 ? 'Confirm number & choose a payment method' : 'Send payment, then submit your transaction ID' }}
                    </p>
                </div>
                <button type="button" @click="requestClose()"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-white/20 bg-white/10 text-white transition-all hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 cursor-pointer"
                    aria-label="Close purchase modal">
                    <i class="ri-close-line text-xl" aria-hidden="true"></i>
                </button>
            </div>

            <!-- Step Indicator -->
            <div class="relative mt-3.5 flex items-center gap-2 sm:mt-4 sm:gap-3" aria-label="Purchase progress">
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <span @class([
                        'flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold transition-all duration-300',
                        'bg-white text-indigo-700 shadow-sm' => $purchaseStep === 1,
                        'bg-white/25 text-white' => $purchaseStep !== 1,
                    ])>
                        @if ($purchaseStep > 1)
                            <i class="ri-check-line text-sm" aria-hidden="true"></i>
                        @else
                            1
                        @endif
                    </span>
                    <span class="text-[11px] sm:text-xs font-semibold {{ $purchaseStep === 1 ? 'text-white' : 'text-white/70' }}">
                        Mobile &amp; Method
                    </span>
                </div>

                <span class="h-0.5 flex-1 rounded-full transition-colors duration-300 {{ $purchaseStep === 2 ? 'bg-white' : 'bg-white/25' }}"></span>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <span @class([
                        'flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold transition-all duration-300',
                        'bg-white text-indigo-700 shadow-sm' => $purchaseStep === 2,
                        'bg-white/25 text-white' => $purchaseStep !== 2,
                    ])>2</span>
                    <span class="text-[11px] sm:text-xs font-semibold {{ $purchaseStep === 2 ? 'text-white' : 'text-white/70' }}">
                        Payment
                    </span>
                </div>
            </div>
        </div>

        <!-- Scrollable Body -->
        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 py-4 sm:px-6 sm:py-5 space-y-5">

            @if ($purchaseError)
                <div class="flex items-start gap-2.5 rounded-xl border border-destructive/30 bg-destructive/10 p-3 text-xs sm:text-sm text-destructive" role="alert">
                    <i class="ri-error-warning-line mt-0.5 text-base shrink-0" aria-hidden="true"></i>
                    <span class="flex-1">{{ $purchaseError }}</span>
                    <button type="button" wire:click="$set('purchaseError', null)" aria-label="Dismiss error" class="cursor-pointer">
                        <i class="ri-close-line" aria-hidden="true"></i>
                    </button>
                </div>
            @endif

            @if ($purchaseStep === 1 && $purchasePackage)
                <!-- Package Summary -->
                <div class="rounded-2xl border border-primary/25 bg-linear-to-br from-primary/10 via-background/60 to-background/40 p-3.5 sm:p-4 space-y-3 shadow-sm">
                    <div class="flex items-start gap-3">
                        <div class="flex h-12 w-12 sm:h-14 sm:w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-card p-1 shadow-sm">
                            <img src="{{ asset('assets/images/operator/' . $purchasePackage->operator . '.webp') }}"
                                alt="{{ $operatorLabel }}" class="h-full w-full object-cover rounded-lg">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full bg-primary/12 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary">
                                    {{ $operatorLabel }}
                                </span>
                                <span class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-[10px] font-semibold capitalize text-muted-foreground">
                                    {{ ucfirst($purchasePackage->type) }}
                                </span>
                            </div>
                            <h3 class="mt-1.5 text-sm sm:text-base font-semibold leading-snug text-foreground">
                                {{ $purchasePackage->title }}
                            </h3>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end justify-between gap-2 border-t border-border/70 pt-3">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                                Package Price
                            </p>
                            <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                <span class="font-display text-2xl sm:text-3xl font-bold tabular-nums text-primary">
                                    ৳{{ number_format($purchasePrice, 0) }}
                                </span>
                                @if ($hasOriginalPrice)
                                    <span class="text-sm text-muted-foreground line-through tabular-nums">
                                        ৳{{ number_format((float) $originalPrice, 0) }}
                                    </span>
                                @endif
                                @if ($savings !== null && $savings > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        <i class="ri-price-tag-3-line text-xs" aria-hidden="true"></i>
                                        Save ৳{{ number_format($savings, 0) }}
                                    </span>
                                @elseif (is_numeric($discountPercent) && (float) $discountPercent > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ (float) $discountPercent }}% OFF
                                    </span>
                                @endif
                            </div>
                        </div>
                        @if ($validityLabel !== '')
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card/80 px-2.5 py-1.5 text-xs font-medium text-muted-foreground">
                                <i class="ri-time-line text-sm text-primary" aria-hidden="true"></i>
                                {{ $validityLabel }}
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Mobile Number -->
                <div>
                    <label for="purchase-mobile-number" class="mb-1.5 block text-xs sm:text-sm font-semibold text-foreground">
                        Mobile Number <span class="text-destructive">*</span>
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center overflow-hidden rounded-md">
                            @if ($detectedOperator)
                                <img src="{{ asset('assets/images/operator/' . $detectedOperator['slug'] . '.webp') }}"
                                    alt="{{ $detectedOperator['name'] }}" class="h-full w-full object-cover">
                            @else
                                <i class="ri-smartphone-line text-lg text-muted-foreground" aria-hidden="true"></i>
                            @endif
                        </span>
                        <input id="purchase-mobile-number" type="tel" inputmode="numeric" autocomplete="tel"
                            maxlength="11" placeholder="01XXXXXXXXX" wire:model.live="mobileNumber"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)"
                            aria-required="true"
                            aria-invalid="{{ $errors->has('mobileNumber') ? 'true' : 'false' }}"
                            aria-describedby="purchase-mobile-help"
                            @class([
                                'input min-h-12 pl-12 pr-20 text-sm sm:text-base tracking-wide tabular-nums',
                                '!border-destructive focus:!border-destructive' => $errors->has('mobileNumber'),
                            ])>
                        @if ($detectedOperator)
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary">
                                {{ $detectedOperator['name'] }}
                            </span>
                        @endif
                    </div>
                    @error('mobileNumber')
                        <p id="purchase-mobile-help" class="mt-1.5 flex items-center gap-1 text-xs text-destructive" role="alert">
                            <i class="ri-information-line" aria-hidden="true"></i>
                            {{ $message }}
                        </p>
                    @else
                        <p id="purchase-mobile-help" class="mt-1.5 text-[11px] text-muted-foreground">
                            Enter the 11-digit number where this package will be activated.
                        </p>
                    @enderror
                </div>

                <!-- Payment Methods -->
                <fieldset class="space-y-2.5">
                    <legend class="text-xs sm:text-sm font-semibold text-foreground">
                        Select Payment Method <span class="text-destructive">*</span>
                    </legend>

                    @if ($availableMethods->isEmpty())
                        <div class="rounded-2xl border border-dashed border-border bg-background/50 px-4 py-7 text-center">
                            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <i class="ri-wallet-3-line text-xl" aria-hidden="true"></i>
                            </div>
                            <p class="mt-3 text-sm font-semibold text-foreground">No payment methods available</p>
                            <p class="mt-1 text-xs text-muted-foreground">Please try again later or contact support.</p>
                        </div>
                    @else
                        <div class="relative grid grid-cols-1 min-[360px]:grid-cols-2 gap-2.5 sm:gap-3" role="radiogroup" aria-label="Available payment methods"
                            wire:loading.class="opacity-60" wire:target="selectPaymentMethod">
                            @foreach ($availableMethods as $method)
                                @php($methodConfig = paymentMethodConfig($method->name))
                                @php($isSelected = $selectedPaymentMethodId === $method->id)
                                <button type="button" role="radio" aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                    wire:click="selectPaymentMethod({{ $method->id }})"
                                    wire:loading.attr="disabled" wire:target="selectPaymentMethod"
                                    @class([
                                        'group relative flex min-h-16 sm:min-h-18 items-center gap-2.5 rounded-2xl border p-2.5 sm:p-3 text-left transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 cursor-pointer',
                                        'border-primary bg-primary/8 ring-2 ring-primary/20 shadow-sm shadow-primary/10' => $isSelected,
                                        'border-border bg-background/60 hover:border-primary/40 hover:bg-primary/5' => ! $isSelected,
                                    ])>
                                    <span class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border/70 bg-card p-1">
                                        <img src="{{ asset($methodConfig['logo']) }}"
                                            onerror="this.onerror=null;this.src='{{ asset($methodConfig['thumb']) }}'"
                                            alt="{{ ucfirst($method->name) }}" class="h-full w-full object-contain">
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-xs sm:text-sm font-semibold text-foreground">
                                            {{ ucfirst($method->name) }}
                                        </span>
                                        <span class="block text-[10px] text-muted-foreground">
                                            {{ $methodConfig['type'] }}
                                        </span>
                                    </span>
                                    <span @class([
                                        'flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition-all',
                                        'border-primary bg-primary text-primary-foreground' => $isSelected,
                                        'border-border bg-card text-transparent group-hover:border-primary/50' => ! $isSelected,
                                    ]) aria-hidden="true">
                                        <i class="ri-check-line text-xs font-bold"></i>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @error('selectedPaymentMethodId')
                        <p class="flex items-center gap-1 text-xs text-destructive" role="alert">
                            <i class="ri-information-line" aria-hidden="true"></i>
                            {{ $message }}
                        </p>
                    @enderror
                </fieldset>

            @elseif ($purchaseStep === 2 && $purchasePackage && $purchaseMethod && $purchaseMethodConfig)
                <!-- Compact Order Recap -->
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-border bg-background/60 px-3.5 py-3">
                    <div class="flex min-w-0 flex-1 items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-card p-0.5">
                            <img src="{{ asset('assets/images/operator/' . $purchasePackage->operator . '.webp') }}"
                                alt="{{ $operatorLabel }}" class="h-full w-full rounded object-cover">
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-foreground">{{ $purchasePackage->title }}</p>
                            <p class="mt-0.5 text-[11px] text-muted-foreground tabular-nums">{{ $mobileNumber }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-base sm:text-lg font-bold tabular-nums text-primary">৳{{ number_format($purchasePrice, 2) }}</p>
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Payable</p>
                    </div>
                </div>

                <!-- Payment Instructions Card -->
                <div class="overflow-hidden rounded-2xl border border-border shadow-sm">
                    <!-- Brand Header -->
                    <div class="bg-linear-to-br {{ $purchaseMethodConfig['gradient_class'] }} px-4 py-4 text-white">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-16 shrink-0 items-center justify-center rounded-xl bg-white/95 p-1.5 shadow-sm">
                                <img src="{{ asset($purchaseMethodConfig['logo']) }}"
                                    onerror="this.onerror=null;this.src='{{ asset($purchaseMethodConfig['thumb']) }}'"
                                    alt="{{ ucfirst($purchaseMethod->name) }}" class="h-full w-full object-contain">
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-white/80">Pay via</p>
                                <h3 class="text-lg font-bold leading-tight">{{ ucfirst($purchaseMethod->name) }}</h3>
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-semibold">
                                    <i class="ri-verified-badge-line" aria-hidden="true"></i>
                                    {{ $purchaseMethodConfig['type'] }} Account
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Account & Amount -->
                    <div class="space-y-3 bg-card p-3.5 sm:p-4">
                        <div x-data="{
                            copied: false,
                            async copy() {
                                const ok = await window.offerZoneCopyText(@js('+88' . $purchaseMethod->pay_number));
                                if (ok) {
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                }
                            }
                        }" class="flex items-center justify-between gap-3 rounded-xl border border-border bg-background/70 px-3 py-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Send Money To</p>
                                <p class="mt-0.5 truncate font-display text-base sm:text-lg font-bold tracking-wide tabular-nums text-foreground">
                                    +88 {{ $purchaseMethod->pay_number }}
                                </p>
                            </div>
                            <button type="button" @click="copy()"
                                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border px-2.5 sm:px-3 text-xs font-semibold transition-all duration-200 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 active:scale-[0.97]"
                                :class="copied ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'border-border bg-card text-foreground hover:border-primary/40 hover:text-primary hover:shadow-sm'"
                                aria-live="polite" aria-label="Copy payment account number">
                                <i :class="copied ? 'ri-check-line' : 'ri-file-copy-line'" aria-hidden="true"></i>
                                <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-3 rounded-xl border border-primary/20 bg-primary/8 px-3 py-2.5">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Exact Amount</p>
                                <p class="mt-0.5 font-display text-lg sm:text-xl font-bold tabular-nums text-primary">
                                    ৳{{ number_format($purchasePrice, 2) }}
                                </p>
                            </div>
                            <i class="ri-money-dollar-circle-line text-2xl text-primary/60" aria-hidden="true"></i>
                        </div>
                    </div>

                    <!-- Shared instruction steps from the User Balance section -->
                    <div class="space-y-3 border-t border-border bg-card p-3.5 sm:p-4">
                        @include('frontend.components.payment-instructions', [
                            'methodName' => $purchaseMethod->name,
                            'paymentNumber' => $purchaseMethod->pay_number,
                            'amount' => $purchasePrice,
                            'showTrxField' => false,
                            'showCopyInSteps' => false,
                            'showHeading' => false,
                        ])
                    </div>
                </div>

                <!-- Transaction ID (payment proof submitted by the user; verification is separate) -->
                <div class="rounded-2xl border border-primary/20 bg-primary/5 p-3.5 sm:p-4">
                    <label for="purchase-trx-id" class="mb-1.5 flex items-center gap-2 text-xs sm:text-sm font-semibold text-foreground">
                        <i class="ri-receipt-line text-base text-primary" aria-hidden="true"></i>
                        Transaction ID <span class="text-destructive">*</span>
                    </label>
                    <input id="purchase-trx-id" type="text" inputmode="text" autocomplete="off" spellcheck="false"
                        maxlength="100" placeholder="Enter your transaction ID" wire:model.live="trxId"
                        onfocus="this.scrollIntoView({ block: 'center', behavior: 'smooth' })"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('trxId') ? 'true' : 'false' }}"
                        aria-describedby="purchase-trx-help"
                        @class([
                            'input min-h-12 w-full text-sm sm:text-base tracking-wide',
                            '!border-destructive focus:!border-destructive' => $errors->has('trxId'),
                        ])>
                    @error('trxId')
                        <p id="purchase-trx-help" class="mt-1.5 flex items-center gap-1 text-xs text-destructive" role="alert">
                            <i class="ri-information-line" aria-hidden="true"></i>
                            {{ $message }}
                        </p>
                    @else
                        <p id="purchase-trx-help" class="mt-1.5 flex items-start gap-1.5 text-[11px] leading-relaxed text-muted-foreground">
                            <i class="ri-information-line mt-0.5 shrink-0 text-primary" aria-hidden="true"></i>
                            <span>Find your Transaction ID in the confirmation SMS or in your {{ ucfirst($purchaseMethod->name) }} app's transaction details after sending the money.</span>
                        </p>
                    @enderror
                </div>

                @if ($paymentSubmissionNotice)
                    <div class="flex items-start gap-2.5 rounded-xl border border-sky-500/30 bg-sky-500/10 p-3 text-xs sm:text-sm text-sky-700 dark:text-sky-300" role="status">
                        <i class="ri-information-line mt-0.5 text-base shrink-0" aria-hidden="true"></i>
                        <span>{{ $paymentSubmissionNotice }}</span>
                    </div>
                @endif
            @endif
        </div>

        <!-- Sticky Footer -->
        <div class="shrink-0 border-t border-border bg-card/95 px-4 py-3 sm:px-6 sm:py-4 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            @if ($purchaseStep === 1)
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <button type="button" @click="requestClose()"
                        class="min-h-12 flex-1 sm:flex-none sm:px-6 inline-flex items-center justify-center rounded-xl border border-border bg-background/70 px-4 text-sm font-semibold text-foreground/90 transition-all hover:bg-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" wire:click="nextPurchaseStep"
                        @disabled(! $canProceed)
                        wire:loading.attr="disabled" wire:target="nextPurchaseStep"
                        @class([
                            'min-h-12 flex-1 inline-flex items-center justify-center gap-2 rounded-xl gradient-bg px-5 text-sm font-bold text-primary-foreground shadow-md transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50',
                            'opacity-50 cursor-not-allowed' => ! $canProceed,
                            'cursor-pointer hover:opacity-95 active:scale-[0.99]' => $canProceed,
                        ])>
                        <span wire:loading.remove wire:target="nextPurchaseStep" class="inline-flex items-center gap-1.5">
                            Next <i class="ri-arrow-right-line" aria-hidden="true"></i>
                        </span>
                        <span wire:loading wire:target="nextPurchaseStep" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Please wait...
                        </span>
                    </button>
                </div>
            @else
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <button type="button" wire:click="backToStepOne"
                        wire:loading.attr="disabled" wire:target="backToStepOne"
                        class="min-h-12 flex-1 sm:flex-none sm:px-6 inline-flex items-center justify-center gap-1.5 rounded-xl border border-border bg-background/70 px-4 text-sm font-semibold text-foreground/90 transition-all hover:bg-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 cursor-pointer">
                        <i class="ri-arrow-left-line" aria-hidden="true"></i>
                        Back
                    </button>
                    <button type="button" wire:click="confirmPackagePurchase"
                        @disabled(! $canConfirm || $purchaseSubmitting)
                        wire:loading.attr="disabled" wire:target="confirmPackagePurchase"
                        @class([
                            'min-h-12 flex-1 inline-flex items-center justify-center gap-2 rounded-xl gradient-bg px-5 text-sm font-bold text-primary-foreground shadow-md transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50',
                            'opacity-50 cursor-not-allowed' => ! $canConfirm || $purchaseSubmitting,
                            'cursor-pointer hover:opacity-95 active:scale-[0.99]' => $canConfirm && ! $purchaseSubmitting,
                        ])>
                        <span wire:loading.remove wire:target="confirmPackagePurchase" class="inline-flex items-center gap-1.5">
                            <i class="ri-check-double-line" aria-hidden="true"></i>
                            Confirm Purchase
                        </span>
                        <span wire:loading wire:target="confirmPackagePurchase" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Please wait...
                        </span>
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

<div x-show="$wire.step == 3" x-translate x-cloak class="bg-card border rounded-2xl p-2.5 md:p-4 space-y-6">
    <!-- Order ORDER SUMMARY -->

    <div class="text-center">
        <div class="h-16 w-28 md:h-20 md:w-42 p-0.75 mx-auto">
            <img src="{{ asset('assets/images/' . $pay_method_name . '.png') }}" alt=""
                class="w-full h-full object-contain">
        </div>
        <h5 class="text-base md:text-lg font-semibold tracking-wide text-{{ strtolower($pay_method_name) }}">Personal
        </h5>
    </div>


    <!-- ORDER SUMMARY INFO -->
    <div class="p-4 border border-border rounded-2xl bg-background/50">
        <span class="text-xl font-extrabold text-foreground/90 tracking-wide">৳
            {{ number_format($amount, 2) }}</span>
    </div>

    <!-- Input Area -->
    <form wire:submit.prevent="addbalance" class="space-y-3 md:space-y-4">

        @include('frontend.components.payment-instructions', [
            'methodName' => $pay_method_name,
            'paymentNumber' => $payment_number,
            'amount' => $amount,
            'showTrxField' => true,
            'showCopyInSteps' => true,
            'showHeading' => true,
        ])

        <!-- Action Button -->
        <div class="mt-5 flex gap-3 border-t border-border pt-4">
            <button type="button" wire:click="previousStep"
                class="flex-1 rounded-2xl border border-border bg-surface-elevated py-3.5 font-display text-sm font-semibold text-foreground/90 transition hover:bg-gray-100 dark:hover:bg-white/5 cursor-pointer"><i
                    class="fa fa-arrow-left mr-1.5"></i> Previous</button>

            <button type="submit" {{ $is_sbtn_disable ? 'disabled' : '' }} wire:loading.attr="disabled"
                wire:target="addbalance"
                class="flex-1 flex items-center justify-center rounded-2xl gradient-primary py-3.5 font-display text-sm font-semibold text-white transition-all  {{ $is_sbtn_disable ? 'opacity-50 cursor-not-allowed' : ' hover:scale-[1.01] cursor-pointer' }}">
                <span wire:loading.remove wire:target="addbalance" class="flex items-center ">
                    Verify <i class="fa fa-arrow-right ml-1.5"></i>
                </span>

                <span wire:loading wire:target="addbalance"
                    class="flex flex-row items-center justify-center gap-2 text-sm font-semibold">
                    <span wire:loading wire:target="addbalance"
                        class="flex items-center justify-center gap-2 text-sm font-semibold">
                        <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>

                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                    </span>
                    Verify...
                </span>
            </button>

        </div>

    </form>

</div>

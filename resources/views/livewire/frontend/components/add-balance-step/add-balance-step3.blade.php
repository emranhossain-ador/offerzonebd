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

        <section
            class="mt-3 rounded-2xl p-4 shadow-sm bg-{{ strtolower($pay_method_name) }} text-{{ strtolower($pay_method_name) }}-foreground">
            <h1 class="text-center text-lg font-bold text-white">ট্রান্সেকশন আইডি দিন</h1>
            <input
                class="flex w-full border-red-600 px-3 py-1 shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 md:text-sm mt-3 h-12 rounded-xl border-0 bg-card text-center text-base text-foreground placeholder:text-muted-foreground"
                placeholder="ট্রান্সেকশন আইডি" aria-label="Transaction ID" wire:model.live="trx_id">

            <ol class="mt-4 space-y-0 text-sm text-white/95">
                <li class="flex gap-2 py-3 border-b border-current/25">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        <span class="font-bold text-[#fef247]">{{ strtoupper($pay_method_name) }}</span> অ্যাপ অথবা
                        <span class="text-[#fef247] font-bold">
                            @if ($pay_method_name == 'bKash')
                                <span>*247#</span>
                            @elseif($pay_method_name == 'nagad')
                                <span>*167#</span>
                            @elseif($pay_method_name == 'rocket')
                                <span>*322#</span>
                            @elseif($pay_method_name == 'upay')
                                <span>*268#</span>
                            @endif
                            ডায়াল করুন।
                        </span>
                    </span>
                </li>
                <li class="flex gap-2 py-3 border-b border-current/25">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        <span class="text-[#fef247] font-bold">"Send Money"</span> -অপশন নির্বাচন করুন।
                    </span>
                </li>
                <li class="flex gap-2 py-3 border-b border-current/25">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        সেন্ড মানি নম্বরটি লিখুনঃ <span class="font-bold text-[#fef247]">{{ $payment_number }}</span>
                        <button type="button" data-copy="{{ $payment_number }}"
                            class="copyBtn mt-2 flex items-center gap-1 rounded-md bg-card px-2 py-1 text-xs font-semibold text-foreground cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-copy size-3" aria-hidden="true">
                                <rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect>
                                <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path>
                            </svg>
                            Copy
                        </button>
                    </span>
                </li>
                <li class="flex gap-2 py-3 border-b border-current/25">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        টাকার পরিমাণঃ <span class="font-bold text-[#fef247]">৳{{ number_format($amount, 2) }}</span>
                    </span>
                </li>
                <li class="flex gap-2 py-3 border-b border-current/25">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        আপনার {{ strtoupper($pay_method_name) }} PIN দিয়ে পেমেন্ট সম্পন্ন করুন।
                    </span>
                </li>
                <li class="flex gap-2 py-3 border-b border-current/25">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        সবকিছু ঠিক থাকলে, আপনি {{ strtoupper($pay_method_name) }} থেকে একটি নিশ্চিতকরণ বার্তা পাবেন।
                    </span>
                </li>
                <li class="flex gap-2 py-3">
                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                    <span class="leading-relaxed">
                        এখন উপরের বক্সে আপনার
                        <span class="font-bold text-[#fef247]">Transaction ID</span> দিন এবং নিচের
                        <span class="font-bold text-[#fef247]">VERIFY</span>
                        বাটনে ক্লিক করুন।
                    </span>
                </li>
            </ol>
        </section>


        <div class="p-2 md:p-4 bg-amber-500/10 border border-amber-500/40 border-l-4 border-l-amber-500 rounded-sm">
            <h6 class="text-xs md:text-sm font-medium text-amber-500">
                🟡 ভুল তথ্য দিলে ব্যালেন্স যোগ হবে না এবং আপনার অ্যাকাউন্ট ব্লক করা হতে পারে।
            </h6>
        </div>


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

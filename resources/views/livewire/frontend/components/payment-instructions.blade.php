@php
    $showTrxField ??= false;
    $showCopyInSteps ??= true;
    $showHeading ??= true;

    $instructionConfig = paymentMethodConfig((string) $methodName);
    $instructionUpper = strtoupper((string) $methodName);
    $instructionUssd = $instructionConfig['ussd'];
    $instructionAmount = number_format((float) $amount, 2);
@endphp

<section
    class="rounded-2xl p-4 shadow-sm {{ $instructionConfig['section_class'] }} {{ $instructionConfig['text_class'] }}-foreground">
    @if ($showHeading)
        <h1 class="text-center text-lg font-bold text-white">
            {{ $showTrxField ? 'ট্রান্সেকশন আইডি দিন' : 'পেমেন্ট নির্দেশাবলী' }}
        </h1>
    @endif

    @if ($showTrxField)
        <input
            class="flex w-full border-red-600 px-3 py-1 shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 md:text-sm mt-3 h-12 rounded-xl border-0 bg-card text-center text-base text-foreground placeholder:text-muted-foreground"
            placeholder="ট্রান্সেকশন আইডি" aria-label="Transaction ID" wire:model.live="trx_id">
    @endif

    <ol class="mt-4 space-y-0 text-sm text-white/95">
        <li class="flex gap-2 py-3 border-b border-current/25">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
            <span class="leading-relaxed">
                <span class="font-bold text-[#fef247]">{{ $instructionUpper }}</span> অ্যাপ অথবা
                <span class="text-[#fef247] font-bold">
                    {{ $instructionUssd !== '' ? $instructionUssd : 'অফিশিয়াল USSD কোড' }}
                </span>
                ডায়াল করুন।
            </span>
        </li>
        <li class="flex gap-2 py-3 border-b border-current/25">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
            <span class="leading-relaxed">
                <span class="font-bold text-[#fef247]">"Send Money"</span> -অপশন নির্বাচন করুন।
            </span>
        </li>
        <li class="flex gap-2 py-3 border-b border-current/25">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
            <span class="leading-relaxed">
                সেন্ড মানি নম্বরটি লিখুনঃ <span class="font-bold text-[#fef247]">{{ $paymentNumber }}</span>
                @if ($showCopyInSteps)
                    <button type="button" data-copy="{{ $paymentNumber }}"
                        class="copyBtn mt-2 flex items-center gap-1 rounded-md bg-card px-2 py-1 text-xs font-semibold text-foreground cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" class="lucide lucide-copy size-3" aria-hidden="true">
                            <rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect>
                            <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path>
                        </svg>
                        Copy
                    </button>
                @endif
            </span>
        </li>
        <li class="flex gap-2 py-3 border-b border-current/25">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
            <span class="leading-relaxed">
                টাকার পরিমাণঃ <span class="font-bold text-[#fef247]">৳{{ $instructionAmount }}</span>
            </span>
        </li>
        <li class="flex gap-2 py-3 border-b border-current/25">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
            <span class="leading-relaxed">
                আপনার {{ $instructionUpper }} PIN দিয়ে পেমেন্ট সম্পন্ন করুন।
            </span>
        </li>
        <li class="flex gap-2 {{ $showTrxField ? 'py-3 border-b border-current/25' : 'py-3' }}">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
            <span class="leading-relaxed">
                সবকিছু ঠিক থাকলে, আপনি {{ $instructionUpper }} থেকে একটি নিশ্চিতকরণ বার্তা পাবেন।
            </span>
        </li>
        @if ($showTrxField)
            <li class="flex gap-2 py-3">
                <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-current"></span>
                <span class="leading-relaxed">
                    এখন উপরের বক্সে আপনার
                    <span class="font-bold text-[#fef247]">Transaction ID</span> দিন এবং নিচের
                    <span class="font-bold text-[#fef247]">VERIFY</span>
                    বাটনে ক্লিক করুন।
                </span>
            </li>
        @endif
    </ol>
</section>

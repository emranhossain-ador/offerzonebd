<section class="relative px-4 pb-10 pt-8 sm:px-6 sm:pb-14 lg:px-8 lg:pt-12" aria-labelledby="offerzone-home-cta-title">
    <div class="mx-auto max-w-7xl">
        <div class="relative overflow-hidden rounded-3xl border border-primary/20 bg-gradient-to-r from-violet-600 via-indigo-600 to-cyan-500 px-5 py-8 shadow-2xl shadow-primary/20 sm:px-8 sm:py-10 lg:px-12">
            <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-52 w-52 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex flex-col items-center gap-6 text-center lg:flex-row lg:justify-between lg:text-left">
                <div class="max-w-2xl">
                    <h2 id="offerzone-home-cta-title" class="text-2xl font-bold tracking-tight text-white sm:text-3xl lg:text-4xl">
                        আজই শুরু করুন
                    </h2>
                    <p class="mt-3 text-sm leading-6 text-white/85 sm:text-base">
                        অ্যাকাউন্ট ফ্রি, শুরু করতে বেশি সময় লাগবে না। অ্যাপ ডাউনলোড করুন বা ওয়েব লগইন।
                    </p>
                </div>

                <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                    @auth
                        @if (auth()->user()->role === 'admin')
                            <a href="{{ route('admin.dashboard') }}" wire:navigate
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 shadow-lg transition-all duration-200 hover:-translate-y-0.5 hover:bg-white/95 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40">
                                <i class="ri-dashboard-line text-lg" aria-hidden="true"></i>
                                ফ্রি সাইন আপ
                            </a>
                        @else
                            <a href="{{ route('user.home', ['username' => _auth()->username]) }}" wire:navigate
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 shadow-lg transition-all duration-200 hover:-translate-y-0.5 hover:bg-white/95 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40">
                                <i class="ri-user-add-line text-lg" aria-hidden="true"></i>
                                ফ্রি সাইন আপ
                            </a>
                        @endif
                    @else
                        <a href="{{ route('register') }}" wire:navigate
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 shadow-lg transition-all duration-200 hover:-translate-y-0.5 hover:bg-white/95 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40">
                            <i class="ri-user-add-line text-lg" aria-hidden="true"></i>
                            ফ্রি সাইন আপ
                        </a>
                    @endauth

                    <button type="button" id="offerzone-pwa-install-button" onclick="window.offerZoneInstallPwa && window.offerZoneInstallPwa()"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-bold text-white backdrop-blur-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-white/20 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40">
                        <i class="ri-google-play-fill text-lg" aria-hidden="true"></i>
                        অ্যাপ ডাউনলোড করুন
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

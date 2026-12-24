<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied</title>
    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])
</head>
<body class="min-h-screen bg-background text-foreground">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <section class="w-full max-w-lg rounded-2xl border border-border bg-card p-8 text-center shadow-xl">
            <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-red-500/10 text-red-500">
                <i class="ri-lock-line text-4xl"></i>
            </div>

            <p class="mb-2 text-sm font-semibold uppercase tracking-[0.25em] text-red-500">403 Forbidden</p>
            <h1 class="text-2xl font-bold md:text-3xl">This account page is restricted</h1>
            <p class="mx-auto mt-3 max-w-md text-sm leading-6 text-muted-foreground md:text-base">
                The username in this URL does not belong to the account that is currently signed in.
            </p>

            @auth
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}"
                        class="mt-6 inline-flex min-w-44 items-center justify-center rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90">
                        Go to Admin Dashboard
                    </a>
                @else
                    <a href="{{ route('user.home', ['username' => auth()->user()->username]) }}"
                        class="mt-6 inline-flex min-w-44 items-center justify-center rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90">
                        Go to My Account
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}"
                    class="mt-6 inline-flex min-w-44 items-center justify-center rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90">
                    Sign In
                </a>
            @endauth

            <div class="mt-5">
                <a href="{{ url()->previous() }}" class="text-sm font-medium text-muted-foreground underline-offset-4 hover:text-primary hover:underline">
                    <i class="ri-arrow-left-line"></i> Go Back
                </a>
            </div>
        </section>
    </main>
</body>
</html>

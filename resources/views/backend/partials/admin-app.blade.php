<!DOCTYPE html>
<html lang="en" class=" scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <meta name="application-name" content="Offer Zone BD">
    <meta name="apple-mobile-web-app-title" content="OfferZone">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/logo-192.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('assets/images/logo.png') }}" type="image/x-icon">

    <title>{{ $title ?? config('app.name') }}</title>

    @include('backend.partials.header')

    @vite(['resources/css/admin.css', 'resources/js/admin.js'])

    @livewireStyles

    <!-- OneSignal SDK -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        OneSignalDeferred.push(async function(OneSignal) {
            await OneSignal.init({
                appId: "{{ config('services.onesignal.app_id') }}",
                allowLocalhostAsSecureOrigin: true,
                notifyButton: {
                    enable: true,
                },
            });

            // Request permission only after an explicit user action; do not prompt automatically.
            // Set tag indicating user is an admin.
            OneSignal.User.addTag("role", "admin");
        });
    </script>

</head>

<body class="flex h-screen overflow-hidden relative no-scrollbar" x-data="{ sidebarToggle: false }">

    @include('backend.layouts.sidebar')
    <!-- ===== Content Area Start ===== -->
    <div class="relative flex flex-col flex-1 overflow-x-hidden overflow-y-auto scrollbar-none">

        @include('backend.layouts.top-header')

        <!-- ===== Main Content Start ===== -->
        <main>
            <div class="p-4 mx-auto max-w-(--breakpoint-2xl) md:p-6 space-y-6 md:space-y-10 relative">
                @yield('content')
            </div>
        </main>
        <!-- ===== Main Content End ===== -->

    </div>
    <!-- ===== Content Area End ===== -->

    @include('backend.partials.footer')

    @livewireScripts
    @stack('scripts')

    <script src="https://cdn.jsdelivr.net/npm/@tailwindplus/elements@1" type="module"></script>

</body>

</html>

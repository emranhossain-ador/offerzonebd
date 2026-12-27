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
    @if (filled(config('services.onesignal.app_id')))
        <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        OneSignalDeferred.push(async function(OneSignal) {
            try {
                await OneSignal.init({
                appId: @json(config('services.onesignal.app_id')),
                allowLocalhostAsSecureOrigin: true,
                notifyButton: {
                    enable: false,
                },
            });

            await OneSignal.login(@json((string) auth()->id()));
            await OneSignal.User.addTag("role", "admin");

            const pushSupported = OneSignal.Notifications.isPushSupported();
            const updateNotificationButton = () => {
                const button = document.getElementById('enable-admin-notifications-button');
                if (button) {
                    button.style.display = pushSupported && !OneSignal.User.PushSubscription.optedIn
                        ? 'inline-flex'
                        : 'none';
                }
            };

            window.enableOfferZoneAdminNotifications = async function () {
                if (!pushSupported || OneSignal.User.PushSubscription.optedIn) return;

                try {
                    if (!OneSignal.Notifications.permission) {
                        await OneSignal.Notifications.requestPermission();
                    }

                    if (OneSignal.Notifications.permission) {
                        await OneSignal.User.PushSubscription.optIn();
                    }
                } catch (error) {
                    console.error('Unable to enable push notifications:', error);
                }

                updateNotificationButton();
            };

            OneSignal.Notifications.addEventListener('permissionChange', updateNotificationButton);
            OneSignal.User.PushSubscription.addEventListener('change', updateNotificationButton);
            updateNotificationButton();
            } catch (error) {
                console.error('OneSignal initialization failed:', error);
            }
        });
        </script>
    @endif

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

    <button id="enable-admin-notifications-button" type="button"
        onclick="window.enableOfferZoneAdminNotifications && window.enableOfferZoneAdminNotifications()"
        class="fixed bottom-6 right-6 z-40 hidden items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-lg">
        <i class="ri-notification-3-line"></i>
        Enable Notifications
    </button>

    @livewireScripts
    @stack('scripts')

    <script src="https://cdn.jsdelivr.net/npm/@tailwindplus/elements@1" type="module"></script>

</body>

</html>

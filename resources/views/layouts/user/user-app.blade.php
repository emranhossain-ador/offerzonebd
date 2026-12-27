<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <meta name="application-name" content="Offer Zone BD">
    <meta name="apple-mobile-web-app-title" content="OfferZone">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/logo-192.png') }}">

    <link rel="shortcut icon" href="{{ asset('assets/images/logo.png') }}" type="image/x-icon">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.min.css') }}">

    <!-- Remix icons -->
    <link rel="stylesheet" href="{{ asset('assets/fonts/remixicon.css') }}">

    <title>{{ $title ?? config('app.name') }}</title>

    <!-- jQuery -->
    <script type="text/javascript" src="{{ asset('assets/js/jquery.main.js') }}"></script>

    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])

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
            await OneSignal.User.removeTag("role");

            const pushSupported = OneSignal.Notifications.isPushSupported();
            const updateNotificationButton = () => {
                const button = document.getElementById('enable-notifications-button');
                if (button) {
                    button.style.display = pushSupported && !OneSignal.User.PushSubscription.optedIn
                        ? 'inline-flex'
                        : 'none';
                }
            };

            window.enableOfferZoneNotifications = async function () {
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

<body class="relative scrollbar-thin scrollbar-thumb-primary scrollbar-track-primary/10 bg-secondary ">
    <div x-data="{ openSidebar: false }" class="relative min-h-screen overflow-hidden">
        @include('layouts.user.user-top-menu')
        @include('layouts.user.user-sidebar')

        {{ $slot }}

        @include('layouts.user.user-bottom-menu')
    </div>


    <livewire:message />

    <button id="enable-notifications-button" type="button"
        onclick="window.enableOfferZoneNotifications && window.enableOfferZoneNotifications()"
        class="fixed bottom-20 right-4 z-40 hidden items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-lg">
        <i class="ri-notification-3-line"></i>
        Enable Notifications
    </button>

    @livewireScriptConfig

</body>

</html>

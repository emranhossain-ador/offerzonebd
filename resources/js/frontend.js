import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Clipboard from '@ryangjchandler/alpine-clipboard'
import collapse from '@alpinejs/collapse'
import Swal from 'sweetalert2'


window.Alpine = Alpine
// or via CommonJS
const swal = Swal;

Alpine.plugin(collapse)
Alpine.plugin(Clipboard)

// Optional notification sound (enabled from Notification Settings).
let offerZoneAudioContext = null;
window.offerZonePlayNotificationSound = function () {
    try {
        if (localStorage.getItem('offerzone_notification_sound') !== '1') return;

        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;

        offerZoneAudioContext = offerZoneAudioContext || new AudioContextClass();
        if (offerZoneAudioContext.state === 'suspended') {
            offerZoneAudioContext.resume().catch(() => {});
        }

        const ctx = offerZoneAudioContext;
        const oscillator = ctx.createOscillator();
        const gain = ctx.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(880, ctx.currentTime);
        gain.gain.setValueAtTime(0.0001, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.12, ctx.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.28);
        oscillator.connect(gain);
        gain.connect(ctx.destination);
        oscillator.start();
        oscillator.stop(ctx.currentTime + 0.3);
    } catch (error) {
        // Notification sound is optional and must not break in-app notifications.
    }
};


// Reusable copy helper (uses Clipboard API with a legacy fallback).
window.offerZoneCopyText = async function (text) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch (error) {
        // Fall back to the selection-based copy below.
    }

    try {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.setAttribute('readonly', '');
        temp.style.position = 'fixed';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.select();
        const copied = document.execCommand('copy');
        temp.remove();
        return copied;
    } catch (error) {
        return false;
    }
};


// Handle copy button
$(document).on('click', '.copyBtn', function () {
    let text = this.getAttribute('data-copy');
    // alert(text);

    let temp = $('<input>');
    $('body').append(temp);
    temp.val(text).select();
    document.execCommand('copy');
    temp.remove();
    alert('Copied!');
});


// Handle delete confirmation
window.confirmDelete = function (id, table) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't to delete this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            Livewire.dispatch('deleteData', { id: id, table: table });
        }
    });
}


// Handle save success
window.addEventListener('save-success', (event) => {
    Swal.fire({
        title: event.detail.title,
        text: event.detail.text,
        icon: 'success',
        timer: 3000,
        showConfirmButton: false
    });

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});



Livewire.on('insufficient-balance-alert', (event) => {
    const data = Array.isArray(event) ? event[0] : event;

    Swal.fire({
        title: data.title || 'Insufficient Wallet Balance',
        html:
            `<div class="text-left space-y-2">` +
            `<p>${data.message || 'Your wallet balance is insufficient to purchase this package.'}</p>` +
            `<div class="mt-3 rounded-lg bg-gray-100 p-3 text-sm dark:bg-white/10">` +
            `<div class="flex justify-between"><span>Current Balance</span><strong>৳${data.currentBalance}</strong></div>` +
            `<div class="flex justify-between"><span>Package Price</span><strong>৳${data.packagePrice}</strong></div>` +
            `<div class="flex justify-between text-red-500"><span>Required Additional Balance</span><strong>৳${data.requiredAmount}</strong></div>` +
            `</div></div>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Add Balance',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#6b7280',
        allowOutsideClick: false,
    }).then((result) => {
        if (result.isConfirmed && data.addBalanceUrl) {
            window.location.href = data.addBalanceUrl;
        }
    });
});

Livewire.on('home-success-alert', ({ title }) => {
    Swal.fire({
        toast: true,
        position: 'top',
        icon: 'success',
        title: title,
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
        customClass: {
            popup: 'my-success-toast'
        }
    });
});







// Keep live notification polling silent; play sound only if enabled in settings.
Livewire.on('notification-received', () => {
    window.offerZonePlayNotificationSound();
});

Livewire.start()

// Register the application-owned service worker once.
// OneSignal SDK registers OneSignalSDKWorker.js as the root service worker.
// Do not register /sw.js separately; two root-scope workers would conflict.

let deferredPwaInstallPrompt = null;

window.offerZonePwaIsInstalled = function () {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
};

window.offerZoneShowPwaMessage = function (message, icon = 'info') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'OfferZone App',
            text: message,
            icon,
            confirmButtonText: 'OK',
            confirmButtonColor: '#4f46e5',
        });
    } else {
        window.alert(message);
    }
};

window.offerZoneShowIosInstallInstructions = function () {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'OfferZone অ্যাপ ইনস্টল করুন',
            html: '<div class="text-left space-y-3"><p>iPhone বা iPad-এর Safari থেকে:</p><ol class="list-decimal pl-5 space-y-2"><li>নীচে <strong>Share</strong> আইকনে চাপ দিন।</li><li><strong>Add to Home Screen</strong> নির্বাচন করুন।</li><li><strong>Add</strong> চাপ দিন।</li></ol></div>',
            icon: 'info',
            confirmButtonText: 'ঠিক আছে',
            confirmButtonColor: '#4f46e5',
        });
    } else {
        window.alert('Share → Add to Home Screen ব্যবহার করে OfferZone ইনস্টল করুন।');
    }
};

window.offerZoneInstallPwa = async function () {
    if (window.offerZonePwaIsInstalled()) {
        window.offerZoneShowPwaMessage('OfferZone App ইতিমধ্যেই ইনস্টল করা আছে।', 'success');
        return;
    }

    if (deferredPwaInstallPrompt) {
        try {
            await deferredPwaInstallPrompt.prompt();
            const choice = await deferredPwaInstallPrompt.userChoice;

            if (choice.outcome === 'accepted') {
                window.offerZoneShowPwaMessage('OfferZone App ইনস্টলেশন শুরু হয়েছে।', 'success');
            }

            deferredPwaInstallPrompt = null;
        } catch (error) {
            window.offerZoneShowPwaMessage('অ্যাপ ইনস্টলেশন শুরু করা যায়নি। পরে আবার চেষ্টা করুন।', 'warning');
        }
        return;
    }

    const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
    const isSafari = /^((?!chrome|android).)*safari/i.test(window.navigator.userAgent);

    if (isIos && isSafari) {
        window.offerZoneShowIosInstallInstructions();
        return;
    }

    window.offerZoneShowPwaMessage('এই ব্রাউজারে native app installation পাওয়া যাচ্ছে না। Chrome বা Edge দিয়ে আবার চেষ্টা করুন।', 'warning');
};

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredPwaInstallPrompt = event;

    const button = document.getElementById('offerzone-pwa-install-button');
    if (button) {
        button.removeAttribute('disabled');
        button.setAttribute('aria-label', 'Install OfferZone app');
    }
});

window.addEventListener('appinstalled', () => {
    deferredPwaInstallPrompt = null;
    window.offerZoneShowPwaMessage('OfferZone App সফলভাবে ইনস্টল হয়েছে।', 'success');
});


// Redirect after toast message
Livewire.on('redirect-after', (event) => {
    const data = Array.isArray(event) ? event[0] : event;
    setTimeout(() => {
        window.location.href = data.url;
    }, 5000);
});


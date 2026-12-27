import Clipboard from '@ryangjchandler/alpine-clipboard';
import collapse from '@alpinejs/collapse';
import Swal from 'sweetalert2';

window.Swal = Swal;

// Optional notification sound (enabled from Notification Settings or header toggle).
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

// Livewire initialization এবং Event Listeners
document.addEventListener('livewire:init', () => {

    // Alpine Plugins Registration
    window.Alpine.plugin(collapse);
    window.Alpine.plugin(Clipboard);

    // Livewire Event: Status Alert
    Livewire.on('status-alert', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        Swal.fire({
            title: data.title,
            text: data.text,
            icon: data.icon,
            showConfirmButton: false,
            timer: 4000
        });
    });

    // Livewire Event: Recharge Approved
    Livewire.on('recharge-approved', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        Swal.fire({
            title: 'Recharge approved!',
            text: 'The recharge has been approved successfully.',
            icon: 'success',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = data.url;
            }
        });
    });

    // Livewire Event: Recharge Rejected
    Livewire.on('recharge-rejected', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        Swal.fire({
            title: 'Recharge rejected!',
            text: 'The recharge has been rejected successfully.',
            icon: 'error',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = data.url;
            }
        });
    });

    // Livewire Event: Redirect After
    Livewire.on('redirect-after', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        setTimeout(() => {
            window.location.href = data.url;
        }, 3500);
    });

    Livewire.on('insufficient-balance-alert', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        Swal.fire({
            title: data.title || 'Insufficient Wallet Balance',
            html:
                `<div class="text-left"><p>${data.message || 'Your wallet balance is insufficient.'}</p>` +
                `<div class="mt-3 rounded-lg bg-gray-100 p-3 text-sm"><div class="flex justify-between"><span>Current Balance</span><strong>৳${data.currentBalance}</strong></div>` +
                `<div class="flex justify-between"><span>Package Price</span><strong>৳${data.packagePrice}</strong></div>` +
                `<div class="flex justify-between text-red-500"><span>Required Additional Balance</span><strong>৳${data.requiredAmount}</strong></div></div></div>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Add Balance',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed && data.addBalanceUrl) {
                window.location.href = data.addBalanceUrl;
            }
        });
    });

    // Livewire Event: Success Toast Alert
    Livewire.on('success-toast', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        Swal.fire({
            toast: true,
            position: 'top',
            icon: data.status || 'success',
            title: data.title || 'Operation successful',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true,
        });
    });

    // Livewire Event: Popup Toast Alert
    Livewire.on('popup-alert', (event) => {
        const data = Array.isArray(event) ? event[0] : event;
        Swal.fire({
            toast: true,
            position: 'top',
            icon: data.icon || 'success',
            title: data.title,
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true,
        });
    });

    // Keep live notification polling silent; play sound only if enabled.
    Livewire.on('notification-received', () => {
        window.offerZonePlayNotificationSound();
    });

});

// -------- Custom Global JavaScript --------

// Confirm Delete Function
window.confirmDelete = function (id, table) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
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
};

// JQuery Modal & DOM Handlers
$(document).ready(function () {
    $('.view-screenshot').on('click', function () {
        var screenshot = $(this).closest('div').find('img').attr('src');
        $('.screenshot-modal').removeClass('hidden').addClass('flex');
        $('.screenshot-modal img').attr('src', screenshot);
    });

    $('.close-screenshot').on('click', function () {
        $('.screenshot-modal').addClass('hidden').removeClass('flex');
    });
});

// Copy Button Handler
$(document).on('click', '.copyBtn', function () {
    let text = $(this).attr('data-copy');
    if (text) {
        navigator.clipboard.writeText(text).then(() => {
            Swal.fire({
                toast: true,
                position: 'top',
                icon: 'success',
                title: 'Copied to clipboard!',
                showConfirmButton: false,
                timer: 2000
            });
        });
    }
});
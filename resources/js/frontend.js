import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Clipboard from '@ryangjchandler/alpine-clipboard'
import collapse from '@alpinejs/collapse'
import Swal from 'sweetalert2'


window.Alpine = Alpine
// or via CommonJS
const swal = Swal;

Alpine.plugin(collapse)
Alpine.plugin(Clipboard)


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







Livewire.start()

// Register the application-owned service worker once.
const supportsServiceWorker = 'serviceWorker' in navigator
    && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1');

if (supportsServiceWorker) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch((error) => {
            console.warn('PWA service worker registration failed:', error);
        });
    });
}

let deferredPwaInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredPwaInstallPrompt = event;

    if (document.getElementById('pwa-install-button')) return;

    const button = document.createElement('button');
    button.id = 'pwa-install-button';
    button.type = 'button';
    button.textContent = 'Install App';
    button.setAttribute('aria-label', 'Install Offer Zone application');
    button.className = 'fixed bottom-20 right-4 z-40 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-lg';

    button.addEventListener('click', async () => {
        if (!deferredPwaInstallPrompt) return;

        deferredPwaInstallPrompt.prompt();
        const choice = await deferredPwaInstallPrompt.userChoice;

        if (choice.outcome === 'accepted') {
            button.remove();
        } else {
            button.textContent = 'Install App';
        }

        deferredPwaInstallPrompt = null;
    });

    document.body.appendChild(button);
});

window.addEventListener('appinstalled', () => {
    deferredPwaInstallPrompt = null;
    document.getElementById('pwa-install-button')?.remove();
});


// Redirect after toast message
Livewire.on('redirect-after', (event) => {
    const data = Array.isArray(event) ? event[0] : event;
    setTimeout(() => {
        window.location.href = data.url;
    }, 5000);
});


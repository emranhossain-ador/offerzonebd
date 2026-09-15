import Clipboard from '@ryangjchandler/alpine-clipboard';
import collapse from '@alpinejs/collapse';
import Swal from 'sweetalert2';

window.Swal = Swal;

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
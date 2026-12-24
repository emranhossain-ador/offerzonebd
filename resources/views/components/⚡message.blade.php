<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

new class extends Component {
    #[On('deleteData')]
    public function deleteData($id, $table)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            abort(401, 'Unauthorized action.');
        }

        $allowedTables = [
            'sim_packages',
            'gaming_packages',
            'order_lists',
            'payment_methods',
            'bill_payments',
            'mobile_recharges',
            'brilliant_recharges',
        ];

        if (!is_string($table) || !in_array($table, $allowedTables, true)) {
            abort(403, 'Table deletion is not allowed.');
        }

        if (!is_numeric($id) || (int) $id < 1) {
            abort(422, 'Invalid record id.');
        }

        DB::table($table)->where('id', (int) $id)->delete();
        $this->dispatch('refresh-table');
    }
};
?>

<div>


    @if (session()->has('success'))
        <script>
            (function() {
                function showSuccess() {
                    _msg('success', @js(session('success')));
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', showSuccess, {
                        once: true
                    });
                } else {
                    showSuccess();
                }
                // document.addEventListener('livewire:navigated', showSuccess, {
                //     once: true
                // });
            })();
        </script>
    @endif

    @if (session()->has('error'))
        <script>
            (function() {
                function showError() {
                    _msg('error', @js(session('error')));
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', showError, {
                        once: true
                    });
                } else {
                    showError();
                }
                // document.addEventListener('livewire:navigated', showError, {
                //     once: true
                // });
            })();
        </script>
    @endif




    <script>
        // Livewire Alert show function
        const showLivewireMessage = (event) => {
            const data = Array.isArray(event) ? event[0] : event;
            _msg(data.status || 'success', data.title || 'Operation successful');
        };

        window.addEventListener('success-toast', showLivewireMessage);

        document.addEventListener('livewire:init', () => {
            Livewire.on('success-toast', showLivewireMessage);
        });


        function _msg(status, message) {
            // console.log(status, message);

            let icon = status == 'success' ?
                `<i class="ri-checkbox-circle-line text-white text-3xl md:text-4xl"></i>` :
                `<i class="ri-prohibited-line text-white text-3xl font-black! md:text-4xl"></i>`;

            // console.log(icon);

            let classColor = status === 'success' ? 'bg-emerald-500' : 'bg-red-500';

            let toast = document.createElement('div');
            toast.className =
                'fixed top-3 md:top-6 right-[50%] md:right-5 translate-x-[120%] opacity-0 z-50 transition-all duration-500 ease-in-out w-[95%] md:w-sm h-fit ' +
                classColor + ' backdrop-blur-sm border-b text-white rounded-md shadow-lg shadow-md border-' + classColor
                .replace('bg-', '') + ' flex items-start justify-between overflow-hidden';
            toast.innerHTML = `
                <div class="flex items-center gap-2 w-full md:w-lg h-full pl-3.5 py-3 md:pl-4 md:py-3.5 text-base md:text-lg pb-4">
                    <span>
                        ${icon}
                    </span>
                    <span class="toast-message"></span>
                </div>
                <span class="cursor-pointer font-black text-xl text-white p-1 m-1 hover:text-white/80 transition-all closeToast"><i class="ri-close-fill"></i></span>
                <div class="absolute bottom-0 left-0 h-1.5 inline-block w-full bg-white/60">
                    <div class="h-full bg-white rounded-full progress-bar"></div>
                </div>
            `;

            toast.querySelector('.toast-message').textContent = String(message ?? 'Operation successful');

            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.remove('translate-x-[120%]', 'opacity-0');
                toast.classList.add('translate-x-[50%]', 'md:translate-x-0', 'opacity-100');
            }, 100);

            setTimeout(() => {
                toast.classList.add('translate-x-[120%]', 'opacity-0');
                toast.classList.remove('translate-x-[50%]', 'md:translate-x-0', 'opacity-100');
                setTimeout(() => {
                    toast.remove();
                }, 500);
            }, 5000);



            $('.closeToast').on('click', function() {
                toast.classList.add('translate-x-[120%]', 'opacity-0');
                toast.classList.remove('translate-x-0', 'opacity-100');
                setTimeout(() => {
                    toast.remove();
                }, 500);
            })
        }
    </script>

</div>

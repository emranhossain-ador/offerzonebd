<?php

use App\Models\Operators;
use App\Models\SimPackages;
use Livewire\Component;

new class extends Component {
    public ?int $operator_id = null;
    public bool $isModalOpen = false;
    public $note = null;

    public function getOperators()
    {
        return Operators::all();
    }

    public function turnOnOperator($id)
    {
        $operator = Operators::find($id);
        $operator->status = 'active';
        $operator->off_reason = null;
        $operator->save();

        $this->dispatch('popup-alert', title: 'Packages Active successful!');

        $this->getOperators();
    }

    public function turnOffOperator($id)
    {
        $this->operator_id = $id;
        $this->isModalOpen = true;
    }

    public function turnOffNote()
    {
        $this->validate([
            'note' => 'required|string|max:255',
        ]);

        $operator = Operators::find($this->operator_id);
        $operator->status = 'inactive';
        $operator->off_reason = $this->note;
        $operator->save();
        $this->isModalOpen = false;
        $this->note = null;

        $this->dispatch('popup-alert', title: 'Packages Deactive successful!');

        $this->getOperators();
    }
};
?>

<div class="space-y-7">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Banglalink Operator -->
        @foreach ($this->getOperators() as $operator)
            @php
                $totalPack = SimPackages::where('operator', $operator->slug)->where('package_type', 'drive')->count();
                $activePack = SimPackages::where('operator', $operator->slug)
                    ->where('package_type', 'drive')
                    ->where('status', 'active')
                    ->count();
                $deactivePack = SimPackages::where('operator', $operator->slug)
                    ->where('package_type', 'drive')
                    ->where('status', 'deactive')
                    ->count();
            @endphp

            <div
                class="border border-border rounded-lg bg-white dark:bg-card p-3 shadow-[0px_3px_5px] shadow-gray-100 dark:shadow-taupe-900 flex items-center gap-5">
                <div
                    class=" w-16 h-16 md:w-20  md:h-20 bg-white dark:bg-white/5 backdrop-blur-xl p-2 rounded-sm shadow-md shrink-0">
                    <img src="{{ asset('assets/images/operator/' . $operator->slug . '.webp') }}" alt=""
                        class="w-full h-full object-cover rounded">
                </div>
                <div class="w-full flex flex-col gap-2">
                    <!-- title -->
                    <div class="flex items-center gap-3">
                        <h1 class="font-semibold text-foreground text-lg">{{ $operator->name }}</h1>
                        @if ($operator->status === 'active')
                            <span
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs text-emerald-500 border border-emerald-500/50 font-medium">Active</span>
                        @else
                            <span
                                class="inline-flex items-center gap-1 rounded-full bg-red-500/10 px-2.5 py-0.5 text-xs text-red-500 border border-red-500/50 font-medium">Inactive</span>
                        @endif
                    </div>
                    <!-- Details -->
                    <div class="grid grid-cols-3">
                        <div class="flex flex-col items-start">
                            <h1 class="text-sm font-medium text-foreground/80">Total Packages</h1>
                            <span class="text-base font-semibold text-foreground">{{ $totalPack }}</span>
                        </div>
                        <div class="flex flex-col items-start">
                            <h1 class="text-sm font-medium text-foreground/80">Active Pack</h1>
                            <span class="text-base font-semibold text-emerald-500">{{ $activePack }}</span>
                        </div>
                        <div class="flex flex-col items-start">
                            <h1 class="text-sm font-medium text-foreground/80">Deactive Pack</h1>
                            <span class="text-base font-semibold text-red-500">{{ $deactivePack }}</span>
                        </div>
                    </div>
                    <!-- Action button -->
                    <div>
                        @if ($operator->status === 'active')
                            <button type="button" wire:click="turnOffOperator('{{ $operator->id }}')"
                                class="w-full flex items-center justify-center bg-red-600 text-white px-3 py-2 rounded cursor-pointer text-sm font-medium hover:bg-red-500 transition-all duration-200"><i
                                    class="ri-shut-down-line mr-1"></i> Turn Off Operator</button>
                        @else
                            <button type="button" wire:click="turnOnOperator('{{ $operator->id }}')"
                                class="w-full flex items-center justify-center bg-emerald-500 text-white px-3 py-2 rounded cursor-pointer text-sm font-medium hover:bg-emerald-600 transition-all duration-200"><i
                                    class="ri-shut-down-line mr-1"></i> Turn On Operator</button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

    </div>


    <!-- Modal -->

    <div x-show="$wire.isModalOpen" x-cloak class="fixed inset-0 z-[9999] "
        @keydown.escape.window="isModalOpen = false">

        {{-- Overlay --}}
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" x-show="$wire.isModalOpen"
            x-transition:enter="transition-opacity duration-300 ease-out" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity duration-200 ease-in"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @click="$wire.isModalOpen = false">
        </div>

        {{-- Modal Container --}}
        <div class="relative min-h-screen flex items-end justify-center">

            <div class="relative w-160 max-w-full mx-1 md:mx-3 bg-card rounded-t-2xl shadow-2xl overflow-y-scroll md:overflow-hidden"
                x-show="$wire.isModalOpen" {{-- Bottom → Top --}}
                x-transition:enter="transform transition ease-out duration-300"
                x-transition:enter-start="translate-y-full opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                {{-- Top → Bottom --}} x-transition:leave="transform transition ease-in duration-200"
                x-transition:leave-start="translate-y-0 opacity-100"
                x-transition:leave-end="translate-y-full opacity-0">

                <form wire:submit.prevent="turnOffNote">
                    {{-- Header --}}
                    <div class="flex items-center justify-between  px-5 py-4 border-b border-border bg-card">
                        <h3 class="text-lg font-semibold text-foreground">
                            Select Operator
                        </h3>
                        <button type="button" @click="$wire.isModalOpen = false"
                            class="w-8 h-8 rounded-lg bg-red-500/10 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition cursor-pointer">
                            <i class="ri-close-line text-lg font-black!"></i>
                        </button>
                    </div>


                    {{-- Body --}}
                    <div class="p-3 md:px-5 md:py-6">
                        <!-- textarea -->
                        <div class="flex flex-col mt-4 gap-1.5">
                            <label for="note" class="text-sm font-semibold">Note</label>
                            <textarea wire:model="note" id="note" cols="30" rows="4" class="textarea resize-none"></textarea>
                        </div>
                    </div>


                    {{-- Footer --}}
                    <div class="flex px-3 py-2.5 md:px-5 md:py-4 border-t border-border bg-card">
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-4 py-2.5 w-full text-center font-semibold cursor-pointer rounded-md bg-primary text-white hover:bg-primary/80 transition disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove>Submit & Turn Off</span>
                            <span wire:loading>Turning Off...</span>
                        </button>
                    </div>
                </form>

            </div>

        </div>


    </div>

</div>

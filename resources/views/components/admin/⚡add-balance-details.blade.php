<?php

use Livewire\Component;
use App\Models\User;
use App\Models\AddBalance;
use App\Models\PaymentMethod;
use App\Models\Transactions;
use App\Models\Notifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

new class extends Component {
    public $recharge;
    public $amount;
    public $reject_reason;

    // Initialize component with recharge data
    public function mount()
    {
        $this->amount = $this->recharge->amount;
        $this->reject_reason = '⚠️ ভুল পেমেন্ট তথ্যের কারণে অ্যাডমিন আপনার রিকোয়েস্টটি বাতিল করেছেন। সঠিক তথ্য দিয়ে পুনরায় রিকোয়েস্ট করুন।';
    }

    // Handle approve recharge request
    public function approveRecharge()
    {
        $approval = DB::transaction(function (): ?array {
            $rechargeRequest = AddBalance::query()
                ->lockForUpdate()
                ->find($this->recharge->id);

            if (!$rechargeRequest || $rechargeRequest->status !== 'pending') {
                return null;
            }

            PaymentMethod::query()
                ->where('name', $rechargeRequest->payment_method)
                ->lockForUpdate()
                ->first();

            $duplicateApprovedReference = AddBalance::query()
                ->whereKeyNot($rechargeRequest->id)
                ->where('payment_method', $rechargeRequest->payment_method)
                ->where('trx_id', $rechargeRequest->trx_id)
                ->where('status', 'approved')
                ->exists();

            if ($duplicateApprovedReference) {
                return ['error' => 'duplicate_reference'];
            }

            $approved = AddBalance::query()
                ->whereKey($rechargeRequest->id)
                ->where('status', 'pending')
                ->update(['status' => 'approved']);

            if ($approved !== 1) {
                return null;
            }

            $user = User::query()->lockForUpdate()->findOrFail($rechargeRequest->user_id);
            $balanceBefore = (float) $user->balance;
            $user->increment('balance', $rechargeRequest->amount);
            $user->refresh();
            $balanceAfter = (float) $user->balance;

            $transaction = Transactions::query()
                ->where('user_id', $user->id)
                ->where('service_id', $rechargeRequest->id)
                ->where('type', 'deposit')
                ->lockForUpdate()
                ->first();

            $transactionData = [
                'user_id' => $user->id,
                'service_id' => $rechargeRequest->id,
                'type' => 'deposit',
                'balance_before' => number_format($balanceBefore, 2, '.', ''),
                'balance_after' => number_format($balanceAfter, 2, '.', ''),
                'status' => 'success',
            ];

            if ($transaction) {
                $transaction->update($transactionData);
            } else {
                Transactions::create($transactionData);
            }

            $amount = number_format((float) $rechargeRequest->amount, 2);
            $description = 'আপনার ৳' . $amount . ' ব্যালেন্স যোগ করার রিকোয়েস্ট অনুমোদিত হয়েছে। '
                . 'নতুন ব্যালেন্স ৳' . number_format($balanceAfter, 2) . '। '
                . 'Request #' . $rechargeRequest->id . ', reference ' . $rechargeRequest->trx_id . '.';

            Notifications::create([
                'title' => 'Balance Added Successfully',
                'user_id' => $user->id,
                'service_id' => $rechargeRequest->id,
                'type' => 'deposit',
                'description' => $description,
                'is_seen' => false,
            ]);

            return [
                'user_id' => (string) $user->id,
                'username' => $user->username,
                'request_id' => $rechargeRequest->id,
                'amount' => $amount,
                'balance_after' => number_format($balanceAfter, 2),
                'trx_id' => $rechargeRequest->trx_id,
            ];
        });

        if ($approval === null) {
            $this->dispatch('status-alert', [
                'title' => 'Request already processed',
                'text' => 'This balance request is no longer pending.',
                'icon' => 'info',
            ]);

            return;
        }

        if (($approval['error'] ?? null) === 'duplicate_reference') {
            $this->dispatch('status-alert', [
                'title' => 'Payment reference already used',
                'text' => 'Another balance request with this payment reference has already been approved.',
                'icon' => 'warning',
            ]);

            return;
        }

        try {
            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => 'Balance Added Successfully'],
                ['en' => 'Your balance request of ৳' . $approval['amount'] . ' was approved. '
                    . 'Your new balance is ৳' . $approval['balance_after'] . '. Request #'
                    . $approval['request_id'] . ', reference ' . $approval['trx_id'] . '.'],
                route('transactions', ['username' => $approval['username']]),
                [$approval['user_id']],
            );
        } catch (\Throwable $exception) {
            Log::warning('Balance approval push notification failed after commit.', [
                'request_id' => $approval['request_id'],
                'exception' => $exception::class,
            ]);
        }

        $this->dispatch('recharge-approved', ['url' => route('admin.add-balance')]);
    }

    // Reject recharge request
    public function rejectRecharge()
    {
        $this->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        $reason = trim($this->reject_reason);
        $rejection = DB::transaction(function () use ($reason): ?array {
            $rechargeRequest = AddBalance::query()
                ->lockForUpdate()
                ->find($this->recharge->id);

            if (!$rechargeRequest || $rechargeRequest->status !== 'pending') {
                return null;
            }

            $rejected = AddBalance::query()
                ->whereKey($rechargeRequest->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'reject_reason' => $reason,
                ]);

            if ($rejected !== 1) {
                return null;
            }

            Transactions::query()
                ->where('user_id', $rechargeRequest->user_id)
                ->where('service_id', $rechargeRequest->id)
                ->where('type', 'deposit')
                ->update(['status' => 'failed']);

            $user = User::query()->lockForUpdate()->findOrFail($rechargeRequest->user_id);
            $currentBalance = number_format((float) $user->balance, 2);
            $amount = number_format((float) $rechargeRequest->amount, 2);
            $description = 'আপনার ৳' . $amount . ' ব্যালেন্স রিকোয়েস্টটি বাতিল করা হয়েছে। '
                . 'কারণ: ' . Str::limit($reason, 80) . ' বর্তমান ব্যালেন্স ৳' . $currentBalance . '. '
                . 'Request #' . $rechargeRequest->id
                . ', reference ' . Str::limit($rechargeRequest->trx_id, 60) . '.';

            Notifications::create([
                'title' => 'Balance Request Rejected',
                'user_id' => $rechargeRequest->user_id,
                'service_id' => $rechargeRequest->id,
                'type' => 'deposit',
                'description' => $description,
                'is_seen' => false,
            ]);

            return [
                'user_id' => (string) $user->id,
                'username' => $user->username,
                'request_id' => $rechargeRequest->id,
                'amount' => $amount,
                'balance' => $currentBalance,
                'trx_id' => $rechargeRequest->trx_id,
                'reason' => $reason,
            ];
        });

        if ($rejection === null) {
            $this->dispatch('status-alert', [
                'title' => 'Request already processed',
                'text' => 'This balance request is no longer pending.',
                'icon' => 'info',
            ]);

            return;
        }

        try {
            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => 'Balance Request Rejected'],
                ['en' => 'Your balance request of ৳' . $rejection['amount'] . ' was rejected. Reason: '
                    . $rejection['reason'] . ' Current balance: ৳' . $rejection['balance']
                    . '. Request #' . $rejection['request_id']
                    . ', reference ' . $rejection['trx_id'] . '.'],
                route('transactions', ['username' => $rejection['username']]),
                [$rejection['user_id']],
            );
        } catch (\Throwable $exception) {
            Log::warning('Balance rejection push notification failed after commit.', [
                'request_id' => $rejection['request_id'],
                'exception' => $exception::class,
            ]);
        }

        $this->dispatch('recharge-rejected', ['url' => route('admin.add-balance')]);
    }
};
?>

<div>

    <!-- Recharge form content will go here -->
    <ul class="pb-4 mb-4">
        <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Payment Method:</span>
            <span class="text-[15px] font-semibold text-foreground capitalize">{{ $recharge->payment_method }}</span>
        </li>
        <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Payment Number:</span>
            <span class="text-[15px] font-semibold text-foreground capitalize">{{ $recharge->payment_number }}</span>
        </li>
        {{-- <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Sender Number:</span>
            <span class="text-[15px] font-semibold text-foreground">{{ $recharge->sender_number }}</span>
        </li> --}}
        <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Amount:</span>
            <span class="text-[15px] font-semibold text-foreground">{{ $recharge->amount }} ৳</span>
        </li>
        <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Transaction ID:</span>
            <span class="text-[15px] font-semibold text-foreground">{{ $recharge->trx_id }}</span>
        </li>
        <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Date:</span>
            <span class="text-[15px] font-semibold text-foreground">
                <i class="ri-calendar-line"></i>
                {{ $recharge->created_at->format('d M Y') . ' - ' . $recharge->created_at->format('h:i A') }}
            </span>
        </li>
        <li class="flex items-center gap-3 py-1">
            <span class="text-sm font-normal text-muted-foreground">Status:</span>
            <span
                class="text-[15px] font-semibold capitalize tracking-wider text-{{ $recharge->status }}">{{ $recharge->status }}</span>
        </li>

    </ul>

    @if ($recharge->status != 'rejected' && $recharge->status != 'approved')
        <div x-data="{ tab: 'approve' }" class="border-t-2 border-dashed border-primary/50 pt-4 space-y-8">
            <div class="flex items-center gap-3">
                <button @click="tab = 'approve'"
                    :class="tab === 'approve' ? 'bg-emerald-500 border border-emerald-500 text-white' :
                        'bg-emerald-500/10 border border-emerald-500/50 text-emerald-500 hover:opacity-80'"
                    class="px-5 py-2 w-full md:w-fit text-sm font-semibold rounded cursor-pointer"><i
                        class="fa-solid fa-check font-black!"></i> Approve</button>
                <button @click="tab = 'reject'"
                    :class="tab === 'reject' ? 'bg-red-500 border border-red-500 text-white' :
                        'bg-red-500/10 border border-red-500/50 text-red-500 hover:opacity-80'"
                    class="px-5 py-2 w-full md:w-fit text-sm font-semibold rounded cursor-pointer"><i
                        class="fa-solid fa-xmark font-black!"></i> Reject</button>
            </div>

            <!-- Tab content -->
            <div
                class="tab-content max-w-lg bg-background/50 rounded-md border border-dashed border-primary/50 p-2 md:p-4">

                <!-- Balance request approve are -->
                <form x-show="tab === 'approve'" x-cloak x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    wire:submit.prevent="approveRecharge" class="space-y-4">

                    <div>
                        <label class="text-sm mb-1 pl-1 block font-normal text-muted-foreground">Amount
                            <span class="text-red-500">*</span>
                        </label>

                        <div class="relative">
                            <span class="input-icon">
                                <i class="fa-solid fa-bangladeshi-taka-sign"></i>
                            </span>
                            <input type="text" value="{{ $recharge->amount }}" readonly
                                class="input-group-input">
                        </div>
                        @error('amount')
                            <span class="text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex justify-end ">
                        <button type="submit" wire:loading.attr="disabled" wire:target="approveRecharge"
                            class="px-5 py-2.5 w-full md:w-fit flex items-center justify-center text-sm font-semibold bg-emerald-500 text-white rounded shadow-[0px_4px_6px] cursor-pointer hover:opacity-80 hover:shadow-emerald-500/50 shadow-emerald-500/30">
                            <span wire:loading.remove wire:target="approveRecharge" class="flex items-center gap-2">
                                <i class="fa-solid fa-check"></i>Approve
                            </span>

                            <span wire:loading wire:target="approveRecharge"
                                class="flex flex-row items-center justify-center gap-2 text-sm font-semibold">
                                <span wire:loading wire:target="approveRecharge"
                                    class="flex items-center justify-center gap-2 text-sm font-semibold">
                                    <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none"
                                        viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                            stroke="currentColor" stroke-width="4"></circle>

                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                        </path>
                                    </svg>
                                </span>
                                Approving...
                            </span>
                        </button>
                    </div>

                </form>


                <!-- Balance request reject are -->
                <form x-show="tab === 'reject'" x-cloak x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    wire:submit.prevent="rejectRecharge" class="space-y-4 ">
                    <div>
                        <label class="text-sm mb-1 pl-1 block font-normal text-muted-foreground">Reject Reason
                            <span class="text-red-500">*</span>
                        </label>

                        <textarea placeholder="Enter Reject Reason" wire:model="reject_reason" class="textarea" cols="4" rows="5"></textarea>
                        @error('reject_reason')
                            <span class="text-red-500">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="flex justify-end ">
                        <button type="submit" wire:loading.attr="disabled" wire:target="rejectRecharge"
                            class="px-5 py-2.5 w-full md:w-fit flex items-center justify-center text-sm font-semibold bg-red-500 text-white rounded shadow-[0px_4px_6px] cursor-pointer hover:opacity-80 hover:shadow-red-500/50 shadow-red-500/30">
                            <span wire:loading.remove wire:target="rejectRecharge" class="flex items-center gap-2">
                                <i class="fa-solid fa-xmark"></i> Reject
                            </span>

                            <span wire:loading wire:target="rejectRecharge"
                                class="flex flex-row items-center justify-center gap-2 text-sm font-semibold">
                                <span wire:loading wire:target="rejectRecharge"
                                    class="flex items-center justify-center gap-2 text-sm font-semibold">
                                    <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none"
                                        viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                            stroke="currentColor" stroke-width="4"></circle>

                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                        </path>
                                    </svg>
                                </span>
                                Rejecting...
                            </span>
                        </button>
                    </div>
                </form>


            </div>

            {{-- <button wire:click="rejectRecharge()"
                class="px-5 py-2.5 text-sm font-semibold bg-red-500 text-white rounded-sm shadow-[0px_4px_6px] cursor-pointer hover:opacity-80 hover:shadow-red-500/50 shadow-red-500/30"><i
                    class="fa-solid fa-xmark"></i> Reject</button>

            <button wire:click="approveRecharge()"
                class="px-5 py-2.5 text-sm font-semibold bg-emerald-500 text-white rounded-sm shadow-[0px_4px_6px] cursor-pointer hover:opacity-80 hover:shadow-emerald-500/50 shadow-emerald-500/30"><i
                    class="fa-solid fa-check"></i> Approve</button> --}}

        </div>
    @endif

</div>

<?php

use Livewire\Component;
use App\Models\BillPayment;
use App\Models\User;
use App\Models\Notifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

new class extends Component {
    public int $id;
    public int $user_id;
    public string $failed_reason;

    public function mount($data)
    {
        $this->id = (int) $data['id'];
        $this->user_id = (int) $data['user_id'];
        $this->failed_reason = '';
    }

    // bill failed
    public function billFailed()
    {
        $this->validate([
            'failed_reason' => 'required',
        ]);

        $reason = trim($this->failed_reason);
        $result = DB::transaction(function () use ($reason): ?array {
            $billPayment = BillPayment::query()->lockForUpdate()->find($this->id);

            if (!$billPayment || $billPayment->status !== 'pending') {
                return null;
            }

            $updated = BillPayment::query()
                ->whereKey($billPayment->id)
                ->where('status', 'pending')
                ->update(['status' => 'failed']);

            if ($updated !== 1) {
                return null;
            }

            $user = User::query()->lockForUpdate()->findOrFail($billPayment->user_id);
            $user->increment('balance', $billPayment->amount);
            $user->refresh();
            $balanceAfter = number_format((float) $user->balance, 2);

            $description = 'বিল পেমেন্টটি ব্যর্থ হয়েছে। ৳' . number_format((float) $billPayment->amount, 2)
                . ' আপনার ওয়ালেটে ফেরত দেওয়া হয়েছে। বর্তমান ব্যালেন্স ৳' . $balanceAfter
                . '। কারণ: ' . Str::limit($reason, 80) . ' Request #' . $billPayment->id . '.';

            Notifications::create([
                'title' => 'বিল পেমেন্ট রিকোয়েস্টটি বাতিল হয়েছে',
                'user_id' => $user->id,
                'service_id' => $billPayment->id,
                'type' => 'bill_payment',
                'description' => $description,
                'is_seen' => false,
            ]);

            return [
                'user_id' => (string) $user->id,
                'username' => $user->username,
                'request_id' => $billPayment->id,
                'amount' => number_format((float) $billPayment->amount, 2),
                'balance' => $balanceAfter,
                'reason' => $reason,
                'description' => $description,
            ];
        });

        if ($result === null) {
            $this->dispatch('status-alert', [
                'title' => 'Request already processed',
                'text' => 'This bill payment is no longer pending.',
                'icon' => 'info',
            ]);

            return;
        }

        try {
            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => 'Bill Payment Failed'],
                ['en' => 'Your bill payment of ৳' . $result['amount'] . ' failed. Reason: '
                    . $result['reason'] . ' Current balance: ৳' . $result['balance']
                    . '. Request #' . $result['request_id']
                    . '. The amount was refunded to your balance.'],
                route('transactions', ['username' => $result['username']]),
                [$result['user_id']],
            );
        } catch (\Throwable $exception) {
            Log::warning('Bill payment failure push notification failed after commit.', [
                'request_id' => $result['request_id'],
                'exception' => $exception::class,
            ]);
        }

        $this->dispatch('popup-alert', [
            'title' => 'Bill Payment Failed!',
            'icon' => 'error',
        ]);

        $this->dispatch('redirect-after', [
            'url' => route('admin.bill-payment-request'),
        ]);
    }
};
?>

<div>
    <!-- bill faild form -->
    <form wire:submit="billFailed" class="overflow-hidden rounded-xl border border-red-500/30 ">
        <div class="flex items-center gap-3 border-b border-red-500/20 bg-red-500/10 px-4 py-4 sm:px-6">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-500 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-x size-5" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="truncate text-base font-bold text-red-500">Failed Transaction</h2>
                <p class="text-xs text-foreground sm:text-sm">Please provide the reason why this transaction
                    failed.</p>
            </div>
        </div>
        <div class="p-4 sm:p-6">
            <label class="mb-2 block text-sm font-medium text-foreground">
                Failure Reason <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <textarea id="failure-reason" wire:model="failed_reason" rows="4" maxlength="500"
                    placeholder="Enter the reason for transaction failure..."
                    class="w-full resize-none rounded-lg border border-red-500/25 bg-red-soft/20 px-4 py-3 pb-8 text-sm text-foreground outline-none placeholder:text-muted-foreground focus:border-red-500/60 focus:ring-2 focus:ring-red-500/20"></textarea>
            </div>
        </div>

        <div class="flex justify-end px-4 pb-4 sm:px-6 sm:pb-6">
            <button type="submit"
                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-red-500 px-6 py-3 text-sm font-semibold text-white transition-all hover:brightness-95 disabled:opacity-50 tracking-wide cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-x size-4" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
                Confirm Failed
            </button>
        </div>
    </form>
</div>

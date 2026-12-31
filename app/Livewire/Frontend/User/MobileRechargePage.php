<?php

namespace App\Livewire\Frontend\User;

use App\Models\MobileRecharge;
use App\Models\Notifications;
use App\Models\Transactions;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Mobile Recharge')]
#[Layout('layouts.user.user-app')]
class MobileRechargePage extends Component
{
    public string $username;
    public int $amount = 20;
    public string $mobile_number;
    public string $operator = '';

    public bool $lowBalance = false;

    public function mount(string $username)
    {
        $this->username = $username;
        $this->amount = 20;

        if(_auth()->balance >= $this->amount)
        {
            $this->lowBalance = false;
        }else{
            $this->lowBalance = true;
        }
    }


    public function updatedMobileNumber()
    {
        $prefixes = [
            '/^(013|017)\d{8}$/' => 'gp',
            '/^(018)\d{8}$/' => 'robi',
            '/^(016)\d{8}$/' => 'airtel',
            '/^(014|019)\d{8}$/' => 'banglalink',
            '/^(015)\d{8}$/' => 'teletalk',
        ];

        $this->mobile_number = trim($this->mobile_number);
        $this->operator = '';

        if (strlen($this->mobile_number) == 11) {
            foreach ($prefixes as $pattern => $operator) {
                if (preg_match($pattern, $this->mobile_number)) {
                    $this->operator = $operator;
                    break;
                }
            }
        }
    }



    public function setAmount(int $amount)
    {
        $this->amount = $amount;

        if(_auth()->balance >= $amount)
        {
            $this->lowBalance = false;
        }else{
            $this->lowBalance = true;
        }
    }

    public function updatedAmount()
    {
        if(_auth()->balance >= $this->amount){
            $this->lowBalance = false;
        }else{
            $this->lowBalance = true;
        }
    }


    public function mobileRecharge()
    {
        $validated = $this->validate([
            'mobile_number' => ['required', 'digits:11', 'regex:/^(013|017|018|016|014|019|015)\d{8}$/'],
            'amount' => ['required', 'integer', 'min:20', 'max:'. _auth()->balance],
        ]);


        $insert = null;

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use (&$insert, $validated) {
                $account = User::whereKey(_auth()->id)->lockForUpdate()->firstOrFail();

                if ((float) $account->balance < (float) $validated['amount']) {
                    throw new \RuntimeException('Insufficient Balance');
                }

                $balanceBefore = (float) $account->balance;
                $account->decrement('balance', $validated['amount']);

                $insert = MobileRecharge::create([
                    'user_id' => $account->id,
                    'mobile_number' => $validated['mobile_number'],
                    'amount' => $validated['amount'],
                    'operator' => $this->operator ?: null,
                ]);

                Transactions::create([
                    'user_id' => $account->id,
                    'service_id' => $insert->id,
                    'type' => 'recharge',
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceBefore - (float) $validated['amount'],
                ]);

                Notifications::create([
                    'title' => 'Mobile recharge request submitted',
                    'user_id' => $account->id,
                    'service_id' => $insert->id,
                    'type' => 'recharge',
                    'role' => 'admin',
                    'description' => '@' . $account->username . ' requested mobile recharge of ৳'
                        . number_format((float) $validated['amount'], 2) . ' for ' . $validated['mobile_number']
                        . ($this->operator ? ' (' . $this->operator . ')' : '')
                        . '. Request #' . $insert->id . '.',
                    'is_seen' => false,
                ]);
            });
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'Insufficient Balance') {
                $account = User::whereKey(_auth()->id)->first();
                $requiredAmount = max(0, (float) $validated['amount'] - (float) ($account->balance ?? 0));

                $this->dispatch('insufficient-balance-alert',
                    title: 'Insufficient Wallet Balance',
                    message: 'Your wallet balance is insufficient to submit this recharge. Please add funds and try again.',
                    currentBalance: number_format((float) ($account->balance ?? 0), 2),
                    packagePrice: number_format((float) $validated['amount'], 2),
                    requiredAmount: number_format($requiredAmount, 2),
                    addBalanceUrl: route('add-balance', ['username' => $this->username])
                );

                return;
            }

            throw $exception;
        }

        if($insert)
        {
            app(\App\Support\AdminRequestEmailDispatcher::class)->dispatch('mobile_recharge', $insert->id);

            try {
                app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                    ['en' => 'New mobile recharge request'],
                    ['en' => '@' . auth()->user()->username . ' requested mobile recharge of ৳'
                        . number_format((float) $validated['amount'], 2) . ' for ' . $validated['mobile_number']
                        . '. Request #' . $insert->id . '. Review it in the admin panel.'],
                    route('admin.mobile-recharge-request')
                );
            } catch (\Throwable $e) {
                \Log::error('OneSignal Notification trigger error: ' . $e->getMessage());
            }

            session()->flash('success', 'Mobile recharge request submitted successfully.');
            return redirect(route('user.home', ['username' => $this->username]));

        }
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;

        return view('livewire.frontend.user.mobile-recharge-page', $data);
    }
}

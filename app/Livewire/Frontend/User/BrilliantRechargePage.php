<?php

namespace App\Livewire\Frontend\User;

use App\Models\BrilliantRecharge;
use App\Models\Notifications;
use App\Models\Transactions;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Brilliant Recharge')]
#[Layout('layouts.user.user-app')]

class BrilliantRechargePage extends Component
{
    public string $username;
    public string $brilliant_number;
    public string $amount;
    
    public bool $lowBalance = false;

    public function mount(string $username){
        $this->username = $username;
        $this->amount = 20;

        if(_auth()->balance >= $this->amount)
        {
            $this->lowBalance = false;
        }else{
            $this->lowBalance = true;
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


    public function brilliantRecharge()
    {
        $validated = $this->validate([
            'brilliant_number' => ['required', 'string', 'regex:/^[A-Za-z0-9 -]{3,50}$/'],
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

                $insert = BrilliantRecharge::create([
                    'user_id' => $account->id,
                    'brilliant_number' => $validated['brilliant_number'],
                    'amount' => $validated['amount'],
                ]);

                Transactions::create([
                    'user_id' => $account->id,
                    'service_id' => $insert->id,
                    'type' => 'brilliant_recharge',
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceBefore - (float) $validated['amount'],
                ]);

                Notifications::create([
                    'title' => 'Brilliant recharge request submitted',
                    'user_id' => $account->id,
                    'service_id' => $insert->id,
                    'type' => 'brilliant_recharge',
                    'role' => 'admin',
                    'description' => '@' . $account->username . ' requested Brilliant recharge of ৳'
                        . number_format((float) $validated['amount'], 2) . ' for ' . $validated['brilliant_number']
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
            app(\App\Support\AdminRequestEmailDispatcher::class)->dispatch('brilliant_recharge', $insert->id);

            try {
                app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                    ['en' => 'New Brilliant recharge request'],
                    ['en' => '@' . auth()->user()->username . ' requested Brilliant recharge of ৳'
                        . number_format((float) $validated['amount'], 2) . ' for ' . $validated['brilliant_number']
                        . '. Request #' . $insert->id . '. Review it in the admin panel.'],
                    route('admin.brilliant-recharge-request')
                );
            } catch (\Throwable $e) {
                \Log::error('OneSignal Notification trigger error: ' . $e->getMessage());
            }


            return redirect(route('user.home', ['username' => $this->username]))->with('success', 'Brilliant recharge request submitted successfully.');

        }
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        return view('livewire.frontend.user.brilliant-recharge-page', $data);
    }
}

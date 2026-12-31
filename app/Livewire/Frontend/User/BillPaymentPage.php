<?php

namespace App\Livewire\Frontend\User;

use App\Models\BillOperators;
use App\Models\BillPayment;
use App\Models\Notifications;
use App\Models\Transactions;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Bill Payment')]
#[Layout('layouts.user.user-app')]
class BillPaymentPage extends Component
{
    public string $username;

    // Bill Input Name
    public string $bill_number;
    public $bill_amount;
    public $mobile_number;
    public $month;
    public $note;

    // Operator Select States
    public int $selectedOperatorId;
    public string $selectedOperatorTitle;
    public string $selectedOperatorSlug;


    public bool $lowBalance = false;

    public function mount(string $username){
        $this->username = $username;
        $this->bill_amount = null;

        if(_auth()->balance >= $this->bill_amount){
            $this->lowBalance = false;
        }else{
            $this->lowBalance = true;
        }
    }



    public function selectOperator(int $id){
        $operator = BillOperators::query()->find($id);
        $this->selectedOperatorId = $operator->id;
        $this->selectedOperatorTitle = $operator->title;
        $this->selectedOperatorSlug = $operator->slug;

        $this->dispatch('operator-select');
    }


    public function updatedBillAmount()
    {
        if(_auth()->balance >= $this->bill_amount){
            $this->lowBalance = false;
        }else{
            $this->lowBalance = true;
        }
    }


    public function billPayment()
    {
        $this->validate([
            'selectedOperatorId' => ['required', 'integer', 'exists:bill_operators,id,status,active'],
            'bill_number' => ['required', 'string', 'regex:/^[A-Za-z0-9 -]{3,50}$/'],
            'bill_amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:99999999.99'],
            'mobile_number' => ['required', 'regex:/^(013|017|018|016|014|019|015)[0-9]{8}$/'],
            'month' => ['required', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $insert = null;

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use (&$insert) {
                $account = User::whereKey(_auth()->id)->lockForUpdate()->firstOrFail();

                if ((float) $account->balance < (float) $this->bill_amount) {
                    throw new \RuntimeException('Insufficient Balance');
                }

                $balanceBefore = (float) $account->balance;
                $account->decrement('balance', $this->bill_amount);

                $insert = BillPayment::create([
                    'user_id' => $account->id,
                    'operator_id' => $this->selectedOperatorId,
                    'bill_number' => $this->bill_number,
                    'amount' => $this->bill_amount,
                    'mobile_number' => $this->mobile_number,
                    'month' => $this->month,
                    'note' => $this->note,
                ]);

                Transactions::create([
                    'user_id' => $account->id,
                    'service_id' => $insert->id,
                    'type' => 'bill_payment',
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceBefore - (float) $this->bill_amount,
                ]);

                Notifications::create([
                    'title' => 'Bill payment request submitted',
                    'user_id' => $account->id,
                    'service_id' => $insert->id,
                    'type' => 'bill_payment',
                    'role' => 'admin',
                    'description' => '@' . $account->username . ' submitted bill payment of ৳'
                        . number_format((float) $this->bill_amount, 2) . ' for bill ' . $this->bill_number
                        . ' (mobile ' . $this->mobile_number . ', month ' . $this->month . '). Request #' . $insert->id . '.',
                    'is_seen' => false,
                ]);
            });
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'Insufficient Balance') {
                $account = User::whereKey(_auth()->id)->first();
                $requiredAmount = max(0, (float) $this->bill_amount - (float) ($account->balance ?? 0));

                $this->dispatch('insufficient-balance-alert',
                    title: 'Insufficient Wallet Balance',
                    message: 'Your wallet balance is insufficient to submit this bill payment. Please add funds and try again.',
                    currentBalance: number_format((float) ($account->balance ?? 0), 2),
                    packagePrice: number_format((float) $this->bill_amount, 2),
                    requiredAmount: number_format($requiredAmount, 2),
                    addBalanceUrl: route('add-balance', ['username' => $this->username])
                );

                return;
            }

            throw $exception;
        }

        if($insert)
        {
            app(\App\Support\AdminRequestEmailDispatcher::class)->dispatch('bill_payment', $insert->id);

            try {
                app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                    ['en' => 'New bill payment request'],
                    ['en' => '@' . auth()->user()->username . ' submitted bill payment of ৳'
                        . number_format((float) $this->bill_amount, 2) . ' for bill ' . $this->bill_number
                        . '. Request #' . $insert->id . '. Review it in the admin panel.'],
                    route('admin.bill-payment-details', ['id' => $insert->id]),
                );
            } catch (\Throwable $e) {
                \Log::error('OneSignal Notification trigger error: ' . $e->getMessage());
            }


            return redirect(route('user.home', ['username' => $this->username]))->with('success', 'Bill payment request submitted successfully.');
        }else{
            session()->flash('error', 'Something went wrong');
        }

    }



    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        $data['billOperators'] = BillOperators::query()->where('status', 'active')->get();

        return view('livewire.frontend.user.bill-payment-page', $data);
    }
}

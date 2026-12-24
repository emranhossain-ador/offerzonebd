<?php

namespace App\Livewire\Frontend\User;

use App\Models\AddBalance;
use App\Models\Notifications;
use App\Models\PaymentMethod;
use App\Models\Transactions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Add Balance')]
#[Layout('layouts.user.user-app')]
class AddBalancePage extends Component
{
    public $username;

    public $pageTitle = 'amount';
    public $step = 1;
    public int $amount;

    public $pay_method_id = '';
    public $pay_method_name = '';
    public $payment_number = '';

    public $trx_id = '';

    public bool $is_btn_disable = true;
    public bool $is_sbtn_disable = true;


    public function mount(string $username)
    {
        $this->username = $username;
        $this->pageTitle = 'amount';
        $this->step = 1;
        $this->amount = 0;
        $this->pay_method_id = '';
        $this->pay_method_name = '';
        $this->payment_number = '';
        $this->trx_id = '';
        $this->is_btn_disable = true;
        $this->is_sbtn_disable = true;
    }


    public function rechargeAmount()
    {
        $this->step = 2;
        $this->pageTitle = 'Payment Method';
    }


    public function previousStep()
    {
        $this->step--;

        if ($this->step == 1) {
            $this->pageTitle = 'Amount';
        } elseif ($this->step == 2) {
            $this->pageTitle = 'Payment Method';
        }
    }


    public function nextStep(string $title, string $amount, int $step)
    {
        $this->amount = $amount;
        $this->step = $step;
        $this->pageTitle = $title;
        
    }
    

    public function paymentMethod(string $title, string $id, int $step)
    {

        $method = PaymentMethod::whereKey($id)
            ->where('status', 'active')
            ->firstOrFail();

        $this->pay_method_id = $method->id;
        $this->pay_method_name = $method->name;
        $this->payment_number = $method->pay_number;
        $this->step = $step;
        $this->pageTitle = $title;
    }


    public function updatedTrxId()
    {
        if(strlen($this->trx_id) > 5){
            $this->is_sbtn_disable = false;
        }else{
            $this->is_sbtn_disable = true;
        }
    }

    public function addbalance()
    {
        // 1. Validation
        $this->validate([
            'trx_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{6,100}$/'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'pay_method_id' => ['required', 'integer', 'exists:payment_methods,id,status,active'],
        ]);

        $insert = AddBalance::create([
            'user_id' => _auth()->id,
            'amount' => $this->amount,
            'trx_id' => $this->trx_id,
            'payment_method' => $this->pay_method_name,
            'payment_number' => $this->payment_number,
        ]);

        if($insert)
        {
            //Add Transactions data
            $transactionData = Transactions::create([
                'user_id' => _auth()->id,
                'service_id' => $insert->id,
                'type' => 'deposit',
            ]);

            Notifications::create([
                'title' => 'Wallet balance request submitted',
                'user_id' => _auth()->id,
                'service_id' => $insert->id,
                'type' => 'deposit',
                'role' => 'admin',
                'is_seen' => false,
            ]);


            try {
                app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                    ['en' => 'New wallet balance request'],
                    ['en' => 'A wallet recharge request of ৳' . number_format((float) $this->amount, 2) . ' requires review.'],
                    route('admin.add-balance')
                );
            } catch (\Exception $e) {
                \Log::error('OneSignal Notification trigger error: ' . $e->getMessage());
            }


            if($transactionData){
                
                session()->flash('success', 'Wallet balance request submitted successfully.');
                return redirect(route('user.home', ['username' => $this->username]));
            }

        }
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        $data['paymentMethods'] = PaymentMethod::where('status', 'active')->get();

        return view('livewire.frontend.user.add-balance-page', $data);
    }
}

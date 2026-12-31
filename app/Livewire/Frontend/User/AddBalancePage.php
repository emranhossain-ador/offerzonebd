<?php

namespace App\Livewire\Frontend\User;

use App\Models\AddBalance;
use App\Models\Notifications;
use App\Models\PaymentMethod;
use App\Models\Transactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
        $this->validate([
            'trx_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{6,100}$/'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'pay_method_id' => ['required', 'integer', 'exists:payment_methods,id,status,active'],
        ]);

        $requestData = DB::transaction(function (): array {
            $user = auth()->user();
            $paymentMethod = PaymentMethod::query()
                ->whereKey($this->pay_method_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $duplicateReference = AddBalance::query()
                ->where('payment_method', $paymentMethod->name)
                ->where('trx_id', $this->trx_id)
                ->whereIn('status', ['pending', 'approved'])
                ->exists();

            if ($duplicateReference) {
                throw ValidationException::withMessages([
                    'trx_id' => 'This payment reference is already attached to an active or approved request.',
                ]);
            }

            $balanceRequest = AddBalance::create([
                'user_id' => $user->id,
                'amount' => $this->amount,
                'trx_id' => $this->trx_id,
                'payment_method' => $paymentMethod->name,
                'payment_number' => $paymentMethod->pay_number,
            ]);

            Transactions::create([
                'user_id' => $user->id,
                'service_id' => $balanceRequest->id,
                'type' => 'deposit',
            ]);

            Notifications::create([
                'title' => 'Wallet balance request submitted',
                'user_id' => $user->id,
                'service_id' => $balanceRequest->id,
                'type' => 'deposit',
                'role' => 'admin',
                'description' => Str::limit($user->username, 40) . ' requested ৳' . number_format((float) $balanceRequest->amount, 2)
                    . ' (request #' . $balanceRequest->id . ', reference ' . Str::limit($balanceRequest->trx_id, 60) . ').',
                'is_seen' => false,
            ]);

            return [
                'id' => $balanceRequest->id,
                'amount' => (float) $balanceRequest->amount,
                'trx_id' => $balanceRequest->trx_id,
                'username' => $user->username,
            ];
        });

        app(\App\Support\AdminRequestEmailDispatcher::class)->dispatch('balance_add', $requestData['id']);

        try {
            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => 'New balance request'],
                ['en' => '@' . $requestData['username'] . ' requested ৳' . number_format($requestData['amount'], 2)
                    . '. Request #' . $requestData['id'] . ', payment reference ' . $requestData['trx_id'] . '.'],
                route('admin.add-balance-details', ['id' => $requestData['id']]),
            );
        } catch (\Throwable $exception) {
            Log::warning('Balance request push notification failed after commit.', [
                'request_id' => $requestData['id'],
                'exception' => $exception::class,
            ]);
        }

        session()->flash('success', 'Wallet balance request submitted successfully.');

        return redirect()->route('user.home', ['username' => $this->username]);
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        $data['paymentMethods'] = PaymentMethod::where('status', 'active')->get();

        return view('livewire.frontend.user.add-balance-page', $data);
    }
}

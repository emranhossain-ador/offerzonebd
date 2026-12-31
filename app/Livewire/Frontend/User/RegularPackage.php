<?php

namespace App\Livewire\Frontend\User;

use App\Models\Notifications;
use App\Models\OrderList;
use App\Models\SimPackages;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Regular Package')]
#[Layout('layouts.user.user-app')]
class RegularPackage extends Component
{
    public string $username;
    public $operator = 'gp';
    public $type = 'all';

    public $showSelectedOffer = false;
    public $orderConfirmModal = false;

    public $selectedpackage = null;

    public $mobile_number = null;
    public bool $purchaseProcessing = false;
    

    public function mount(string $username)
    {
        $this->username = $username;
    }


    public function packages()
    {
        return SimPackages::query()
            ->where('status', 'active')
            ->where('package_type', 'regular')
            ->when($this->operator, function ($query) {
                $query->where('operator', $this->operator);
            })
            ->when($this->type !== 'all', function ($query) {
                $query->where('type', $this->type);
            })
            ->orderBy('price', 'asc')
            ->get();
    }


    public function filterByOperator(string $operator)
    {
        $this->operator = $operator;
    }

    public function filterByType(string $type)
    {
        $this->type = $type;
    }



    public function selectedPack(int $id)
    {
        $package = SimPackages::findOrFail($id);
        $this->selectedpackage = $package;
        $this->showSelectedOffer = true;
    }

    public function closeSelectedOffer()
    {
        $this->showSelectedOffer = false;
        $this->mobile_number = '';
    }


    public function backToSelectedOffer(){
        $this->showSelectedOffer = true;
        $this->orderConfirmModal = false;
    }


    public function closeOrderConfirmModal(){
        $this->orderConfirmModal = false;
        $this->mobile_number = '';

    }

    public function selectPackageSave()
    {

        $this->validate([
            'mobile_number' => ['required', 'digits:11', 'regex:/^(013|017|018|016|014|019|015)\d{8}$/'],
        ]);

        if($this->mobile_number ){
            $this->showSelectedOffer = false;
            $this->orderConfirmModal = true;

        }else{
            $this->showSelectedOffer = true;
        }

    }



    public function confirmPurchase()
    {
        if ($this->purchaseProcessing) {
            return;
        }

        $this->purchaseProcessing = true;

        $order_id = $this->_orderId();
        $user = _auth();

        if (!$this->selectedpackage?->id) {
            $this->purchaseProcessing = false;
            session()->flash('error', 'Invalid package selection');
            return redirect()->route('user.home', ['username' => $this->username]);
        }

        $package = SimPackages::whereKey($this->selectedpackage->id)
            ->where('status', 'active')
            ->where('package_type', 'regular')
            ->lockForUpdate()
            ->first();

        if (!$package) {
            $this->purchaseProcessing = false;
            session()->flash('error', 'Package is no longer available');
            return redirect()->route('user.home', ['username' => $this->username]);
        }

        if ((float) $user->balance < (float) $package->price) {
            $requiredAmount = (float) $package->price - (float) $user->balance;

            $this->dispatch('insufficient-balance-alert',
                title: 'Insufficient Wallet Balance',
                message: 'Your wallet balance is insufficient to purchase this package. Please add funds and try again.',
                currentBalance: number_format((float) $user->balance, 2),
                packagePrice: number_format((float) $package->price, 2),
                requiredAmount: number_format(max(0, $requiredAmount), 2),
                addBalanceUrl: route('add-balance', ['username' => $this->username])
            );

            $this->purchaseProcessing = false;
            return;
        }

        $insertData = null;

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use (&$insertData, $order_id, $package) {
                $account = User::whereKey(_auth()->id)->lockForUpdate()->firstOrFail();

                if ((float) $account->balance < (float) $package->price) {
                    throw new \RuntimeException('Insufficient Balance');
                }

                $account->decrement('balance', $package->price);

                $insertData = OrderList::create([
                    'order_id' => $order_id,
                    'user_id' => $account->id,
                    'is_guest' => false,
                    'sim_package_id' => $package->id,
                    'order_type' => 'sim_package',
                    'title' => $package->title,
                    'price' => $package->price,
                    'offer_number' => $this->mobile_number,
                    'customer_phone' => $this->mobile_number,
                    'operator' => $package->operator,
                    'validity' => $package->validity,
                    'package_type' => $package->package_type,
                    'package_category' => $package->type,
                    'customer_name' => $account->name,
                    'customer_email' => $account->email,
                    'customer_username' => $account->username,
                    'payment_status' => 'pending',
                    'status' => 'pending',
                ]);

                Notifications::create([
                    'user_id' => $account->id,
                    'title' => 'Regular Package Order',
                    'service_id' => $insertData->id,
                    'role' => 'admin',
                    'type' => 'order',
                    'description' => '@' . $account->username . ' ordered "' . Str::limit($package->title, 60)
                        . '" (৳' . number_format((float) $package->price, 2) . '). Order #' . $order_id . '.',
                    'is_seen' => false,
                ]);
            });
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'Insufficient Balance') {
                $account = User::whereKey(_auth()->id)->first();
                $requiredAmount = max(0, (float) $package->price - (float) ($account->balance ?? 0));

                $this->dispatch('insufficient-balance-alert',
                    title: 'Insufficient Wallet Balance',
                    message: 'Your wallet balance is insufficient to purchase this package. Please add funds and try again.',
                    currentBalance: number_format((float) ($account->balance ?? 0), 2),
                    packagePrice: number_format((float) $package->price, 2),
                    requiredAmount: number_format($requiredAmount, 2),
                    addBalanceUrl: route('add-balance', ['username' => $this->username])
                );

                $this->purchaseProcessing = false;
                return;
            }

            $this->purchaseProcessing = false;
            session()->flash('error', $exception->getMessage());
            return redirect()->route('add-balance', ['username' => $this->username]);
        } catch (\Throwable $exception) {
            $this->purchaseProcessing = false;
            \Illuminate\Support\Facades\Log::error('Regular package purchase failed', ['message' => $exception->getMessage()]);
            session()->flash('error', 'Failed to purchase Regular Package');
            return redirect()->route('user.home', ['username' => $this->username]);
        }

        if ($insertData) {
            app(\App\Support\AdminRequestEmailDispatcher::class)->dispatch('sim_package_order', $insertData->id);

            try {
                app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                    ['en' => 'New regular SIM package order'],
                    ['en' => '@' . $insertData->customer_username . ' ordered ' . Str::limit($package->title, 60)
                        . ' for ৳' . number_format((float) $package->price, 2) . '. Order #' . $insertData->order_id . '.'],
                    route('admin.order-details', ['order_id' => $insertData->order_id]),
                );
            } catch (\Throwable $notificationException) {
                \Illuminate\Support\Facades\Log::warning('Regular package OneSignal notification failed', [
                    'message' => $notificationException->getMessage(),
                ]);
            }
        }

        $this->purchaseProcessing = false;
        session()->flash('success', 'Regular package order placed successfully.');
        return redirect()->route('user.home', ['username' => $this->username]);
    }


    public function _orderId(){
        do {
            $orderId = strtoupper(Str::random(10));
        } while (OrderList::where('order_id', $orderId)->exists());

        return $orderId;
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        $data['packages'] = $this->packages();
        // dd($data['packages']);exit();

        return view('livewire.frontend.user.regular-package', $data);
    }
}

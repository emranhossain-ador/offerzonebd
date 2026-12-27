<?php

namespace App\Livewire\Frontend\User;

use App\Models\OrderList;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

#[Title('My Orders')]
#[Layout('layouts.user.user-app')]
class MyOrdersPage extends Component
{

    public string $usrname;
    public int $user_id;

    public bool $showDetails = false;

    public $orderDetails = null;

    public string $package_type = 'drive';

    public function mount(string $username)
    {
        $this->usrname = $username;
        $this->user_id = _getByUsername($username)->id;
    }


    public function getMyOrders(): LengthAwarePaginator
    {
        return OrderList::query()
            ->select(['id', 'order_id', 'user_id', 'sim_package_id', 'gaming_package_id', 'order_type', 'title', 'price', 'offer_number', 'operator', 'validity', 'package_type', 'package_category', 'game_name', 'player_id', 'customer_phone', 'payment_status', 'status', 'created_at'])
        ->when($this->package_type === 'drive', function ($query) {
            return $query->where('package_type', 'drive');
        })
        ->when($this->package_type === 'gaming_package', function ($query) {
            return $query->where('order_type', 'gaming_package');
        })
        ->where('user_id', $this->user_id)
        ->latest()
        ->paginate(20);
    }


    public function packageFilter(string $type)
    {
        $this->package_type = $type;
    }


    public function orderDetailShow(int $id){
        $order = OrderList::query()
            ->whereKey($id)
            ->where('user_id', _auth()->id)
            ->firstOrFail();

        if($order)
        {
            $this->orderDetails = $order;
            $this->showDetails = true;
        }
    }


    public function closeDetails(){
        $this->showDetails = false;
    }


    public function render()
    {

        $data = [];
        $data['username'] = $this->usrname;
        $data['orders'] = $this->getMyOrders();

        return view('livewire.frontend.user.my-orders-page', $data);
    }
}

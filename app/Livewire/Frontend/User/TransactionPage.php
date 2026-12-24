<?php

namespace App\Livewire\Frontend\User;

use App\Models\Transactions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Component;

use Livewire\Attributes\Title;
use Livewire\Attributes\Layout;

#[Title('Transactions')]
#[Layout('layouts.user.user-app')]
class TransactionPage extends Component
{

    public string $username;
    public ?Transactions $selectedTransaction = null;
    public bool $showDetails = false;

    public function mount(string $username): void
    {
        $this->username = $username;
    }

    public function getTransactionsProperty(): LengthAwarePaginator
    {
        return Transactions::query()
            ->select(['id', 'user_id', 'service_id', 'type', 'balance_before', 'balance_after', 'status', 'created_at'])
            ->where('user_id', _auth()->id)
            ->orderByDesc('id')
            ->paginate(30);
    }


    public function viewTransaction(int $id): void
    {
        $this->selectedTransaction = Transactions::query()
                                    ->where('id', $id)
                                    ->where('user_id', _auth()->id)
                                    ->firstOrFail();
        $this->showDetails = true;
    }


    public function closeDetails(): void
    {
        $this->showDetails = false;
    }


    public function render()
    {
        $data = [];
        $data['username'] = $this->username;
        $data['transactions'] = $this->transactions;

        return view('livewire.frontend.user.transaction-page', $data);
    }
}

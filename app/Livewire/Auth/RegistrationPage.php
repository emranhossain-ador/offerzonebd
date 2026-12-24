<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Registration')]
#[Layout('layouts.app')]
class RegistrationPage extends Component
{

    public $name = '';
    public $username = '';
    public $email = '';
    public $phone = '';
    public $password = '';
    public $password_confirmation = '';


    public function register()
    {
        // Registration logic here
        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'regex:/^(013|017|018|016|014|019|015)[0-9]{8}$/'],
            'password' => ['required', 'string', 'min:10', 'max:255'],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);


        $this->dispatch('success-toast', status:'success', title: "Registration successful");

        $this->dispatch('redirect-after', url: route('login'));
    }

    public function render()
    {
        return view('livewire.auth.registration-page');
    }
}

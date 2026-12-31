<?php

namespace App\Livewire\Frontend;

use App\Models\Operators;
use App\Models\PaymentMethod;
use App\Models\SimPackages;
use App\Models\OrderList;
use App\Models\Notifications;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Offers')]
#[Layout('layouts.app')]
class Offers extends Component
{
    public string $operator = 'gp';
    public string $type = 'all';

    // Two-step purchase modal state (UI only).
    public bool $purchaseModalOpen = false;
    public bool $purchaseSubmitting = false;
    public int $purchaseStep = 1;
    public ?int $selectedPackageId = null;
    public string $mobileNumber = '';
    public ?int $selectedPaymentMethodId = null;
    public string $trxId = '';
    public ?string $purchaseError = null;
    public ?string $paymentSubmissionNotice = null;

    public function mount(): void
    {
        $firstActive = Operators::query()->where('status', 'active')->orderBy('id')->first();

        if ($firstActive) {
            $this->operator = $firstActive->slug;
        }
    }

    protected function rules(): array
    {
        return array_merge($this->stepOneRules(), [
            'trxId' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{6,100}$/'],
        ]);
    }

    protected function stepOneRules(): array
    {
        return [
            'mobileNumber' => ['required', 'digits:11', 'regex:/^(013|017|018|016|014|019|015)\d{8}$/'],
            'selectedPaymentMethodId' => ['required', 'integer', 'exists:payment_methods,id,status,active'],
        ];
    }

    protected function messages(): array
    {
        return [
            'mobileNumber.required' => 'Please enter your mobile number.',
            'mobileNumber.digits' => 'Enter a valid 11-digit Bangladesh mobile number (01XXXXXXXXX).',
            'mobileNumber.regex' => 'Enter a valid Bangladesh mobile number (01XXXXXXXXX).',
            'selectedPaymentMethodId.required' => 'Please select a payment method.',
            'selectedPaymentMethodId.exists' => 'The selected payment method is currently unavailable.',
            'trxId.required' => 'Please enter your transaction ID.',
            'trxId.string' => 'Enter a valid transaction ID.',
            'trxId.regex' => 'Transaction ID must be 6–100 letters, numbers, hyphens or underscores only.',
        ];
    }

    public function filterByOperator(string $operator): void
    {
        $this->operator = $operator;
    }

    public function filterByType(string $type): void
    {
        $this->type = $type;
    }

    public function updatedMobileNumber(): void
    {
        $this->mobileNumber = preg_replace('/\D/', '', $this->mobileNumber) ?? '';

        if (strlen($this->mobileNumber) === 11) {
            $this->validateOnly('mobileNumber');
        } else {
            $this->resetValidation('mobileNumber');
        }
    }

    public function updatedTrxId(): void
    {
        $this->trxId = trim($this->trxId);

        if (strlen($this->trxId) >= 6) {
            $this->validateOnly('trxId');
        } else {
            $this->resetValidation('trxId');
        }
    }

    public function openPurchaseModal(int $packageId): void
    {
        $package = SimPackages::whereKey($packageId)->where('status', 'active')->first();

        if (!$package) {
            $this->purchaseError = 'This package is no longer available. Please choose another offer.';
            return;
        }

        $this->resetPurchaseModalState();
        $this->selectedPackageId = $package->id;
        $this->purchaseModalOpen = true;
    }

    /**
     * Hide the modal first and keep its contents intact while the Alpine
     * exit transition runs; state is cleared only after the transition ends.
     */
    public function closePurchaseModal(): void
    {
        $this->purchaseModalOpen = false;
    }

    public function finishClosePurchaseModal(): void
    {
        if (!$this->purchaseModalOpen) {
            $this->resetPurchaseModalState();
        }
    }

    public function selectPaymentMethod(int $methodId): void
    {
        $isActive = PaymentMethod::whereKey($methodId)->where('status', 'active')->exists();

        if (!$isActive) {
            $this->addError('selectedPaymentMethodId', 'The selected payment method is currently unavailable.');
            return;
        }

        $this->selectedPaymentMethodId = $methodId;
        $this->resetValidation('selectedPaymentMethodId');
        $this->purchaseError = null;
    }

    public function nextPurchaseStep(): void
    {
        $this->validate($this->stepOneRules());

        if (!$this->selectedPackage || !$this->selectedPaymentMethod) {
            $this->purchaseError = 'The selected package or payment method is no longer available.';
            return;
        }

        $this->purchaseError = null;
        $this->purchaseStep = 2;
    }

    public function backToStepOne(): void
    {
        $this->purchaseStep = 1;
        $this->paymentSubmissionNotice = null;
        $this->purchaseError = null;
    }

    public function confirmPackagePurchase(): void
    {
        if ($this->purchaseSubmitting) {
            return;
        }

        $this->purchaseSubmitting = true;

        try {
            $this->validate();
        } catch (ValidationException $exception) {
            $this->purchaseSubmitting = false;
            throw $exception;
        }

        if (!$this->selectedPackage || !$this->selectedPaymentMethod) {
            $this->purchaseSubmitting = false;
            $this->purchaseError = 'The selected package or payment method is no longer available.';
            return;
        }

        try {
            $order = DB::transaction(function () {
                $package = SimPackages::query()->whereKey($this->selectedPackageId)->where('status', 'active')->lockForUpdate()->first();

                $paymentMethod = PaymentMethod::query()->whereKey($this->selectedPaymentMethodId)->where('status', 'active')->lockForUpdate()->first();

                if (!$package || !$paymentMethod) {
                    throw ValidationException::withMessages([
                        'selectedPaymentMethodId' => 'The selected package or payment method is no longer available.',
                    ]);
                }

                $transactionId = strtoupper(trim($this->trxId));
                $duplicateReference = OrderList::query()
                    ->where('payment_method_id', $paymentMethod->id)
                    ->where('transaction_id', $transactionId)
                    ->whereIn('payment_status', ['pending', 'verified'])
                    ->exists();

                if ($duplicateReference) {
                    throw ValidationException::withMessages([
                        'trxId' => 'This payment reference is already attached to an existing order.',
                    ]);
                }

                do {
                    $orderId = strtoupper(Str::random(10));
                } while (OrderList::query()->where('order_id', $orderId)->exists());

                $authenticatedUser = auth()->user();

                return OrderList::create([
                    'order_id' => $orderId,
                    'user_id' => $authenticatedUser?->id,
                    'is_guest' => $authenticatedUser === null,
                    'sim_package_id' => $package->id,
                    'gaming_package_id' => null,
                    'order_type' => 'sim_package',
                    'title' => $package->title,
                    'price' => $package->price,
                    'offer_number' => $this->mobileNumber,
                    'customer_phone' => $this->mobileNumber,
                    'operator' => $package->operator,
                    'validity' => $package->validity,
                    'package_type' => $package->package_type,
                    'package_category' => $package->type,
                    'payment_method_id' => $paymentMethod->id,
                    'transaction_id' => $transactionId,
                    'payment_status' => 'pending',
                    'status' => 'pending',
                    'customer_name' => $authenticatedUser?->name,
                    'customer_username' => $authenticatedUser?->username,
                    'customer_email' => $authenticatedUser?->email,
                ]);
            });
        } catch (ValidationException $exception) {
            $this->purchaseSubmitting = false;
            throw $exception;
        } catch (\Throwable $exception) {
            $this->purchaseSubmitting = false;
            Log::error('Public package purchase failed', ['message' => $exception->getMessage()]);
            $this->purchaseError = 'We could not submit your order. Please try again.';
            return;
        }

        $this->purchaseError = null;
        $this->paymentSubmissionNotice = null;

        app(\App\Support\AdminRequestEmailDispatcher::class)->dispatch('public_package_order', $order->id);

        try {
            $customerLabel = $order->is_guest
                ? 'Guest (' . $order->customer_phone . ')'
                : '@' . ($order->customer_username ?: 'registered-user');

            Notifications::create([
                'title' => $order->is_guest ? 'New Guest SIM Package Order' : 'New SIM Package Order',
                'user_id' => null,
                'service_id' => $order->id,
                'role' => 'admin',
                'type' => 'order',
                'description' => $customerLabel . ' ordered "' . Str::limit($order->title, 60)
                    . '" (৳' . number_format((float) $order->price, 2)
                    . '). Order #' . $order->order_id
                    . ', payment reference ' . Str::limit($order->transaction_id ?: 'N/A', 60) . '.',
                'is_seen' => false,
            ]);

            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => $order->is_guest ? 'New Guest Package Order' : 'New Package Order'],
                ['en' => $customerLabel . ' ordered ' . Str::limit($order->title, 60)
                    . ' for ৳' . number_format((float) $order->price, 2)
                    . '. Order #' . $order->order_id . '.'],
                route('admin.order-details', ['order_id' => $order->order_id]),
            );
        } catch (\Throwable $notificationException) {
            Log::warning('Package purchase notification failed after commit.', [
                'order_id' => $order->order_id,
                'exception' => $notificationException->getMessage(),
            ]);
        }

        $this->dispatch('success-toast', status: 'success', title: 'Order submitted successfully! Your order ID is #' . $order->order_id . '.');

        $this->closePurchaseModal();
        $this->dispatch('$refresh');
    }

    /** Backwards-compatible alias for package submit action. */
    public function submitPackagePayment(): void
    {
        $this->confirmPackagePurchase();
    }

    public function getSelectedPackageProperty(): ?SimPackages
    {
        return $this->selectedPackageId ? SimPackages::whereKey($this->selectedPackageId)->where('status', 'active')->first() : null;
    }

    /** Active payment methods from the existing payment_methods table. */
    public function getPaymentMethodsProperty(): Collection
    {
        return PaymentMethod::query()->where('status', 'active')->orderBy('id')->get();
    }

    public function getSelectedPaymentMethodProperty(): ?PaymentMethod
    {
        return $this->selectedPaymentMethodId ? $this->paymentMethods->firstWhere('id', $this->selectedPaymentMethodId) : null;
    }

    public function getCanProceedToPaymentStepProperty(): bool
    {
        return filled($this->mobileNumber) && preg_match('/^(013|017|018|016|014|019|015)\d{8}$/', $this->mobileNumber) === 1 && $this->selectedPaymentMethod instanceof PaymentMethod && $this->selectedPackage instanceof SimPackages;
    }

    public function getCanConfirmPackagePurchaseProperty(): bool
    {
        return $this->canProceedToPaymentStep && preg_match('/^[A-Za-z0-9_-]{6,100}$/', trim($this->trxId)) === 1;
    }

    /**
     * Purchase data prepared for the future backend insert. All IDs, pricing and
     * names are resolved from the database/auth context, never from the client.
     * Payment status stays separate from purchase status; both remain pending
     * until an admin/back-office verifies the submitted transaction reference.
     *
     * Future mapping (existing schema conventions):
     * - order_lists: user_id, sim_package_id, order_type, title, price, offer_number, status
     * - add_balance / transactions: pay_method_id, payment_method, payment_number, trx_id, status
     */
    public function getPurchasePayloadProperty(): array
    {
        $package = $this->selectedPackage;
        $method = $this->selectedPaymentMethod;

        return [
            'user_id' => auth()->id(),
            'sim_package_id' => $package?->id,
            'order_type' => 'sim_package',
            'title' => $package?->title,
            'price' => $package?->price,
            'offer_number' => $this->mobileNumber,
            'pay_method_id' => $method?->id,
            'payment_method' => $method?->name,
            'payment_number' => $method?->pay_number,
            'trx_id' => trim($this->trxId),
            'payment_status' => 'pending',
            'purchase_status' => 'pending',
            'created_at' => now(),
        ];
    }

    private function resetPurchaseModalState(): void
    {
        $this->purchaseStep = 1;
        $this->selectedPackageId = null;
        $this->purchaseSubmitting = false;
        $this->mobileNumber = '';
        $this->selectedPaymentMethodId = null;
        $this->trxId = '';
        $this->purchaseError = null;
        $this->paymentSubmissionNotice = null;
        $this->resetValidation();
    }

    public function render()
    {
        $operators = Operators::query()->orderBy('id')->get();

        $selectedOperator = $operators->firstWhere('slug', $this->operator);

        $packages = SimPackages::query()
            ->where('status', 'active')
            ->where('package_type', 'drive')
            ->when($this->operator, function ($query) {
                $query->where('operator', $this->operator);
            })
            ->when($this->type !== 'all', function ($query) {
                $query->where('type', $this->type);
            })
            ->orderByRaw('CAST(price AS DECIMAL(10,2)) ASC')
            ->get();

        return view('livewire.frontend.offers', [
            'operators' => $operators,
            'selectedOperator' => $selectedOperator,
            'packages' => $packages,
        ]);
    }
}

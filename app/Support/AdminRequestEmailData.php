<?php

namespace App\Support;

use App\Models\AddBalance;
use App\Models\BillPayment;
use App\Models\BrilliantRecharge;
use App\Models\MobileRecharge;
use App\Models\OrderList;
use Illuminate\Support\Str;

class AdminRequestEmailData
{
    /**
     * Resolve notification content from persisted data only.
     *
     * @return array<string, mixed>|null
     */
    public function forRequest(string $requestType, int|string $requestId): ?array
    {
        return match ($requestType) {
            'balance_add' => $this->balanceAdd($requestId),
            'order', 'sim_package_order', 'public_package_order', 'gaming_order' => $this->order($requestType, $requestId),
            'mobile_recharge' => $this->mobileRecharge($requestId),
            'brilliant_recharge' => $this->brilliantRecharge($requestId),
            'bill_payment' => $this->billPayment($requestId),
            default => null,
        };
    }

    private function balanceAdd(int|string $id): ?array
    {
        $request = AddBalance::query()->with('user')->find($id);

        if (! $request) {
            return null;
        }

        $label = 'Balance Add Request';
        $identifier = '#' . $request->id;
        $fields = [
            ['label' => 'Requested amount', 'value' => '৳' . number_format((float) $request->amount, 2)],
            ['label' => 'Payment method', 'value' => $request->payment_method],
        ];

        return $this->payload(
            $label,
            $identifier,
            $this->customerName($request->user?->name, $request->user?->username),
            $fields,
            $request->status,
            $request->created_at,
            route('admin.add-balance-details', ['id' => $request->id]),
        );
    }

    private function order(string $sourceType, int|string $id): ?array
    {
        $order = OrderList::query()
            ->with(['user', 'paymentMethod', 'sim_package', 'gaming_package'])
            ->find($id);

        if (! $order) {
            return null;
        }

        $title = (string) ($order->title ?: 'Package');
        $packageTitle = $order->gaming_package?->title ?: $order->sim_package?->title ?: $title;

        if ($sourceType === 'public_package_order') {
            $label = 'Package Purchase Request';
        } elseif ($order->order_type === 'gaming_package') {
            // The product catalog has no separate Steam/type column. Use the
            // persisted admin-managed order title for a Steam label only.
            if (Str::contains(Str::lower($title), 'steam')) {
                $label = 'Steam Package Order';
            } elseif ($sourceType === 'gaming_order' || Str::contains(Str::lower($title), ['diamond', 'free fire'])) {
                $label = 'Diamond Recharge Order';
            } else {
                $label = 'Gaming Package Order';
            }
        } elseif ($order->package_type === 'regular') {
            $label = 'Regular SIM Package Order';
        } elseif ($order->package_type === 'drive') {
            $label = 'Drive SIM Package Order';
        } else {
            $label = 'Package Purchase Request';
        }

        $customer = $order->is_guest
            ? 'Guest customer'
            : $this->customerName($order->customer_name ?: $order->user?->name, $order->customer_username ?: $order->user?->username);

        $fields = [
            ['label' => 'Package', 'value' => $packageTitle],
            ['label' => 'Order amount', 'value' => '৳' . number_format((float) $order->price, 2)],
        ];

        if ($order->operator) {
            $fields[] = ['label' => 'Operator', 'value' => $order->operator];
        }

        if ($order->package_type) {
            $fields[] = ['label' => 'Package type', 'value' => Str::headline($order->package_type)];
        }

        if ($order->validity) {
            $fields[] = ['label' => 'Validity', 'value' => $order->validity];
        }

        if ($order->game_name) {
            $fields[] = ['label' => 'Game', 'value' => $order->game_name];
        }

        if ($order->player_id) {
            $fields[] = ['label' => 'Player/account ID', 'value' => $this->maskIdentifier($order->player_id)];
        }

        if ($order->customer_phone ?: $order->offer_number) {
            $fields[] = ['label' => 'Customer phone', 'value' => $this->maskPhone($order->customer_phone ?: $order->offer_number)];
        }

        if ($order->paymentMethod?->name) {
            $fields[] = ['label' => 'Payment method', 'value' => $order->paymentMethod->name];
        }

        $fields[] = ['label' => 'Payment status', 'value' => Str::headline((string) $order->payment_status) ?: 'Not recorded'];

        return $this->payload(
            $label,
            (string) $order->order_id,
            $customer,
            $fields,
            $order->status,
            $order->created_at,
            route('admin.order-details', ['order_id' => $order->order_id]),
        );
    }

    private function mobileRecharge(int|string $id): ?array
    {
        $request = MobileRecharge::query()->with('user')->find($id);

        if (! $request) {
            return null;
        }

        $fields = [
            ['label' => 'Requested amount', 'value' => '৳' . number_format((float) $request->amount, 2)],
            ['label' => 'Mobile number', 'value' => $this->maskPhone($request->mobile_number)],
        ];

        if ($request->operator) {
            $fields[] = ['label' => 'Operator', 'value' => Str::headline($request->operator)];
        }

        return $this->payload(
            'Mobile Recharge Request',
            '#' . $request->id,
            $this->customerName($request->user?->name, $request->user?->username),
            $fields,
            $request->status,
            $request->created_at,
            route('admin.mobile-recharge-request'),
        );
    }

    private function brilliantRecharge(int|string $id): ?array
    {
        $request = BrilliantRecharge::query()->with('user')->find($id);

        if (! $request) {
            return null;
        }

        return $this->payload(
            'Brilliant Recharge Request',
            '#' . $request->id,
            $this->customerName($request->user?->name, $request->user?->username),
            [
                ['label' => 'Requested amount', 'value' => '৳' . number_format((float) $request->amount, 2)],
                ['label' => 'Brilliant number', 'value' => $this->maskIdentifier($request->brilliant_number)],
            ],
            $request->status,
            $request->created_at,
            route('admin.brilliant-recharge-request'),
        );
    }

    private function billPayment(int|string $id): ?array
    {
        $request = BillPayment::query()->with(['user', 'operator'])->find($id);

        if (! $request) {
            return null;
        }

        $fields = [
            ['label' => 'Requested amount', 'value' => '৳' . number_format((float) $request->amount, 2)],
            ['label' => 'Bill number', 'value' => $this->maskIdentifier($request->bill_number)],
            ['label' => 'Mobile number', 'value' => $this->maskPhone($request->mobile_number)],
        ];

        if ($request->operator?->title) {
            $fields[] = ['label' => 'Operator', 'value' => $request->operator->title];
        }

        if ($request->month) {
            $fields[] = ['label' => 'Bill period', 'value' => $request->month];
        }

        return $this->payload(
            'Bill Payment Request',
            '#' . $request->id,
            $this->customerName($request->user?->name, $request->user?->username),
            $fields,
            $request->status,
            $request->created_at,
            route('admin.bill-payment-details', ['id' => $request->id]),
        );
    }

    /** @param list<array{label: string, value: string|null}> $fields */
    private function payload(
        string $requestType,
        string $identifier,
        string $customer,
        array $fields,
        ?string $status,
        mixed $createdAt,
        string $reviewUrl,
    ): array {
        $statusLabel = $status ? Str::headline($status) : 'Not recorded';
        $subject = '[OfferZoneBD] ' . $requestType . ' ' . $identifier;
        $submittedAt = $createdAt
            ? $createdAt->timezone(config('app.timezone'))->format('d M Y, h:i A T')
            : 'Not recorded';

        return [
            'subject' => $subject,
            'request_type' => $requestType,
            'identifier' => $identifier,
            'customer' => $customer,
            'fields' => array_values(array_filter($fields, static fn (array $field): bool => filled($field['value']))),
            'status' => $statusLabel,
            'submitted_at' => $submittedAt,
            'review_url' => $reviewUrl,
            'reply_to' => $this->replyTo(),
        ];
    }

    private function customerName(?string $name, ?string $username): string
    {
        $parts = array_filter([$name, $username ? '@' . $username : null]);

        return $parts === [] ? 'Customer' : implode(' · ', $parts);
    }

    private function replyTo(): ?string
    {
        $address = trim((string) config('admin-notifications.reply_to'));

        return filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }

    private function maskPhone(?string $value): string
    {
        $normalized = strtr((string) $value, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $digits = preg_replace('/\D+/', '', $normalized) ?? '';

        return $digits === '' ? 'Not provided' : '••••••' . substr($digits, -4);
    }

    private function maskIdentifier(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 'Not provided';
        }

        $length = mb_strlen($value, 'UTF-8');

        return str_repeat('•', max(0, $length - 4)) . mb_substr($value, -4, null, 'UTF-8');
    }
}

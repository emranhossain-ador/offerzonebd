<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use App\Models\Notifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BillPayController extends Controller
{
    public function billOperator()
    {
        $data = [];
        $data['title'] = 'Bill Operator';
        $data['page'] = 'bill-pay';
        return view('backend.bill-pay.bill-operator', $data);
    }


    public function billPaymentRequest()
    {
        $data = [];
        $data['title'] = 'Bill Payment Request';
        $data['page'] = 'bill-pay';
        return view('backend.bill-pay.bill-payment-request', $data);
    }


    public function billPaymentDetails(int $id)
    {
        Notifications::where('service_id', $id)
            ->where('type', 'bill_payment')
            ->where('role', 'admin')
            ->where('is_seen', false)
            ->update(['is_seen' => true, 'read_at' => now()]);

        $data = [];
        $data['title'] = 'Bill Payment Details';
        $data['page'] = 'bill-pay';
        $data['billPayment'] = BillPayment::query()
            ->where('id', $id)
            ->with(['user', 'operator'])
            ->first();
        return view('backend.bill-pay.bill-payment-details', $data);
    }




    public function billPayComplete(Request $request, int $id)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $data = ['status' => 'success'];

        if ($request->hasFile('photo')) {
            $image = $request->file('photo');
            $imageName = time() . '-' . uniqid() . '.' . $image->getClientOriginalExtension();
            $data['document_img'] = $image->storeAs('bill-payment', $imageName, 'public');
        }

        $result = DB::transaction(function () use ($id, $data): ?array {
            $billPayment = BillPayment::query()->lockForUpdate()->find($id);

            if (!$billPayment || $billPayment->status !== 'pending') {
                return null;
            }

            $updated = BillPayment::query()
                ->whereKey($id)
                ->where('status', 'pending')
                ->update($data);

            if ($updated !== 1) {
                return null;
            }

            $billPayment->refresh();
            $billPayment->load(['operator', 'user']);

            $description = '৳' . number_format((float) ($billPayment->amount ?? 0), 2)
                . ' বিল পেমেন্ট সফল হয়েছে। অপারেটর: ' . ($billPayment->operator->title ?? 'N/A')
                . ' • বিল নম্বর: ' . ($billPayment->bill_number ?? '')
                . ' • মোবাইল নম্বর: ' . ($billPayment->mobile_number ?? '')
                . ' • মাস: ' . ($billPayment->month ?? 'N/A') . '।';

            Notifications::create([
                'title' => 'বিল পেমেন্ট সফল হয়েছে',
                'user_id' => $billPayment->user_id,
                'service_id' => $billPayment->id,
                'type' => 'bill_payment',
                'description' => $description,
                'is_seen' => false,
            ]);

            return [
                'user_id' => (string) $billPayment->user_id,
                'username' => $billPayment->user->username,
                'request_id' => $billPayment->id,
                'amount' => number_format((float) ($billPayment->amount ?? 0), 2),
                'operator' => $billPayment->operator->title ?? 'N/A',
            ];
        });

        if ($result === null) {
            return redirect()
                ->route('admin.bill-payment-request')
                ->with('error', 'Bill payment has already been processed.');
        }

        try {
            app(\App\Http\Controllers\SendNotification::class)->sendNotification(
                ['en' => 'Bill Payment Successful'],
                ['en' => 'Your bill payment of ৳' . $result['amount'] . ' was completed. Operator: '
                    . $result['operator'] . '. Request #' . $result['request_id'] . '.'],
                route('transactions', ['username' => $result['username']]),
                [$result['user_id']],
            );
        } catch (\Throwable $exception) {
            Log::warning('Bill payment success push notification failed after commit.', [
                'request_id' => $result['request_id'],
                'exception' => $exception::class,
            ]);
        }

        return redirect()
            ->route('admin.bill-payment-request')
            ->with('success', 'Bill payment marked as completed successfully.');
    }




}

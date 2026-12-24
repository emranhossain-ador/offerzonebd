<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use App\Models\Notifications;
use Illuminate\Http\Request;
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
        Notifications::where('service_id', $id)->where('type', 'bill_payment')->update(['is_seen' => true]);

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

        $billPayment = BillPayment::findOrFail($id);

        if ($billPayment->status !== 'pending') {
            return redirect()
                ->route('admin.bill-payment-request')
                ->with('error', 'Bill payment has already been processed.');
        }

        $data = [
            'status' => 'success',
        ];

        // Upload image
        if ($request->hasFile('photo')) {

            $image = $request->file('photo');

            $imageName = time() . '-' . uniqid() . '.' .
                $image->getClientOriginalExtension();

            $path = $image->storeAs(
                'bill-payment',
                $imageName,
                'public'
            );

            $data['document_img'] = $path;
        }

        // Update bill payment
        $updated = BillPayment::query()
            ->where('id', $id)
            ->where('status', 'pending')
            ->update($data);

        if ($updated !== 1) {
            return redirect()
                ->route('admin.bill-payment-request')
                ->with('error', 'Bill payment has already been processed.');
        }

        // Get updated bill payment
        $billPayment = BillPayment::with('operator')
            ->findOrFail($id);

        // Send notification
        Notifications::create([
            'title' => 'বিল পেমেন্ট সফল হয়েছে',
            'user_id' => $billPayment->user_id,
            'service_id' => $billPayment->id,
            'type' => 'bill_payment',
            'description' => '৳' . number_format((float) ($billPayment->amount ?? 0), 2) .
                ' বিল পেমেন্ট সফল হয়েছে। অপারেটর: ' .
                ($billPayment->operator->title ?? 'N/A') .
                ' • বিল নম্বর: ' . ($billPayment->bill_number ?? '') .
                ' • মোবাইল নম্বর: ' . ($billPayment->mobile_number ?? '') .
                ' • মাস: ' . ($billPayment->month ?? 'N/A') . '।',
            'is_seen' => false,
        ]);

        return redirect()
            ->route('admin.bill-payment-request')
            ->with('success', 'Bill payment marked as completed successfully.');
    }




}

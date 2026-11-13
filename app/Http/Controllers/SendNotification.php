<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Log;

class SendNotification extends Controller
{
    public function sendNotification($headings = null, $contents = null, $url = null)
    {
        if ($headings instanceof Request) {
            $headings = null;
        }

        $appId = config('services.onesignal.app_id');
        $restApiKey = config('services.onesignal.rest_api_key');

        if (!$appId || !$restApiKey) {
            \Log::error('OneSignal credentials are not configured in services.php or .env');
            return response()->json([
                'success' => false,
                'message' => 'OneSignal credentials are not configured properly.'
            ], 500);
        }

        $headings = $headings ?: ['en' => '🛍️ নতুন অর্ডার!'];
        $contents = $contents ?: ['en' => 'একটি নতুন অর্ডার এসেছে, এখনই চেক করুন।'];
        $url = $url ?: route('admin.orders');

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $restApiKey,
            'Content-Type' => 'application/json',
        ])->post('https://onesignal.com/api/v1/notifications', [
            'app_id' => $appId,
            'filters' => [
                ['field' => 'tag', 'key' => 'role', 'relation' => '=', 'value' => 'admin']
            ],
            'headings' => $headings,
            'contents' => $contents,
            'chrome_web_icon' => asset('assets/images/logo.png'),
            'chrome_web_image' => asset('assets/images/logo.png'),
            'url' => $url,
        ]);

        if ($response->failed()) {
            \Log::error('OneSignal Notification Failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Notification failed to send.',
                'error' => $response->json()
            ], $response->status());
        }

        \Log::info('OneSignal Notification Sent Successfully', [
            'body' => $response->json(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification sent successfully!',
            'data' => $response->json()
        ]);
    }
}

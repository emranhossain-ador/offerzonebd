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

        $headings = is_array($headings) ? $headings : ['en' => 'New admin notification'];
        $contents = is_array($contents) ? $contents : ['en' => 'A new request requires your attention.'];
        $url = is_string($url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : route('admin.orders');

        $response = Http::timeout(8)->connectTimeout(4)->withHeaders([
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
            \Log::warning('OneSignal notification delivery failed', [
                'status' => $response->status(),
                'response_error' => data_get($response->json(), 'errors'),
                'recipients' => data_get($response->json(), 'recipients'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Notification failed to send.',
            ], $response->status());
        }

        $providerData = $response->json();

        \Log::info('OneSignal notification accepted', [
            'status' => $response->status(),
            'id' => data_get($providerData, 'id'),
            'recipients' => data_get($providerData, 'recipients'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification sent successfully!',
            'data' => [
                'id' => data_get($providerData, 'id'),
                'recipients' => data_get($providerData, 'recipients'),
            ],
        ]);
    }
}

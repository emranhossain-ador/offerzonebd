<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SendNotification extends Controller
{
    public function sendNotification($headings = null, $contents = null, $url = null, array|string|null $externalUserIds = null)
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
        $targetExternalIds = $externalUserIds === null
            ? User::query()
                ->where('role', 'admin')
                ->where('status', 'active')
                ->pluck('id')
                ->map(static fn ($id) => (string) $id)
                ->all()
            : (is_array($externalUserIds) ? $externalUserIds : [$externalUserIds]);

        $targetExternalIds = array_values(array_unique(array_filter(
            array_map(static fn ($id) => trim((string) $id), $targetExternalIds),
            static fn ($id) => $id !== '',
        )));

        if ($targetExternalIds === []) {
            Log::warning('OneSignal notification was not sent because the target audience is empty.');

            return response()->json([
                'success' => false,
                'message' => 'No OneSignal notification recipients are configured.',
            ], 503);
        }

        $targetName = $externalUserIds === null ? 'active_admin_external_ids' : 'external_ids';

        $payload = [
            'app_id' => $appId,
            'target_channel' => 'push',
            'headings' => $headings,
            'contents' => $contents,
            'chrome_web_icon' => asset('assets/images/logo.png'),
            'chrome_web_image' => asset('assets/images/logo.png'),
            'url' => $url,
            'priority' => 10,
            'ttl' => 86400,
            'ios_sound' => 'default',
            'android_sound' => 'default',
            'include_aliases' => [
                'external_id' => $targetExternalIds,
            ],
        ];

        try {
            $response = Http::timeout(8)->connectTimeout(4)->acceptJson()->withHeaders([
                'Authorization' => 'Key ' . $restApiKey,
            ])->post('https://api.onesignal.com/notifications', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('OneSignal notification request could not connect', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'The notification provider is temporarily unavailable.',
            ], 503);
        }

        if ($response->failed()) {
            Log::warning('OneSignal notification delivery failed', [
                'status' => $response->status(),
                'response_error' => data_get($response->json(), 'errors'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Notification failed to send.',
            ], 502);
        }

        $providerData = $response->json() ?? [];
        $notificationId = data_get($providerData, 'id');

        if (!$notificationId) {
            Log::warning('OneSignal accepted the request without creating a message', [
                'status' => $response->status(),
                'target' => $targetName,
                'target_count' => count($targetExternalIds),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'OneSignal did not create a notification for the configured audience.',
            ], 502);
        }

        Log::info('OneSignal notification accepted', [
            'status' => $response->status(),
            'id' => $notificationId,
            'recipients' => data_get($providerData, 'recipients'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification accepted by OneSignal.',
            'data' => [
                'id' => $notificationId,
                'recipients' => data_get($providerData, 'recipients'),
            ],
        ]);
    }
}

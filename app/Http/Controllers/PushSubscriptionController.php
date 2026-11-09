<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:500', 'url', 'starts_with:https://', function (string $attribute, mixed $value, \Closure $fail) {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')
                    || str_ends_with($host, '.internal') || str_ends_with($host, '.local')) {
                    $fail(__('Internal push endpoints are not allowed.'));

                    return;
                }

                if (filter_var($host, FILTER_VALIDATE_IP)
                    && (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                        || str_starts_with($host, '169.254.'))) {
                    $fail(__('Private push endpoints are not allowed.'));
                }
            }],
            'keys.p256dh' => 'required|string',
            'keys.auth' => 'required|string',
            'contentEncoding' => 'nullable|string|in:aesgcm,aes128gcm',
        ]);

        $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $data['contentEncoding'] ?? null,
        );

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:500', 'url', 'starts_with:https://', function (string $attribute, mixed $value, \Closure $fail) {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')
                    || str_ends_with($host, '.internal') || str_ends_with($host, '.local')) {
                    $fail(__('Internal push endpoints are not allowed.'));

                    return;
                }

                if (filter_var($host, FILTER_VALIDATE_IP)
                    && (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                        || str_starts_with($host, '169.254.'))) {
                    $fail(__('Private push endpoints are not allowed.'));
                }
            }],
        ]);

        $request->user()->deletePushSubscription($data['endpoint']);

        return response()->json(['ok' => true]);
    }
}

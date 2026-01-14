<?php

namespace Modules\General\Services;

use Google\Client as GoogleClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
    protected $accessToken;
    private const FIREBASE_API_URL     = 'https://fcm.googleapis.com/v1/projects/futsal-18506/messages:send';
    private const SERVICE_ACCOUNT_PATH = 'app/firebase/futsal-service-account.json';
    private const FCM_SCOPE            = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * Authenticate with Google Firebase service.
     *
     * @throws \Exception If authentication fails
     */
    private function authenticate(): void
    {
        if ($this->accessToken) {
            return; // Skip if already authenticated
        }

        try {
            $client = new GoogleClient();
            $client->setAuthConfig(storage_path(self::SERVICE_ACCOUNT_PATH));
            $client->addScope(self::FCM_SCOPE);
            $this->accessToken = $client->fetchAccessTokenWithAssertion()['access_token'];
        } catch (\Exception $e) {
            Log::error('Firebase authentication failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send notifications to multiple FCM tokens in batch.
     *
     * @param array|string $tokens FCM token(s)
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array|null $data Additional data payload
     * @return array Results of sent notifications
     */
    public function sendToTopic($tokens, string $title, string $body, ?array $data = null): array
    {
        $tokens = (array) $tokens; // Normalize to array
        if (empty($tokens)) {
            Log::warning('No FCM tokens provided.');
            return [];
        }

        // try {
        $this->authenticate();
        $results = [];
        $http = Http::withToken($this->accessToken);

        foreach ($tokens as $token) {
            $message = $this->buildMessage($token, $title, $body, $data);

            try {
                $response = $http->post(self::FIREBASE_API_URL, $message);

                $result = [
                    'token' => $token,
                    'success' => $response->successful(),
                    'status' => $response->status(),
                    'response' => $response->json() ?? $response->body(),
                ];

                $this->logResult($result);
                $results[] = $result;
            } catch (RequestException $e) {
                $this->logError($token, $e);
                $results[] = [
                    'token' => $token,
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
        // // } catch (\Exception $e) {
        //     Log::error('Failed to send FCM notifications: ' . $e->getMessage());
        //     return [];
        // }
    }

    /**
     * Build FCM message payload.
     */
    private function buildMessage(string $token, string $title, string $body, ?array $data): array
    {
        return [
            'message' => array_filter([
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
                'android' => [
                    'priority' => 'high',
                ],
            ], fn($value) => !is_null($value)),
        ];
    }

    /**
     * Log notification result.
     */
    private function logResult(array $result): void
    {
        $logMethod = $result['success'] ? 'info' : 'error';
        Log::$logMethod(sprintf(
            'FCM notification %s: %s',
            $result['success'] ? 'sent successfully' : 'failed',
            json_encode([
                'token' => $result['token'],
                'status' => $result['status'],
                'response' => $result['response'],
            ])
        ));
    }

    /**
     * Log error for failed notification.
     */
    private function logError(string $token, RequestException $e): void
    {
        Log::error('Error sending FCM notification', [
            'token' => $token,
            'error' => $e->getMessage(),
            'status' => $e->response?->status() ?? null,
        ]);
    }
}

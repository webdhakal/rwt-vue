<?php

namespace Modules\General\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\General\Services\FirebaseService;

class SendFirebaseNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    protected array $tokens;
    protected string $title;
    protected string $body;
    protected ?array $data;

    /**
     * Create a new job instance.
     */
    public function __construct(array|string $tokens, string $title, string $body, ?array $data = null)
    {
        $this->tokens = (array) $tokens;
        $this->title = $title;
        $this->body = $body;
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(FirebaseService $firebaseService): void
    {
        $firebaseService->sendToTopic($this->tokens, $this->title, $this->body, $this->data);
    }
}

// Dispatch with single token
// SendFirebaseNotificationJob::dispatch(
//     'fcm_token_here',
//     'Hello!',
//     'You have a new message',
//     ['type' => 'chat', 'id' => 123]
// );

// // Or dispatch with multiple tokens
// SendFirebaseNotificationJob::dispatch(
//     ['token1', 'token2'],
//     'System Alert',
//     'Scheduled maintenance at 3AM',
//     ['maintenance' => true]
// );
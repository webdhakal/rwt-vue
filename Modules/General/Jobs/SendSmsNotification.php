<?php

namespace Modules\General\Jobs;

use Modules\General\Services\Notifications\TwilioSmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Twilio\Rest\Api\V2010\Account\UsageList;

class SendSmsNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    protected $phoneNumber;
    protected $message;

    public function __construct($phoneNumber, $message)
    {
        $this->phoneNumber = $phoneNumber;
        $this->message = $message;
    }

    public function handle(TwilioSmsService $smsService)
    {
        return $smsService->sendSms($this->phoneNumber, $this->message);
    }
}

// Usage
// SendSmsNotification::dispatch('+1234567890', 'Your queue message');

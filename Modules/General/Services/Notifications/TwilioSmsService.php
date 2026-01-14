<?php

namespace Modules\General\Services\Notifications;

use Twilio\Rest\Client;
use Twilio\Exceptions\TwilioException;
use Illuminate\Support\Facades\Log;
use Modules\General\Entities\Country;

class TwilioSmsService
{
    /**
     * @var Client
     */
    protected $client;

    /**
     * @var string
     */
    protected $fromNumber;

    /**
     * Initialize Twilio client
     *
     * @throws \RuntimeException When Twilio credentials are not configured
     */
    public function __construct()
    {
        $twilioOption     = get_static_option('twilio_sms') ?? null;
        if (!$twilioOption) {
            Log::error('Twilio credentials not configured');
            return false;
        }
        $accountSid       = $twilioOption['sid'];
        $authToken        = $twilioOption['token'];
        $this->fromNumber = $twilioOption['from'];

        if (empty($accountSid) || empty($authToken)) {
            Log::error('Twilio credentials not configured');
            return false;
        }

        $this->client = new Client($accountSid, $authToken);
    }

    /**
     * Send SMS message
     *
     * @param string $to Recipient phone number
     * @param string $message Message content
     * @param string|null $from Override default from number
     * @return bool
     */
    public function sendSms(string $to, string $message, ?string $from = null): bool
    {
        try {
            $fromNumber = $from ?? $this->fromNumber;

            $this->client->messages->create(
                $this->formatPhoneNumber($to),
                [
                    'from' => $this->formatPhoneNumber($fromNumber),
                    'body' => $message
                ]
            );

            return true;
        } catch (TwilioException $e) {
            Log::error('Twilio SMS sending failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Format phone number to E.164 format
     *
     * @param string $phoneNumber
     * @return string
     */
    protected function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove all non-digit characters except leading '+'
        $digits = preg_replace('/[^\d+]/', '', $phoneNumber);

        // If number already starts with '+', return as is (assuming properly formatted)
        if (str_starts_with($digits, '+')) {
            return $digits;
        }

        // Remove any leading zeros
        $digits = ltrim($digits, '0');

        // Get country code based on number length and initial digits
        $validatePhoneNumber = $this->validatePhoneNumber($digits);

        if (!$validatePhoneNumber['is_valid']) {
            return false;
        }

        return "+" . $validatePhoneNumber['phone_code'] . $digits;
    }

    public function validatePhoneNumber(string $phoneNumber, ?string $countryIso2 = null): array
    {
        $countryIso2 = $countryIso2 ?? get_static_option('site_country', 'LK');

        $country = Country::where('iso2', $countryIso2)->first();
        $validationRules = $country->phone_validation;

        $digits = preg_replace('/\D/', '', $phoneNumber);

        // Remove country code if present
        if (str_starts_with($digits, $country->phone_code)) {
            $localNumber = substr($digits, strlen($country->phone_code));
        } else {
            $localNumber = $digits;
        }

        // Check length
        $validLength = in_array(strlen($localNumber), $validationRules['valid_lengths'] ?? []);

        // Check pattern
        $validPattern = (bool)preg_match('/' . $validationRules['pattern'] . '/', $localNumber);

        return [
            'is_valid'             => $validLength && $validPattern,
            'country'              => $country->name,
            'phone_code'           => $country->phone_code,
            'valid_lengths'        => $validationRules['valid_lengths'],
            'expected_pattern'     => $validationRules['pattern'],
            'national_format'      => $validationRules['national_prefix'] . $validationRules['example'],
            'international_format' => '+' . $country->phone_code . $validationRules['example']
        ];
    }

    /**
     * Get the Twilio client instance
     *
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->client;
    }
}

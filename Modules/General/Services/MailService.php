<?php

namespace Modules\General\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Arr;
use Carbon\Carbon;
use Modules\General\Entities\SiteSetting;

class MailService
{
    /**
     * Send or schedule emails.
     *
     * @param array|string|object $recipients
     * @param string $userMailableClass
     * @param array $data
     * @param bool $includeAdmin
     * @param string|null $adminMailableClass
     * @param array $cc
     * @param array $bcc
     * @param \DateTime|string|null $sendAt
     * @param bool $queue
     * @param array|null $from ['address' => '', 'name' => '']
     */
    public static function send(
        array|string|object $recipients,
        string $userMailableClass,
        array $data = [],
        bool $includeAdmin = false,
        ?string $adminMailableClass = null,
        array $cc = [],
        array $bcc = [],
        $sendAt = null,
        bool $queue = true,
        ?array $from = null
    ): void {
        /** ------------------------------
         * Normalize recipients
         * ------------------------------ */
        $emails = collect();

        foreach (Arr::wrap($recipients) as $item) {
            $email = null;

            if (is_object($item) && isset($item->email)) {
                $email = $item->email;
            } elseif (is_array($item) && isset($item['email'])) {
                $email = $item['email'];
            } elseif (is_string($item)) {
                $email = $item;
            }

            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails->push($email);
            }
        }

        if ($emails->isEmpty()) {
            return;
        }

        $sendAt = $sendAt ? Carbon::parse($sendAt) : null;
        $fromData = self::resolveFrom($from);

        /** ------------------------------
         * Send user emails
         * ------------------------------ */
        foreach ($emails as $email) {
            $mailable = new $userMailableClass($data);

            // Resolve From (safe for Outlook)
            $fromAddress = $fromData['address'] ?? config('mail.from.address');
            $fromName    = $fromData['name'] ?? config('mail.from.name');

            // Apply headers on mailable
            $mailable->from($fromAddress, $fromName);

            if (!empty($cc)) {
                $mailable->cc($cc);
            }

            if (!empty($bcc)) {
                $mailable->bcc($bcc);
            }

            // Send logic
            $mailer = Mail::to($email);

            if ($sendAt) {
                $mailer->later($sendAt, $mailable);
            } elseif ($queue) {
                $mailer->queue($mailable);
            } else {
                $mailer->send($mailable);
            }
        }

        /** ------------------------------
         * Send admin email (optional)
         * ------------------------------ */
        if ($includeAdmin && $adminMailableClass) {
            $adminEmails = SiteSetting::getAdminEmails();

            if (!empty($adminEmails)) {
                $adminMailable = new $adminMailableClass($data);
                $adminFrom = self::resolveFrom(); // default from

                $adminMailable->from(
                    $adminFrom['address'],
                    $adminFrom['name']
                );

                if ($cc) {
                    $adminMailable->cc($cc);
                }

                if ($bcc) {
                    $adminMailable->bcc($bcc);
                }

                Mail::to($adminEmails)->later(
                    now()->addSeconds(3),
                    $adminMailable
                );
            }
        }
    }

    /**
     * Resolve "from" address (override → DB → env)
     */
    protected static function resolveFrom(?array $from = null): array
    {
        // 1️⃣ Explicit override
        if ($from && !empty($from['address'])) {
            return [
                'address' => $from['address'],
                'name' => $from['name'] ?? config('mail.from.name'),
            ];
        }

        // 2️⃣ From DB (Site settings)
        $siteSetting = SiteSetting::first();

        if ($siteSetting) {
            return [
                'address' => $siteSetting->email->primary ?? config('mail.from.address'),
                'name'    => $siteSetting->name ?? config('mail.from.name'),
            ];
        }

        // 3️⃣ ENV fallback
        return [
            'address' => config('mail.from.address'),
            'name'    => config('mail.from.name'),
        ];
    }
}

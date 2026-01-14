<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class StripePaymentIntent extends Model
{
    protected $fillable = [
        'uuid',
        'payment_intent_id',
        'customer_id',
        'order_id',
        'amount',
        'currency',
        'status',
        'client_secret',
        'idempotency_key',
        'metadata',
        'charge_id',
        'webhook_confirmed',
        'webhook_confirmed_at',
        'last_error_message',
        'last_error_details',
        'retry_count',
        'last_retry_at',
        'stripe_response',
    ];

    protected $casts = [
        'amount'              => 'float',
        'webhook_confirmed'   => 'boolean',
        'last_error_details'  => 'array',
        'metadata'            => 'array',
        'stripe_response'     => 'array',
        'webhook_confirmed_at' => 'datetime',
        'last_retry_at'       => 'datetime',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
    ];

    /**
     * Relationships
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Scopes
     */
    public function scopeWebhookPending($query)
    {
        return $query->where('webhook_confirmed', false)
            ->where('status', 'succeeded');
    }

    public function scopeSucceeded($query)
    {
        return $query->where('status', 'succeeded');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'canceled')
            ->orWhere('status', 'requires_payment_method');
    }

    public function scopeRetryable($query)
    {
        return $query->where('status', 'processing')
            ->where('retry_count', '<', 3)
            ->where(function ($q) {
                $q->whereNull('last_retry_at')
                    ->orWhereRaw('last_retry_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)');
            });
    }

    /**
     * Mark as webhook confirmed
     */
    public function markWebhookConfirmed(string $chargeId = null)
    {
        $this->update([
            'webhook_confirmed'   => true,
            'webhook_confirmed_at' => now(),
            'charge_id'           => $chargeId,
        ]);

        return $this;
    }

    /**
     * Record retry attempt
     */
    public function recordRetry(string $errorMessage = null, array $errorDetails = null)
    {
        $this->update([
            'retry_count'          => $this->retry_count + 1,
            'last_retry_at'        => now(),
            'last_error_message'   => $errorMessage,
            'last_error_details'   => $errorDetails,
        ]);

        return $this;
    }

    /**
     * Update status from Stripe response
     */
    public function updateFromStripeResponse(array $response)
    {
        $this->update([
            'status'            => $response['status'] ?? $this->status,
            'stripe_response'   => $response,
            'customer_id'       => $response['customer'] ?? $this->customer_id,
            'charge_id'         => $response['charges']['data'][0]['id'] ?? $this->charge_id,
        ]);

        return $this;
    }

    /**
     * Check if payment is complete (webhook confirmed and order marked paid)
     */
    public function isPaymentComplete(): bool
    {
        return $this->webhook_confirmed &&
            $this->order->payment_status === 'completed';
    }

    /**
     * Get payment status for display
     */
    public function getPaymentStatusAttribute(): string
    {
        return match ($this->status) {
            'succeeded' => 'Paid',
            'processing' => 'Processing',
            'requires_action' => 'Action Required',
            'requires_payment_method' => 'Payment Method Required',
            'canceled' => 'Cancelled',
            default => 'Pending',
        };
    }
}

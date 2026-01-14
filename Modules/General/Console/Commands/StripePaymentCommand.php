<?php

namespace Modules\General\Console\Commands;

use Illuminate\Console\Command;
use Modules\Ecommerce\Entities\StripePaymentIntent;
use Modules\Ecommerce\Enums\PaymentStatusEnum;
use Modules\General\Services\StripePaymentIntentService;

class StripePaymentCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stripe:payment {action} {--order-id=} {--limit=10}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage Stripe payments: check status, retry stuck payments, sync webhooks';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');

        return match ($action) {
            'status' => $this->showStatus(),
            'retry' => $this->retryStuck(),
            'sync' => $this->syncFromStripe(),
            'pending' => $this->showPending(),
            'failed' => $this->showFailed(),
            default => $this->showHelp(),
        };
    }

    /**
     * Show payment status
     */
    private function showStatus()
    {
        if ($orderId = $this->option('order-id')) {
            $payments = StripePaymentIntent::where('order_id', $orderId)->get();
        } else {
            $payments = StripePaymentIntent::latest()->limit($this->option('limit'))->get();
        }

        if ($payments->isEmpty()) {
            $this->info('No payments found.');
            return 0;
        }

        $headers = ['ID', 'Order ID', 'Amount', 'Status', 'Webhook Confirmed', 'Created'];
        $rows = $payments->map(function ($p) {
            return [
                $p->payment_intent_id,
                $p->order_id,
                '$' . number_format($p->amount, 2),
                $p->status,
                $p->webhook_confirmed ? '✓ Yes' : '✗ No',
                $p->created_at->diffForHumans(),
            ];
        })->toArray();

        $this->table($headers, $rows);

        return 0;
    }

    /**
     * Retry stuck payments
     */
    private function retryStuck()
    {
        $stuck = StripePaymentIntent::retryable()->get();

        if ($stuck->isEmpty()) {
            $this->info('No stuck payments to retry.');
            return 0;
        }

        $this->info("Found {$stuck->count()} stuck payment(s). Retrying...");

        $paymentService = new StripePaymentIntentService();
        $succeeded = 0;
        $failed = 0;

        $bar = $this->output->createProgressBar($stuck->count());

        foreach ($stuck as $payment) {
            try {
                $result = $paymentService->retryPayment($payment);

                if ($result) {
                    $succeeded++;
                } else {
                    $failed++;
                }
            } catch (\Exception $e) {
                $this->error("Error retrying {$payment->payment_intent_id}: {$e->getMessage()}");
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();

        $this->newLine();
        $this->info("✓ Succeeded: $succeeded | ✗ Failed: $failed");

        return 0;
    }

    /**
     * Sync payments from Stripe API
     */
    private function syncFromStripe()
    {
        try {
            $paymentService = new StripePaymentIntentService();

            // Get list of processing payments
            $processing = StripePaymentIntent::where('status', 'processing')
                ->orWhere('status', 'requires_action')
                ->limit(20)
                ->get();

            if ($processing->isEmpty()) {
                $this->info('No payments to sync.');
                return 0;
            }

            $this->info("Syncing {$processing->count()} payment(s) from Stripe...");

            $bar = $this->output->createProgressBar($processing->count());

            foreach ($processing as $payment) {
                try {
                    // Fetch latest status from Stripe
                    $stripe = new \Stripe\StripeClient(
                        config('services.stripe.secret_key')
                    );

                    $intent = $stripe->paymentIntents->retrieve($payment->payment_intent_id);

                    $payment->updateFromStripeResponse($intent->toArray());

                    $this->info("✓ {$payment->payment_intent_id}: {$intent->status}");
                } catch (\Exception $e) {
                    $this->error("✗ {$payment->payment_intent_id}: {$e->getMessage()}");
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine();

            return 0;
        } catch (\Exception $e) {
            $this->error("Sync failed: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Show pending webhook confirmations
     */
    private function showPending()
    {
        $pending = StripePaymentIntent::webhookPending()->get();

        if ($pending->isEmpty()) {
            $this->info('No pending webhook confirmations.');
            return 0;
        }

        $this->warn("⚠ Found {$pending->count()} payment(s) awaiting webhook confirmation:");

        $headers = ['Payment Intent ID', 'Order ID', 'Amount', 'Status', 'Created'];
        $rows = $pending->map(function ($p) {
            return [
                substr($p->payment_intent_id, 0, 15) . '...',
                $p->order_id,
                '$' . number_format($p->amount, 2),
                $p->status,
                $p->created_at->diffForHumans(),
            ];
        })->toArray();

        $this->table($headers, $rows);

        return 0;
    }

    /**
     * Show failed payments
     */
    private function showFailed()
    {
        $failed = StripePaymentIntent::failed()->get();

        if ($failed->isEmpty()) {
            $this->info('No failed payments.');
            return 0;
        }

        $this->error("✗ Found {$failed->count()} failed payment(s):");

        $headers = ['Payment Intent ID', 'Order ID', 'Amount', 'Status', 'Error', 'Created'];
        $rows = $failed->map(function ($p) {
            return [
                substr($p->payment_intent_id, 0, 15) . '...',
                $p->order_id,
                '$' . number_format($p->amount, 2),
                $p->status,
                substr($p->last_error_message ?? 'Unknown', 0, 30) . '...',
                $p->created_at->diffForHumans(),
            ];
        })->toArray();

        $this->table($headers, $rows);

        return 0;
    }

    /**
     * Show help
     */
    private function showHelp()
    {
        $this->info('Usage: php artisan stripe:payment {action} [options]');
        $this->newLine();

        $this->info('Actions:');
        $this->line('  status       Show payment status');
        $this->line('  retry        Retry stuck payments');
        $this->line('  sync         Sync payments from Stripe API');
        $this->line('  pending      Show pending webhook confirmations');
        $this->line('  failed       Show failed payments');

        $this->newLine();
        $this->info('Options:');
        $this->line('  --order-id=N    Filter by order ID');
        $this->line('  --limit=N       Limit results (default: 10)');

        $this->newLine();
        $this->info('Examples:');
        $this->line('  php artisan stripe:payment status');
        $this->line('  php artisan stripe:payment status --order-id=123');
        $this->line('  php artisan stripe:payment retry');
        $this->line('  php artisan stripe:payment pending');
        $this->line('  php artisan stripe:payment sync --limit=20');

        return 0;
    }
}

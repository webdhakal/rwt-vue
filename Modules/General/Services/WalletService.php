<?php

namespace Modules\General\Services;

use Modules\General\Entities\Wallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\General\Entities\Transaction;

/**
 * WalletService - Core service for wallet operations
 */
class WalletService
{
    public function createWallet(Model $holder, string $name = 'default', string $currency = 'USD'): Wallet
    {
        return Wallet::create([
            'holder_type' => get_class($holder),
            'holder_id'   => $holder->id,
            'name'        => $name,
            'balance'     => 0,
            'currency'    => $currency,
            'uuid'        => Str::uuid(),
        ]);
    }

    public function updateWalletStatus(Wallet $wallet, bool $status): bool
    {
        return $wallet->update(['status' => $status]);
    }

    public function updateWalletRecurringType(Wallet $wallet, string $recurringType): bool
    {
        return $wallet->update(['recurring_type' => $recurringType]);
    }

    public function deposit(Wallet $wallet, float $amount, string $type = 'deposit', ?array $meta = null): Transaction
    {
        return DB::transaction(function () use ($wallet, $amount, $type, $meta) {
            $wallet->increment('balance', $amount);

            return $this->createTransaction($wallet, $amount, $type, 'completed', $meta);
        });
    }

    public function withdraw(Wallet $wallet, float $amount, string $type = 'withdrawal', ?array $meta = null): Transaction
    {
        if ($wallet->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }

        return DB::transaction(function () use ($wallet, $amount, $type, $meta) {
            $wallet->decrement('balance', $amount);

            return $this->createTransaction($wallet, -$amount, $type, 'completed', $meta);
        });
    }

    public function transfer(Wallet $from, Wallet $to, float $amount, ?array $meta = null): array
    {
        if ($from->currency !== $to->currency) {
            throw new \Exception('Currency mismatch');
        }

        if ($from->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }

        return DB::transaction(function () use ($from, $to, $amount, $meta) {
            $from->decrement('balance', $amount);
            $to->increment('balance', $amount);

            $withdrawTx = $this->createTransaction($from, -$amount, 'transfer_out', 'completed', $meta);
            $depositTx = $this->createTransaction($to, $amount, 'transfer_in', 'completed', $meta);

            $withdrawTx->update(['related_transaction_id' => $depositTx->id]);
            $depositTx->update(['related_transaction_id' => $withdrawTx->id]);

            return [$withdrawTx, $depositTx];
        });
    }

    public function forceWithdraw(Wallet $wallet, float $amount, string $type = 'force_withdrawal', ?array $meta = null): Transaction
    {
        return DB::transaction(function () use ($wallet, $amount, $type, $meta) {
            $wallet->decrement('balance', $amount);

            return $this->createTransaction($wallet, -$amount, $type, 'completed', $meta);
        });
    }

    public function canWithdraw(Wallet $wallet, float $amount): bool
    {
        return $wallet->balance >= $amount;
    }

    protected function createTransaction(Wallet $wallet, float $amount, string $type, string $status = 'pending', ?array $meta = null): Transaction
    {
        return Transaction::create([
            'wallet_id' => $wallet->id,
            'amount' => $amount,
            'type' => $type,
            'status' => $status,
            'balance_after' => $wallet->fresh()->balance,
            'meta' => $meta,
            'uuid' => Str::uuid(),
        ]);
    }

    public function getBalance(Wallet $wallet): float
    {
        return $wallet->balance;
    }

    public function getTransactions(Wallet $wallet, ?string $type = null)
    {
        $query = $wallet->transactions()->latest();

        if ($type) {
            $query->where('type', $type);
        }

        return $query->get();
    }
}

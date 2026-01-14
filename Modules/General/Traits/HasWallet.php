<?php

namespace Modules\General\Traits;

use App\Enums\UserRoleEnum;
use Modules\General\Entities\Wallet;
use Modules\General\Services\WalletService;
use Modules\General\Entities\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasWallet
{
    public function wallets()
    {
        return $this->morphMany(Wallet::class, 'holder');
    }

    public function wallet(string $name = 'default'): ?Wallet
    {
        return $this->wallets()->where('name', $name)->first();
    }

    public function updateWalletStatus(string $name = 'default', bool $status): bool
    {
        return $this->wallet($name)->update(['status' => $status]);
    }

    public function updateWalletRecurringType(string $name = 'default', string $recurringType): bool
    {
        return $this->wallet($name)->update(['recurring_type' => $recurringType]);
    }

    public function updateWalletValidity(string $name = 'default', string $validityDate): bool
    {
        return $this->wallet($name)->update(['validity_date' => $validityDate]);
    }

    public function updateWalletOverdueCarry(string $name = 'default', bool $overdueCarry): bool
    {
        return $this->wallet($name)->update(['meta' => ['overdue_carry' => $overdueCarry]]);
    }

    public function getOrCreateWallet(string $name = 'default', string $currency = 'USD'): Wallet
    {
        return $this->wallet($name) ?? app(WalletService::class)->createWallet($this, $name, $currency);
    }

    public function deposit(float $amount, string $walletName = 'default', ?array $meta = null): Transaction
    {
        $wallet = $this->getOrCreateWallet($walletName);
        return app(WalletService::class)->deposit($wallet, $amount, 'deposit', $meta);
    }

    public function withdraw(float $amount, string $walletName = 'default', ?array $meta = null): Transaction
    {
        $wallet = $this->getOrCreateWallet($walletName);
        return app(WalletService::class)->withdraw($wallet, $amount, 'withdrawal', $meta);
    }

    public function forceWithdraw(float $amount, string $walletName = 'default', ?array $meta = null): Transaction
    {
        $wallet = $this->getOrCreateWallet($walletName);
        return app(WalletService::class)->forceWithdraw($wallet, $amount, 'force_withdrawal', $meta);
    }

    public function transfer(Model $to, float $amount, string $fromWallet = 'default', string $toWallet = 'default', ?array $meta = null): array
    {
        $from = $this->getOrCreateWallet($fromWallet);
        $toWalletInstance = $to->getOrCreateWallet($toWallet);

        return app(WalletService::class)->transfer($from, $toWalletInstance, $amount, $meta);
    }

    public function canWithdraw(float $amount, string $walletName = 'default'): bool
    {
        $wallet = $this->wallet($walletName);
        return $wallet ? app(WalletService::class)->canWithdraw($wallet, $amount) : false;
    }

    public function balance(string $walletName = 'default'): float
    {
        $wallet = $this->wallet($walletName);
        return $wallet ? $wallet->balance : 0;
    }

    public function transactions(string $walletName = 'default')
    {
        $wallet = $this->wallet($walletName);
        return $wallet ? app(WalletService::class)->getTransactions($wallet) : collect();
    }

    public function walletName(?array $additional = []): string
    {
        // if (request()->auth && (!request()->auth->hasAnyRole(UserRoleEnum::allAdmins()))) {
        //     // array_push($additional, request()->auth->id);
        // }

        return Str::join([config('app.wallet_name', 'default'), $this->id, ...$additional], '-');
    }
}

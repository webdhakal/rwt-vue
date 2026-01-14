<?php

namespace Modules\General\Services\PaymentGateways\Contracts;

interface PaymentGatewayInterface
{
    public function initialize(array $config): self;
    public function processPayment(float $amount, array $options): array;
    public function refund(string $transactionId, float $amount): array;
    public function getTransactionStatus(string $transactionId): array;
}

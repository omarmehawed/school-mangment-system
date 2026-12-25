<?php

declare(strict_types=1);

namespace App\Modules\Finance\Adapters;

use App\Modules\Finance\Contracts\PaymentGatewayInterface;

final class PaymentGatewayManager
{
    public function __construct(
        private readonly ManualCashGatewayAdapter $manualCash,
        private readonly BankTransferGatewayAdapter $bankTransfer,
        private readonly FakeSandboxGatewayAdapter $fakeSandbox,
    ) {}

    public function driver(string $code): PaymentGatewayInterface
    {
        return match ($code) {
            'manual_cash' => $this->manualCash,
            'bank_transfer' => $this->bankTransfer,
            'fake_sandbox' => $this->fakeSandbox,
            default => throw new \InvalidArgumentException("Unsupported Phase 17 payment gateway driver: {$code}"),
        };
    }

    public function fakeSandbox(): FakeSandboxGatewayAdapter
    {
        return $this->fakeSandbox;
    }

    /**
     * @return list<string>
     */
    public function availableCodes(): array
    {
        return [
            $this->manualCash->code(),
            $this->bankTransfer->code(),
            $this->fakeSandbox->code(),
        ];
    }
}

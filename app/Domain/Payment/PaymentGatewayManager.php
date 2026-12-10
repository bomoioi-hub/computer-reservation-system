<?php

namespace App\Domain\Payment;

use App\Domain\Payment\Adapters\CashAdapter;
use App\Domain\Payment\Adapters\ManualTransferAdapter;
use App\Domain\Payment\Adapters\SandboxGatewayAdapter;
use App\Domain\Payment\Contracts\PaymentGateway;
use App\Domain\Support\DomainException;
use App\Domain\Support\SettingsService;

/**
 * Registri adapter per metode pembayaran. Untuk menambah gateway nyata, daftarkan kelasnya di
 * config/crs.php ('payment.adapters') — kelas akan di-resolve via container.
 */
class PaymentGatewayManager
{
    public const METHODS = [
        'cash' => 'Tunai',
        'bank_transfer' => 'Transfer Bank',
        'virtual_account' => 'Virtual Account',
        'qris' => 'QRIS',
        'payment_gateway' => 'Payment Gateway',
    ];

    public function __construct(private SettingsService $settings) {}

    public function for(string $method): PaymentGateway
    {
        if (! array_key_exists($method, self::METHODS)) {
            throw new DomainException('Metode pembayaran tidak dikenal.', 'invalid_method');
        }
        $custom = config("crs.payment.adapters.{$method}");
        if ($custom) {
            return app($custom);
        }

        return match ($method) {
            'cash' => new CashAdapter,
            'bank_transfer' => new ManualTransferAdapter($this->settings),
            default => new SandboxGatewayAdapter($this->settings, $method),
        };
    }

    /** @return array<string,string> metode yang diaktifkan Super Admin */
    public function enabledMethods(): array
    {
        $enabled = $this->settings->json('payment_methods_enabled');

        return array_intersect_key(self::METHODS, array_flip($enabled));
    }

    public function findByGatewayCode(string $code): ?PaymentGateway
    {
        foreach (array_keys(self::METHODS) as $method) {
            $adapter = $this->for($method);
            if ($adapter->code() === $code) {
                return $adapter;
            }
        }

        return null;
    }
}

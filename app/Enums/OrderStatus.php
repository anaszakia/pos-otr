<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';
    case Processing = 'processing';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case PaymentRejected = 'payment_rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::PendingVerification => 'Menunggu Verifikasi',
            self::Paid => 'Dibayar',
            self::Processing => 'Diproses',
            self::ReadyForPickup => 'Siap Diserahkan',
            self::Completed => 'Selesai',
            self::PaymentRejected => 'Pembayaran Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::PendingPayment => [self::PendingVerification, self::Paid, self::Cancelled],
            self::PendingVerification => [self::Paid, self::PaymentRejected, self::Cancelled],
            self::Paid => [self::Processing, self::Cancelled],
            self::Processing => [self::ReadyForPickup, self::Cancelled],
            self::ReadyForPickup => [self::Completed, self::Cancelled],
            self::Completed, self::PaymentRejected, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNextStatuses(), true);
    }
}

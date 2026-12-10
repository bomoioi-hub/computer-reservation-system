<?php

namespace App\Notifications;

use App\Domain\Support\SettingsService;
use App\Jobs\SendMailNotification;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;

/**
 * Notifikasi in-app (database) + email via antrean bila SMTP diaktifkan.
 * WhatsApp disiapkan sebagai adapter terpisah dan tidak dianggap aktif sebelum dikonfigurasi & diuji.
 */
class NotificationService
{
    public function __construct(private SettingsService $settings) {}

    public function bookingCreated(Booking $booking): void
    {
        if (! $this->settings->bool('notification_booking_created')) {
            return;
        }
        $this->toCustomer($booking, 'booking_created', 'Booking '.$booking->reference.' dibuat',
            'Silakan selesaikan pembayaran sebelum '.$booking->expires_at?->format('d M Y H:i').'.');
    }

    public function paymentReceived(Payment $payment): void
    {
        if (! $this->settings->bool('notification_payment_received')) {
            return;
        }
        $booking = $payment->booking;
        $this->toCustomer($booking, 'payment_received', 'Pembayaran '.$payment->reference.' diterima',
            'Pembayaran untuk booking '.$booking->reference.' telah kami terima.');
    }

    public function notifyUser(User $user, string $type, string $title, string $message, array $data = []): AppNotification
    {
        $notification = AppNotification::query()->create([
            'user_id' => $user->id, 'channel' => 'database', 'type' => $type, 'title' => $title,
            'message' => $message, 'data' => $data, 'status' => 'sent', 'sent_at' => now(),
        ]);

        if ($this->settings->bool('mail_enabled') && $user->email) {
            $mail = AppNotification::query()->create([
                'user_id' => $user->id, 'channel' => 'mail', 'type' => $type, 'title' => $title,
                'message' => $message, 'data' => $data, 'status' => 'pending',
            ]);
            SendMailNotification::dispatch($mail->id)->afterCommit();
        }

        return $notification;
    }

    private function toCustomer(Booking $booking, string $type, string $title, string $message): void
    {
        $user = $booking->customer?->user;
        if ($user) {
            $this->notifyUser($user, $type, $title, $message, ['booking' => $booking->reference]);
        }
    }
}

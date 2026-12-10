<?php

namespace App\Jobs;

use App\Domain\Support\SettingsService;
use App\Models\AppNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Kirim email notifikasi melalui antrean memakai konfigurasi SMTP dari System Settings. */
class SendMailNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $notificationId) {}

    public function handle(SettingsService $settings): void
    {
        $notification = AppNotification::query()->with('user')->find($this->notificationId);
        if (! $notification || $notification->status === 'sent' || ! $notification->user) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $settings->get('mail_host'),
            'mail.mailers.smtp.port' => (int) $settings->get('mail_port'),
            'mail.mailers.smtp.username' => $settings->get('mail_username'),
            'mail.mailers.smtp.password' => $settings->get('mail_password'),
            'mail.mailers.smtp.scheme' => $settings->get('mail_encryption') === 'ssl' ? 'smtps' : 'smtp',
            'mail.from.address' => $settings->get('mail_from_address') ?: $settings->get('company_email'),
            'mail.from.name' => $settings->get('mail_from_name') ?: $settings->appName(),
        ]);

        try {
            Mail::raw($notification->message, function ($m) use ($notification) {
                $m->to($notification->user->email)->subject($notification->title);
            });
            $notification->update(['status' => 'sent', 'sent_at' => now()]);
        } catch (Throwable $e) {
            $notification->update(['status' => 'failed', 'data' => array_merge($notification->data ?? [], ['error' => substr($e->getMessage(), 0, 200)])]);
            throw $e;
        }
    }
}

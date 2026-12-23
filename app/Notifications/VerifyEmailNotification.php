<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Build the mail representation of the notification.
     */
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi Alamat Email Anda — Askan')
            ->greeting('Halo!')
            ->line('Terima kasih telah mendaftar di Askan. Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda sebelum membuat Ticket.')
            ->action('Verifikasi Email', $url)
            ->line('Jika Anda tidak merasa membuat akun di Askan, abaikan email ini.')
            ->salutation('Salam hangat, Tim Askan');
    }
}

<?php

namespace App\Notifications\Admin\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class AccountLockedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance. pass with the token
     */
    public function __construct(private string $token) 
    {

    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {

        // Reset URL
        $resetUrl = rtrim(config('app.frontend_url'), '/') . '/auth/reset-password/' . $this->token . '?email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Security Alert: Reset Your Password to Unlock Your Account')
            ->greeting('Hello ' . $notifiable->full_name . ',')
            ->line('We have detected multiple failed login attempts on your account. For your security, your account has been temporarily locked.')
            ->line('Please click the button below to reset your password, which will also unlock your account. This link is valid for 60 minutes.')
            ->action('Reset Password & Unlock', $resetUrl)
            ->line('If you did not attempt to log in, please secure your account or contact our support team immediately.');
    }
    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
